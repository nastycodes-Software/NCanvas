<?php

declare(strict_types=1);

namespace NCanvas\Engine\Blueprints\Creation;

use NCanvas\Engine\Blueprints\Content\Catalog;
use NCanvas\Engine\Blueprints\Design\ColorMath;
use NCanvas\Engine\Blueprints\Signature\SignatureBrief;
use NCanvas\Engine\Document\DocumentLocalizer;

/**
 * What the owner decided in the wizard.
 *
 * The brief is the wizard's state and nothing more: it is saved as a draft
 * after every step so the owner can leave and come back, and it is the only
 * input of the planner. Normalising it here — unknown keys dropped, values
 * clamped to their vocabularies, sizes bounded — is what lets the planner
 * trust it, and lets a brief written by a person, an import or an AI later be
 * read the same way.
 *
 * How the website looks and what it says is the `signature` part
 * ({@see SignatureBrief}); a brief without one is planned with every such
 * decision left to the planner.
 */
final class CreationBrief
{
    public const VERSION = 1;

    /** @param array<string, mixed> $data normalised */
    private function __construct(public readonly array $data)
    {
    }

    /** @param array<string, mixed> $input */
    public static function fromArray(array $input): self
    {
        $project = self::map($input['project'] ?? []);
        $colors = self::map($input['colors'] ?? []);
        $languages = self::map($input['languages'] ?? []);
        $options = self::map($input['options'] ?? []);
        $branding = self::map($input['branding'] ?? []);
        $facts = self::map($input['facts'] ?? []);

        $industry = self::key($project['industry'] ?? null, array_keys(Catalog::INDUSTRIES));
        $websiteType = self::key($project['website_type'] ?? null, array_keys(Catalog::WEBSITE_TYPES));
        $default = self::locale($languages['default'] ?? null) ?? 'de';
        $additional = [];
        foreach ((array) ($languages['additional'] ?? []) as $locale) {
            $locale = self::locale($locale);
            if ($locale !== null && $locale !== $default && !in_array($locale, $additional, true) && count($additional) < 5) {
                $additional[] = $locale;
            }
        }

        $data = [
            'brief_version' => self::VERSION,
            'project' => [
                'name' => self::line($project['name'] ?? '', 120),
                'brand' => self::line($project['brand'] ?? '', 120),
                'industry' => $industry,
                'subindustry' => $industry !== null ? self::key($project['subindustry'] ?? null, array_keys(Catalog::INDUSTRIES[$industry]['sub'])) : null,
                'website_type' => $websiteType,
                'description' => self::text($project['description'] ?? '', 600),
                'primary_goal' => self::key($project['primary_goal'] ?? null, Catalog::GOALS),
                'tagline' => self::line($project['tagline'] ?? '', 200),
            ],
            'goals' => array_values(array_unique(array_filter((array) ($input['goals'] ?? []), static fn (mixed $goal): bool => in_array($goal, Catalog::GOALS, true)))),
            'facts' => [
                'email' => self::line($facts['email'] ?? '', 160),
                'phone' => self::line($facts['phone'] ?? '', 60),
                'street' => self::line($facts['street'] ?? '', 160),
                'postal_code' => self::line($facts['postal_code'] ?? '', 20),
                'city' => self::line($facts['city'] ?? '', 120),
                'country' => self::line($facts['country'] ?? '', 80),
                'hours' => self::line($facts['hours'] ?? '', 200),
            ],
            'branding' => [
                'logo' => self::assetPath($branding['logo'] ?? null),
                'logo_dark' => self::assetPath($branding['logo_dark'] ?? null),
                'favicon' => self::assetPath($branding['favicon'] ?? null),
                'colors' => self::colors($branding['colors'] ?? [], 5),
                'images' => array_slice(array_values(array_filter(array_map(self::assetPath(...), (array) ($branding['images'] ?? [])))), 0, 12),
            ],
            'colors' => ['brand' => self::colors($colors['brand'] ?? [], 3)],
            'languages' => ['default' => $default, 'additional' => $additional],
            'options' => [
                'contact_form' => (bool) ($options['contact_form'] ?? true),
                'legal_pages' => (bool) ($options['legal_pages'] ?? true),
                'publish' => (bool) ($options['publish'] ?? false),
            ],
            'signature' => SignatureBrief::normalize($input['signature'] ?? null),
        ];

        return new self($data);
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return $this->data;
    }

    public function get(string $path, mixed $default = null): mixed
    {
        $value = $this->data;
        foreach (explode('.', $path) as $segment) {
            if (!is_array($value) || !array_key_exists($segment, $value)) {
                return $default;
            }
            $value = $value[$segment];
        }

        return $value ?? $default;
    }

    /** @return list<string> */
    public function locales(): array
    {
        return [$this->data['languages']['default'], ...$this->data['languages']['additional']];
    }

    /** The brand name the site speaks with: the company, else the website name. */
    public function brand(): string
    {
        $brand = trim((string) $this->data['project']['brand']);

        return $brand !== '' ? $brand : (trim((string) $this->data['project']['name']) ?: 'Muster GmbH');
    }

    public function websiteName(): string
    {
        return trim((string) $this->data['project']['name']) ?: $this->brand();
    }

    // ── Normalisers ───────────────────────────────────────────

    /** @return array<string, mixed> */
    private static function map(mixed $value): array
    {
        return is_array($value) && !array_is_list($value) ? $value : [];
    }

    /** Free text that may run over several lines (a description, guidelines, a note). */
    private static function text(mixed $value, int $max): string
    {
        if (!is_scalar($value)) {
            return '';
        }
        $text = trim(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', (string) $value) ?? '');

        return trim(mb_substr($text, 0, $max));
    }

    /**
     * A value that is one line wherever it ends up — a name, a title, an
     * address line, a mail subject: line breaks and tabs become a space, other
     * control characters go.
     */
    private static function line(mixed $value, int $max): string
    {
        if (!is_scalar($value)) {
            return '';
        }
        $text = preg_replace('/[\r\n\t\x{0085}\x{2028}\x{2029}]+/u', ' ', (string) $value) ?? '';
        $text = preg_replace('/[\x00-\x1F\x7F]/u', '', $text) ?? '';
        $text = trim(preg_replace('/ {2,}/', ' ', $text) ?? '');

        return trim(mb_substr($text, 0, $max));
    }

    /** @param list<string> $allowed */
    private static function key(mixed $value, array $allowed): ?string
    {
        return is_string($value) && in_array($value, $allowed, true) ? $value : null;
    }

    private static function locale(mixed $value): ?string
    {
        if (!is_string($value) || !DocumentLocalizer::isValidCode($value)) {
            return null;
        }

        return DocumentLocalizer::normalize($value);
    }

    /** @return list<string> normalised hex colours, each once */
    private static function colors(mixed $value, int $max): array
    {
        return array_slice(array_values(array_unique(array_map(ColorMath::normalizeHex(...), array_filter((array) $value, ColorMath::isHex(...))))), 0, $max);
    }

    /** A site-relative managed asset path, the only kind a generated site may reference. */
    private static function assetPath(mixed $value): ?string
    {
        if (!is_string($value) || !\NCanvas\is_upload($value)) {
            return null;
        }

        return $value;
    }
}
