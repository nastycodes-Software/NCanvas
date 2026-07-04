<?php

declare(strict_types=1);

// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Messages are sent as JSON and escaped where they are shown.

namespace NCanvas\Engine\Support;

use NCanvas\Framework\Http\Message\UploadedFileInterface;

/**
 * Files of the media library.
 *
 *  - The MIME type is detected from the content, never trusted from the client,
 *    and has to be on the list below; the extension follows from it.
 *  - SVG uploads are sanitized (scripts, event handlers, script URLs), because
 *    an SVG is served from the site's own origin.
 */
final class WebAssetStorage
{
    private const MAX_FILE_SIZE_BYTES = 26214400; // 25 MB

    /** @var array<string, string> detected mime => canonical extension */
    private const ALLOWED_MIME_EXTENSIONS = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/gif' => 'gif',
        'image/webp' => 'webp',
        'image/avif' => 'avif',
        'image/svg+xml' => 'svg',
        'application/pdf' => 'pdf',
        'video/mp4' => 'mp4',
        'video/webm' => 'webm',
        'audio/mpeg' => 'mp3',
        'audio/ogg' => 'ogg',
        'audio/wav' => 'wav',
        'audio/x-wav' => 'wav',
        'font/ttf' => 'ttf',
        'font/otf' => 'otf',
        'font/woff' => 'woff',
        'font/woff2' => 'woff2',
        'application/x-font-ttf' => 'ttf',
        'application/x-font-opentype' => 'otf',
        'text/plain' => 'txt',
        'text/csv' => 'csv',
        'application/json' => 'json',
    ];

    public static function scopeSegment(string $workspaceId, ?string $websiteId): string
    {
        return $workspaceId;
    }

    /** A record is only ever made for a file this class stored; WordPress deletes the files of an attachment itself. */
    public static function isInScope(?string $publicPath, string $scope): bool
    {
        return false;
    }

    /**
     * Persist an uploaded file for an asset.
     *
     * @param string $scope directory segment from {@see self::scopeSegment()}
     * @return array{filename: string, path: string, mime_type: string, size: int, width: int, height: int, variants: list<array{width: int, height: int, filename: string}>}
     *
     * @throws \RuntimeException on validation failure
     * @throws \Throwable on filesystem failure (caller must clean up)
     */
    public function store(UploadedFileInterface $file, string $scope, string $assetId): array
    {
        $error = $file->getError();
        if ($error !== UPLOAD_ERR_OK) {
            throw new \RuntimeException($this->uploadErrorMessage($error));
        }

        $size = $file->getSize() ?? 0;
        if ($size <= 0) {
            throw new \RuntimeException('Uploaded file is empty.');
        }
        if ($size > self::MAX_FILE_SIZE_BYTES) {
            throw new \RuntimeException('File exceeds the maximum allowed size of 25 MB.');
        }

        $stream = $file->getStream();
        if ($stream->isSeekable()) {
            $stream->rewind();
        }
        $contents = $stream->getContents();
        if ($contents === '' || $contents === false) {
            throw new \RuntimeException('Uploaded file is empty.');
        }
        $contents = (string) $contents;

        // Never trust the client-provided media type.
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $detected = $finfo->buffer($contents);

        // Some environments report SVG without charset suffix; normalize both ways.
        $mime = strtolower(explode(';', (string) $detected, 2)[0]);

        // finfo may detect modern formats loosely; fall back to a safe client hint.
        if (!isset(self::ALLOWED_MIME_EXTENSIONS[$mime])) {
            $hint = strtolower(explode(';', (string) $file->getClientMediaType(), 2)[0]);
            if (isset(self::ALLOWED_MIME_EXTENSIONS[$hint]) && $this->extensionMatchesSignature($contents, $hint)) {
                $mime = $hint;
            } else {
                throw new \RuntimeException(sprintf('File type "%s" is not allowed.', $mime !== '' ? $mime : 'unknown'));
            }
        }

        $extension = self::ALLOWED_MIME_EXTENSIONS[$mime];

        if ($mime === 'image/svg+xml') {
            $contents = $this->sanitizeSvg($contents);
        }

        [$width, $height] = $this->imageDimensions($contents, $mime);

        $baseName = sanitize_file_name(remove_accents(pathinfo((string) $file->getClientFilename(), PATHINFO_FILENAME)));
        $path = $this->importBytes(($baseName !== '' ? $baseName : 'file') . '.' . $extension, $contents);

        return ['filename' => basename($path), 'path' => $path, 'mime_type' => $mime, 'size' => strlen($contents), 'width' => $width, 'height' => $height];
    }

    /**
     * The sizes WordPress made of an uploaded picture, each as a public URL with its width.
     *
     * @return array{width: int, height: int, candidates: list<array{url: string, width: int}>}|null
     */
    public function responsiveCandidates(string $publicPath): ?array
    {
        static $cache = [];
        if (array_key_exists($publicPath, $cache)) {
            return $cache[$publicPath];
        }
        $cache[$publicPath] = null;
        if (!\NCanvas\is_upload($publicPath) || preg_match('~\.(jpe?g|png|webp|avif)$~i', $publicPath) !== 1) {
            return null;
        }
        $meta = wp_get_attachment_metadata(attachment_url_to_postid(\NCanvas\Plugin::origin() . $publicPath));
        if (!is_array($meta) || empty($meta['width']) || empty($meta['height'])) {
            return null;
        }
        $candidates = [];
        foreach ($meta['sizes'] ?? [] as $size) {
            if (wp_image_matches_ratio($meta['width'], $meta['height'], $size['width'], $size['height'])) {
                $candidates[$size['width']] = ['url' => dirname($publicPath) . '/' . $size['file'], 'width' => (int) $size['width']];
            }
        }
        $candidates[$meta['width']] = ['url' => $publicPath, 'width' => (int) $meta['width']];
        ksort($candidates);

        return $cache[$publicPath] = ['width' => (int) $meta['width'], 'height' => (int) $meta['height'], 'candidates' => array_values($candidates)];
    }

    /** Remove a file whose record could not be made. */
    public function delete(?string $publicPath): void
    {
        $file = $this->managedFile($publicPath);
        if ($file !== null) {
            wp_delete_file($file);
        }
    }

    /** Write a file into this month's uploads folder; returns its public path. */
    public function importBytes(string $filename, string $bytes): string
    {
        $folder = wp_upload_dir();
        if ($folder['error'] !== false) {
            throw new \RuntimeException((string) $folder['error']);
        }
        $filename = wp_unique_filename($folder['path'], sanitize_file_name($filename));
        $file = $folder['path'] . '/' . $filename;
        if (file_put_contents($file, $bytes) === false) {
            throw new \RuntimeException('Failed to store uploaded file.');
        }
        \NCanvas\files()->chmod($file, fileperms($folder['path']) & 0666);

        return NCANVAS_UPLOADS . $folder['subdir'] . '/' . $filename;
    }

    /** The local file a public path in the uploads folder names, whether or not it exists. */
    public function managedFile(?string $publicPath): ?string
    {
        return \NCanvas\upload_file($publicPath);
    }

    /** Elements dropped wherever they appear and in whatever namespace (local name, lower case). */
    private const SVG_FORBIDDEN_ELEMENTS = ['script', 'foreignobject', 'iframe', 'frame', 'embed', 'object', 'applet', 'base', 'link', 'meta', 'handler', 'listener'];

    /** Elements that change another attribute over time (local name, lower case). */
    private const SVG_ANIMATIONS = ['animate', 'animatemotion', 'animatetransform', 'animatecolor', 'set'];

    /**
     * Strip active content from an SVG document.
     *
     * Parsed, not pattern-matched: a file is served from the installation's
     * own origin, so a script that survives runs with the session of whoever
     * opens its URL. Regular expressions missed prefixed elements
     * (`<s:script>`), an animation that sets an `href` to a `javascript:` URL
     * and markup hidden in an entity. The document is read with internal
     * entities expanded and external ones refused, then walked: forbidden
     * elements (in any namespace, and every XHTML element), processing
     * instructions, event handlers, script URLs and animations of `href` or
     * of a handler go; what is written back is the root element alone, so no
     * DOCTYPE survives either.
     *
     * @throws \RuntimeException when the file is not a well-formed SVG document
     */
    private function sanitizeSvg(string $svg): string
    {
        $document = new \DOMDocument();
        $previousErrors = libxml_use_internal_errors(true);
        $previousLoader = libxml_get_external_entity_loader();
        libxml_set_external_entity_loader(static fn (): mixed => null);
        try {
            $loaded = $document->loadXML($svg, LIBXML_NONET | LIBXML_NOENT);
        } finally {
            libxml_set_external_entity_loader($previousLoader);
            libxml_clear_errors();
            libxml_use_internal_errors($previousErrors);
        }
        $root = $document->documentElement;
        if (!$loaded || $root === null || strtolower((string) $root->localName) !== 'svg') {
            throw new \RuntimeException('The SVG file could not be read as an SVG document.');
        }

        $xpath = new \DOMXPath($document);
        foreach (iterator_to_array($xpath->query('//processing-instruction()') ?: [], false) as $instruction) {
            $instruction->parentNode?->removeChild($instruction);
        }
        foreach (iterator_to_array($xpath->query('//*') ?: [], false) as $element) {
            if (!$element instanceof \DOMElement) {
                continue;
            }
            $name = strtolower((string) $element->localName);
            $animatesTarget = in_array($name, self::SVG_ANIMATIONS, true)
                && preg_match('/^(?:[a-z0-9_.\-]+:)?(?:href|on)/i', trim($element->getAttribute('attributeName'))) === 1;
            if ($element !== $root && (in_array($name, self::SVG_FORBIDDEN_ELEMENTS, true) || $element->namespaceURI === 'http://www.w3.org/1999/xhtml' || $animatesTarget)) {
                $element->parentNode?->removeChild($element);
                continue;
            }
            // Copied first, and without keys: `href` and `xlink:href` share a local name.
            foreach (iterator_to_array($element->attributes ?? [], false) as $attribute) {
                if (!$attribute instanceof \DOMAttr) {
                    continue;
                }
                $attributeName = strtolower((string) $attribute->localName);
                if (str_starts_with($attributeName, 'on') || (in_array($attributeName, ['href', 'src', 'action', 'formaction'], true) && !self::isSafeSvgUrl($attribute->value))) {
                    $element->removeAttributeNode($attribute);
                }
            }
        }

        $clean = $document->saveXML($root);
        if ($clean === false) {
            throw new \RuntimeException('The SVG file could not be read as an SVG document.');
        }

        return $clean;
    }

    /** A fragment, a relative or http(s) reference, or an embedded raster image — never a script URL. */
    private static function isSafeSvgUrl(string $value): bool
    {
        $compact = strtolower((string) preg_replace('/[\x00-\x20]+/', '', $value));
        if ($compact === '' || str_starts_with($compact, '#') || preg_match('~^[a-z][a-z0-9+.\-]*:~', $compact) !== 1) {
            return true;
        }

        return str_starts_with($compact, 'http:') || str_starts_with($compact, 'https:')
            || preg_match('~^data:image/(?:png|jpe?g|gif|webp)[;,]~', $compact) === 1;
    }

    /**
     * @return array{0: int, 1: int}
     */
    private function imageDimensions(string $contents, string $mime): array
    {
        if (!str_starts_with($mime, 'image/') || $mime === 'image/svg+xml') {
            return [0, 0];
        }

        $info = @getimagesizefromstring($contents);
        if ($info === false) {
            return [0, 0];
        }

        return [(int) ($info[0] ?? 0), (int) ($info[1] ?? 0)];
    }

    /**
     * Loose signature verification used when finfo cannot classify a file but
     * the client hints at a known modern format (e.g. AVIF).
     */
    private function extensionMatchesSignature(string $contents, string $mime): bool
    {
        return match ($mime) {
            'image/avif' => str_contains(substr($contents, 4, 8), 'ftyp'),
            'video/webm' => str_starts_with($contents, "\x1A\x45\xDF\xA3"),
            'font/woff2', 'font/woff' => str_starts_with($contents, 'wOF2') || str_starts_with($contents, 'wOFF'),
            default => true,
        };
    }

    private function uploadErrorMessage(int $code): string
    {
        return match ($code) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'File exceeds the maximum allowed size.',
            UPLOAD_ERR_PARTIAL => 'File was only partially uploaded. Please retry.',
            UPLOAD_ERR_NO_FILE => 'No file was uploaded.',
            UPLOAD_ERR_NO_TMP_DIR => 'Server misconfiguration: missing temp directory.',
            UPLOAD_ERR_CANT_WRITE => 'Server failed to write uploaded file.',
            UPLOAD_ERR_EXTENSION => 'A PHP extension aborted the upload.',
            default => 'Unknown upload error.',
        };
    }
}
