<?php

declare(strict_types=1);

// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Messages are sent as JSON and escaped where they are shown.

namespace NCanvas\Engine\Services;

use NCanvas\Framework\Http\UserFacingException;
use NCanvas\Engine\Domain\WebFontFace;
use NCanvas\Engine\Domain\WebFontFamily;
use NCanvas\Engine\Repositories\WebFontRepositoryContract;
use NCanvas\Engine\Support\IdGenerator;
use NCanvas\Engine\Support\WebFontCatalog;
use NCanvas\Engine\Support\WebFontHttpClientContract;
use NCanvas\Engine\Support\WebFontStorage;
use NCanvas\Framework\Http\Message\UploadedFileInterface;

final class WebFontLibraryService
{
    private const CSS_MAX_BYTES = 524288;
    private const MAX_VARIANTS = 8;
    private const MAX_IMPORTED_FILES = 16;

    public function __construct(
        private readonly WebFontRepositoryContract $fonts,
        private readonly WebFontStorage $storage,
        private readonly WebFontHttpClientContract $http,
        private readonly IdGenerator $ids,
        /** The plan's `web.storage_mb`, which counts font files too; null (no platform) checks nothing. */
        private readonly ?\NCanvas\Engine\Entitlements\WebStorageAllowance $storageAllowance = null,
    ) {
    }

    /** @return list<array<string, mixed>> */
    public function list(string $workspaceId): array
    {
        return array_map(static fn (WebFontFamily $family): array => $family->toArray(), $this->fonts->findFamilies($workspaceId));
    }

    /**
     * Importable Google families whose name contains the query, best match
     * first ({@see WebFontCatalog::search()}).
     *
     * @return list<array<string, mixed>>
     */
    public function searchGoogleCatalog(string $query, int $limit = 20): array
    {
        return array_map(self::catalogPayload(...), WebFontCatalog::search($query, limit: max(1, min(50, $limit)), includeLibraryOnly: true));
    }

    /** @param array<string, mixed> $metadata */
    public function upload(string $workspaceId, UploadedFileInterface $file, array $metadata): WebFontFamily
    {
        $familyName = $this->familyName($metadata['family'] ?? null);
        $fallback = $this->fallback($metadata['fallback_stack'] ?? 'sans-serif');
        $weight = $this->weight($metadata['weight'] ?? 400);
        $style = $this->style($metadata['style'] ?? 'normal');
        $subset = $this->subset($metadata['subset'] ?? '');
        $unicodeRange = $this->unicodeRange($metadata['unicode_range'] ?? null);
        $bytes = $this->storage->readUpload($file);
        $inspected = $this->storage->inspect($bytes);
        // Refused before a byte is stored; counted again under the lock.
        $this->storageAllowance?->assertRoomFor($workspaceId, $this->fonts->hasBlob($workspaceId, $inspected['sha256']) ? 0 : $inspected['file_size']);

        return $this->charged($workspaceId, [$inspected], function () use ($workspaceId, $bytes, $familyName, $fallback, $metadata, $weight, $style, $subset, $unicodeRange): WebFontFamily {
            $stored = $this->storage->storeBytes($bytes, $workspaceId);
            $family = $this->family($workspaceId, 'upload', $familyName, $fallback,
                $this->map($metadata['license'] ?? []), ['name' => 'local-upload'], $this->map($metadata['metadata'] ?? []));
            $this->face($workspaceId, $family, $stored, $weight, $style, $subset, $unicodeRange, ['type' => 'upload']);
            return $this->fonts->findFamily($workspaceId, $family->id) ?? throw new \RuntimeException('Uploaded font family was not found.');
        });
    }

    /**
     * Store font files under the plan's storage allowance: what the files
     * add — those the workspace does not hold yet, each once — is counted
     * after the workspace's subject lock, and the files and rows are written
     * in the same transaction, so two imports finishing together cannot both
     * take the last megabytes. Without the platform it simply runs.
     *
     * @template T
     * @param list<array{sha256: string, file_size: int}> $files
     * @param \Closure(): T $write
     * @return T
     */
    private function charged(string $workspaceId, array $files, \Closure $write): mixed
    {
        if ($this->storageAllowance === null) {
            return $write();
        }

        return $this->storageAllowance->guard($workspaceId, function () use ($workspaceId, $files): int {
            $new = [];
            foreach ($files as $file) {
                if (!isset($new[$file['sha256']]) && !$this->fonts->hasBlob($workspaceId, $file['sha256'])) {
                    $new[$file['sha256']] = $file['file_size'];
                }
            }
            return array_sum($new);
        }, $write);
    }

    /** @param array<string, mixed> $payload */
    public function importGoogle(string $workspaceId, array $payload): WebFontFamily
    {
        $catalog = $this->catalogEntry($payload['family'] ?? null);
        $requested = is_array($payload['variants'] ?? null) ? array_values($payload['variants']) : ['400'];
        if ($requested === [] || count($requested) > self::MAX_VARIANTS) throw UserFacingException::invalid('web.errors.google_font_variants_range');
        $variants = [];
        foreach ($requested as $value) {
            $variant = $this->variant($value);
            if (!in_array($variant['name'], $catalog['variants'], true)) throw UserFacingException::invalid('web.errors.google_font_variant_unavailable', ['name' => $variant['name']]);
            $variants[$variant['name']] = $variant;
        }
        $subset = $this->subset($payload['subset'] ?? 'latin');
        if (!in_array($subset, $catalog['subsets'], true)) throw UserFacingException::invalid('web.errors.google_font_subset_unavailable', ['subset' => $subset]);
        $fallback = $this->fallback($payload['fallback_stack'] ?? $catalog['fallback']);

        // Everything is fetched and checked first, nothing stored: the plan's
        // storage allowance is asked for what the files add, and a refusal
        // (or a failed download) leaves no half-imported family behind.
        $downloads = [];
        foreach ($variants as $variant) {
            $cssUrl = $this->googleCssUrl((string) $catalog['family'], $variant, $subset);
            $css = $this->request($cssUrl, self::CSS_MAX_BYTES, 'Google Fonts CSS');
            $blocks = $this->parseCss($css, $subset);
            if ($blocks === []) throw new \RuntimeException("Google Fonts returned no [{$subset}] files for variant [{$variant['name']}].");
            foreach ($blocks as $block) {
                if (count($downloads) + 1 > self::MAX_IMPORTED_FILES) throw UserFacingException::badRequest('web.errors.google_font_too_many_files');
                $this->assertUrl($block['url'], 'fonts.gstatic.com');
                $bytes = $this->request($block['url'], WebFontStorage::MAX_BYTES, 'Google font binary');
                $downloads[] = ['bytes' => $bytes, 'inspected' => $this->storage->inspect($bytes), 'variant' => $variant, 'block' => $block,
                    'unicode_range' => $this->unicodeRange($block['unicode_range']), 'css_url' => $cssUrl];
            }
        }

        return $this->charged($workspaceId, array_column($downloads, 'inspected'), function () use ($workspaceId, $catalog, $fallback, $downloads, $subset): WebFontFamily {
            $family = $this->family($workspaceId, 'google', (string) $catalog['family'], $fallback,
                ['name' => 'SIL Open Font License 1.1', 'url' => 'https://openfontlicense.org'],
                ['name' => 'Google Fonts', 'catalog_family' => $catalog['family']], []);
            foreach ($downloads as $download) {
                $variant = $download['variant'];
                $stored = $this->storage->storeBytes($download['bytes'], $workspaceId);
                $this->face($workspaceId, $family, $stored, $variant['weight'], $variant['style'], $subset,
                    $download['unicode_range'], ['type' => 'google', 'css_url' => $download['css_url'], 'binary_url' => $download['block']['url'], 'variant' => $variant['name'], 'subset' => $subset]);
            }
            return $this->fonts->findFamily($workspaceId, $family->id) ?? throw new \RuntimeException('Imported font family was not found.');
        });
    }

    public function delete(string $workspaceId, string $familyId): void
    {
        $family = $this->fonts->findFamily($workspaceId, $familyId);
        if ($family === null) throw UserFacingException::notFound('web.errors.font_family_not_found', ['id' => $familyId], 'WEB_FONT_NOT_FOUND');
        $faceIds = array_map(static fn (WebFontFace $face): string => $face->id, $family->faces);
        if ($this->fonts->countThemeReferences($workspaceId, $faceIds) > 0) throw UserFacingException::conflict('web.errors.font_family_in_use');
        foreach ($this->fonts->deleteFamily($workspaceId, $familyId) as $path) $this->storage->delete($path);
    }

    /** @param array<string, mixed> $stored @param array<string, mixed> $source */
    private function face(string $workspaceId, WebFontFamily $family, array $stored, int $weight, string $style, string $subset, ?string $unicodeRange, array $source): WebFontFace
    {
        $now = $this->now();
        $blob = $this->fonts->createOrGetBlob([
            'id' => $this->ids->generate('fontblob'), 'workspace_id' => $workspaceId, 'sha256' => $stored['sha256'],
            'format' => $stored['format'], 'mime_type' => $stored['mime_type'], 'file_size' => $stored['file_size'],
            'storage_path' => $stored['storage_path'], 'public_url' => $stored['public_url'], 'created_at' => $now, 'updated_at' => $now,
        ]);
        return $this->fonts->createFace(new WebFontFace(
            id: $this->ids->generate('fontface'), workspaceId: $workspaceId, familyId: $family->id, blobId: (string) $blob['id'],
            family: $family->family, weight: $weight, style: $style, format: (string) $blob['format'],
            storagePath: (string) $blob['storage_path'], publicUrl: (string) $blob['public_url'], subset: $subset,
            unicodeRange: $unicodeRange, sourceMetadata: $source, metadata: [], hash: (string) $blob['sha256'],
            size: (int) $blob['file_size'], mime: (string) $blob['mime_type'], createdAt: $now, updatedAt: $now,
        ));
    }

    /** @param array<string, mixed> $license @param array<string, mixed> $provider @param array<string, mixed> $metadata */
    private function family(string $workspaceId, string $source, string $name, string $fallback, array $license, array $provider, array $metadata): WebFontFamily
    {
        $existing = $this->fonts->findFamilyByIdentity($workspaceId, $source, $name);
        if ($existing !== null) return $existing;
        return $this->fonts->createFamily(new WebFontFamily(
            id: $this->ids->generate('fontfam'), workspaceId: $workspaceId, source: $source, family: $name,
            fallbackStack: $fallback, status: 'active', license: $license, provider: $provider, metadata: $metadata,
            createdAt: $this->now(), updatedAt: $this->now(),
        ));
    }

    /** @return array<string, mixed> */
    private function catalogEntry(mixed $family): array
    {
        $name = $this->familyName($family);
        $entry = WebFontCatalog::findImportable($name);
        if ($entry !== null) return self::catalogPayload($entry);
        throw UserFacingException::invalid('web.errors.google_font_not_in_catalog', ['name' => $name]);
    }

    /**
     * A catalogue entry in the wire shape the font library has always used
     * ({family, category, variants, subsets}), followed by the curated
     * fields (styles, roles, weights, italic, fallback, note, curated).
     *
     * @param array<string, mixed> $entry
     * @return array<string, mixed>
     */
    private static function catalogPayload(array $entry): array
    {
        return [
            'family' => $entry['family'],
            'category' => $entry['category'],
            'variants' => $entry['variants'],
            'subsets' => $entry['subsets'],
            'styles' => $entry['styles'],
            'roles' => $entry['roles'],
            'weights' => $entry['weights'],
            'italic' => $entry['italic'],
            'fallback' => $entry['fallback'],
            'note' => $entry['note'],
            'curated' => $entry['curated'],
        ];
    }

    /** @return array{name: string, weight: int, style: string} */
    private function variant(mixed $value): array
    {
        if (is_array($value)) {
            $weight = $this->weight($value['weight'] ?? null);
            $style = $this->style($value['style'] ?? 'normal');
            $name = (string) $weight . ($style === 'italic' ? 'italic' : '');
        } else {
            $name = strtolower(trim((string) $value));
            if (preg_match('/^([1-9]00)(italic)?$/', $name, $match) !== 1) throw new \InvalidArgumentException('Google font variants must be weights such as 400 or 700italic.');
            $weight = (int) $match[1];
            $style = isset($match[2]) && $match[2] !== '' ? 'italic' : 'normal';
        }
        return ['name' => $name, 'weight' => $weight, 'style' => $style];
    }

    /** @param array{name: string, weight: int, style: string} $variant */
    private function googleCssUrl(string $family, array $variant, string $subset): string
    {
        $spec = $variant['style'] === 'italic' ? ':ital,wght@1,' . $variant['weight'] : ':wght@' . $variant['weight'];
        return 'https://fonts.googleapis.com/css2?' . http_build_query(['family' => $family . $spec, 'subset' => $subset, 'display' => 'swap'], '', '&', PHP_QUERY_RFC3986);
    }

    /** @return list<array{url: string, unicode_range: ?string}> */
    private function parseCss(string $css, string $subset): array
    {
        preg_match_all('~(?:/\*\s*([^*]+?)\s*\*/\s*)?@font-face\s*\{([^}]*)\}~is', $css, $matches, PREG_SET_ORDER);
        $result = [];
        foreach ($matches as $match) {
            $label = strtolower(trim((string) ($match[1] ?? '')));
            if ($label !== '' && $label !== strtolower($subset)) continue;
            if (preg_match("~src\s*:\s*url\((['\"]?)(https://[^)'\"]+)\\1\)~i", $match[2], $url) !== 1) continue;
            $range = preg_match('~unicode-range\s*:\s*([^;]+)~i', $match[2], $unicode) === 1 ? trim($unicode[1]) : null;
            $result[] = ['url' => $url[2], 'unicode_range' => $range];
        }
        return $result;
    }

    private function request(string $url, int $maxBytes, string $subject): string
    {
        $expectedHost = str_contains($subject, 'CSS') ? 'fonts.googleapis.com' : 'fonts.gstatic.com';
        $this->assertUrl($url, $expectedHost);
        $response = $this->http->get($url, $maxBytes, ['User-Agent' => 'Mozilla/5.0 (compatible; NCanvas font import)']);
        if ($response['status'] !== 200) throw new \RuntimeException("{$subject} request failed with status {$response['status']}.");
        if (strlen($response['body']) > $maxBytes) throw new \RuntimeException("{$subject} exceeds its size limit.");
        return $response['body'];
    }

    private function assertUrl(string $url, string $host): void
    {
        if (wp_parse_url($url, PHP_URL_SCHEME) !== 'https' || strtolower((string) wp_parse_url($url, PHP_URL_HOST)) !== $host || wp_parse_url($url, PHP_URL_USER) !== null) {
            throw new \InvalidArgumentException("Font URL must use the allowed host [{$host}].");
        }
    }

    private function familyName(mixed $value): string
    {
        $value = trim((string) $value);
        if (preg_match('/^[\pL\pN][\pL\pN ._-]{0,119}$/u', $value) !== 1) throw new \InvalidArgumentException('Font family must be a safe name of at most 120 characters.');
        return $value;
    }

    private function fallback(mixed $value): string
    {
        $value = trim((string) $value);
        if ($value === '' || strlen($value) > 300 || preg_match('~(?:url\s*\(|@import|[;{}<>\\"\'])~i', $value) === 1) throw new \InvalidArgumentException('Font fallback stack is invalid.');
        return $value;
    }

    private function weight(mixed $value): int
    {
        $weight = filter_var($value, FILTER_VALIDATE_INT);
        if ($weight === false || $weight < 100 || $weight > 900 || $weight % 100 !== 0) throw UserFacingException::invalid('web.errors.font_weight_invalid');
        return $weight;
    }

    private function style(mixed $value): string
    {
        $style = strtolower(trim((string) $value));
        if (!in_array($style, ['normal', 'italic', 'oblique'], true)) throw UserFacingException::invalid('web.errors.font_style_invalid');
        return $style;
    }

    private function subset(mixed $value): string
    {
        $subset = strtolower(trim((string) $value));
        if ($subset !== '' && preg_match('/^[a-z][a-z0-9-]{0,30}$/', $subset) !== 1) throw new \InvalidArgumentException('Font subset is invalid.');
        return $subset;
    }

    private function unicodeRange(mixed $value): ?string
    {
        if ($value === null || trim((string) $value) === '') return null;
        $value = strtoupper(trim((string) $value));
        if (strlen($value) > 500 || preg_match('/^U\+[0-9A-F?]{1,6}(?:-[0-9A-F]{1,6})?(?:\s*,\s*U\+[0-9A-F?]{1,6}(?:-[0-9A-F]{1,6})?)*$/', $value) !== 1) throw new \InvalidArgumentException('Font unicode range is invalid.');
        return $value;
    }

    /** @return array<string, mixed> */
    private function map(mixed $value): array
    {
        if (is_string($value) && $value !== '') $value = json_decode($value, true);
        if (!is_array($value) || ($value !== [] && array_is_list($value)) || strlen(json_encode($value) ?: '') > 8192) throw new \InvalidArgumentException('Font metadata must be a bounded object.');
        return $value;
    }

    private function now(): string
    {
        return (new \DateTimeImmutable('now', new \DateTimeZone('UTC')))->format(\DateTimeInterface::ATOM);
    }
}
