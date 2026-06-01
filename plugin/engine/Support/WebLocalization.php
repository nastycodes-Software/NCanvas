<?php

declare(strict_types=1);

namespace NCanvas\Engine\Support;

use NCanvas\Engine\Document\DocumentLocalizer;
use NCanvas\Engine\Domain\WebPage;
use NCanvas\Engine\Domain\Website;

/**
 * How a website's languages map onto URLs, pages and menus.
 *
 * A website names its languages (`default_language`, `supported_languages`);
 * everything else follows from two rules. The default locale owns the plain
 * paths, every other locale lives under its code (`/en`, `/en/impressum`), and
 * the per-locale words of a page or a menu item sit in that record's own
 * `metadata.i18n.<locale>` map — the same convention the document tree uses
 * with its `$i18n` binding. Nothing is duplicated per language.
 */
final class WebLocalization
{
    /** Key under which a page or a menu item keeps its per-locale fields. */
    public const METADATA_KEY = 'i18n';

    /** @var array<string, string> Native names of common language codes; the code itself is the fallback. */
    private const NAMES = [
        'de' => 'Deutsch', 'en' => 'English', 'fr' => 'Français', 'es' => 'Español', 'it' => 'Italiano',
        'nl' => 'Nederlands', 'pt' => 'Português', 'pl' => 'Polski', 'sv' => 'Svenska', 'da' => 'Dansk',
        'fi' => 'Suomi', 'nb' => 'Norsk', 'cs' => 'Čeština', 'tr' => 'Türkçe', 'ja' => '日本語', 'zh' => '中文',
    ];

    public static function defaultLocale(Website $website): string
    {
        $default = DocumentLocalizer::normalize($website->defaultLanguage);

        return $default !== '' ? $default : 'en';
    }

    /**
     * The website's locales, default first, each exactly once.
     *
     * @return list<string>
     */
    public static function locales(Website $website): array
    {
        $locales = [self::defaultLocale($website)];
        foreach ($website->supportedLanguages as $code) {
            $normalized = is_string($code) ? DocumentLocalizer::normalize($code) : '';
            if ($normalized !== '' && !in_array($normalized, $locales, true)) {
                $locales[] = $normalized;
            }
        }

        return $locales;
    }

    /** The locale a request asked for, if the website offers it; otherwise the default. */
    public static function resolve(Website $website, ?string $requested): string
    {
        $requested = DocumentLocalizer::normalize((string) $requested);
        if ($requested !== '' && in_array($requested, self::locales($website), true)) {
            return $requested;
        }

        return self::defaultLocale($website);
    }

    public static function isDefault(Website $website, string $locale): bool
    {
        return DocumentLocalizer::normalize($locale) === self::defaultLocale($website);
    }

    /**
     * A page path in a locale: the default locale keeps the path, every other
     * locale is prefixed with its code. `/` becomes `/en`, `/impressum` becomes
     * `/en/impressum`; an anchor or query is preserved.
     */
    public static function localizePath(string $path, string $locale, string $defaultLocale): string
    {
        $locale = DocumentLocalizer::normalize($locale);
        if ($locale === '' || $locale === $defaultLocale || $path === '' || $path[0] !== '/') {
            return $path;
        }
        if (preg_match('~^/' . preg_quote($locale, '~') . '(?:/|$|#|\?)~', $path) === 1) {
            return $path;
        }
        $suffix = '';
        if (preg_match('~^([^#?]*)(.*)$~', $path, $m) === 1) {
            $path = $m[1];
            $suffix = $m[2];
        }
        $path = rtrim($path, '/');

        return '/' . $locale . ($path === '' ? '' : $path) . $suffix;
    }

    /** Per-locale fields of a page: title, description, seo_title, seo_description. @return array<string, mixed> */
    public static function pageTranslation(WebPage $page, string $locale): array
    {
        return self::translation($page->metadata, $locale);
    }

    /** @param array<string, mixed> $metadata @return array<string, mixed> */
    public static function translation(array $metadata, string $locale): array
    {
        $locale = DocumentLocalizer::normalize($locale);
        $all = $metadata[self::METADATA_KEY] ?? null;
        if ($locale === '' || !is_array($all)) {
            return [];
        }
        $entry = $all[$locale] ?? null;

        return is_array($entry) ? $entry : [];
    }

    /** @var array<string, string> The region Open Graph pairs with a bare language code. */
    private const OG_REGIONS = [
        'de' => 'DE', 'en' => 'US', 'fr' => 'FR', 'es' => 'ES', 'it' => 'IT', 'nl' => 'NL', 'pt' => 'PT',
        'pl' => 'PL', 'sv' => 'SE', 'da' => 'DK', 'fi' => 'FI', 'nb' => 'NO', 'cs' => 'CZ', 'tr' => 'TR',
        'ja' => 'JP', 'zh' => 'CN',
    ];

    /**
     * A locale as Open Graph spells it: `de` → `de_DE`, `en-GB` → `en_GB`.
     * A code without a known region stays the bare language.
     */
    public static function ogLocale(string $locale): string
    {
        $parts = explode('-', DocumentLocalizer::normalize($locale));
        $language = strtolower($parts[0]);
        if (isset($parts[1]) && $parts[1] !== '') {
            return $language . '_' . strtoupper($parts[1]);
        }

        return isset(self::OG_REGIONS[$language]) ? $language . '_' . self::OG_REGIONS[$language] : $language;
    }

    public static function displayName(string $locale): string
    {
        $locale = DocumentLocalizer::normalize($locale);
        $base = explode('-', $locale)[0];

        return self::NAMES[$base] ?? strtoupper($locale);
    }

    public static function label(string $locale): string
    {
        return strtoupper(DocumentLocalizer::normalize($locale));
    }
}
