<?php

declare(strict_types=1);

namespace NCanvas\Engine\Support;

use NCanvas\Engine\Document\DocumentLocalizer;

/**
 * schema.org JSON-LD that a website or a page states about itself.
 *
 * An author writes it into the record's `seo_meta`:
 *
 *  - `structured_data` — one node or a list of nodes, in the default language;
 *  - `structured_data_i18n.<locale>` — the nodes for another language, which
 *    replace the default ones for that locale (a translation is a whole
 *    statement, not a patch: a price or an address must not end up half in
 *    one language).
 *
 * The website's nodes (the business, the person behind it, the site) are
 * stated once and appear on every page; a page adds what it is about (a
 * service, its questions, its place in the site). A dynamic page's entity is
 * appended last. Everything is emitted as one `@graph`, so nodes can refer to
 * each other by `@id` across those three sources.
 */
final class StructuredData
{
    public const KEY = 'structured_data';
    public const I18N_KEY = 'structured_data_i18n';

    /**
     * The nodes a record states for one locale.
     *
     * @param array<string, mixed> $seoMeta
     * @return list<array<string, mixed>>
     */
    public static function authored(array $seoMeta, string $locale, string $defaultLocale): array
    {
        $locale = DocumentLocalizer::normalize($locale);
        $value = $seoMeta[self::KEY] ?? null;
        if ($locale !== DocumentLocalizer::normalize($defaultLocale)) {
            $translated = is_array($seoMeta[self::I18N_KEY] ?? null) ? ($seoMeta[self::I18N_KEY][$locale] ?? null) : null;
            if (is_array($translated) && $translated !== []) {
                $value = $translated;
            }
        }

        return self::nodes($value);
    }

    /**
     * One JSON-LD document from several sources, or null when none says anything.
     *
     * @param list<array<string, mixed>> ...$sources
     * @return array<string, mixed>|null
     */
    public static function graph(array ...$sources): ?array
    {
        $nodes = [];
        foreach ($sources as $source) {
            foreach ($source as $node) {
                if (isset($node['@graph']) && is_array($node['@graph'])) {
                    foreach (self::nodes($node['@graph']) as $inner) {
                        $nodes[] = $inner;
                    }
                    continue;
                }
                unset($node['@context']);
                if ($node !== []) {
                    $nodes[] = $node;
                }
            }
        }
        if ($nodes === []) {
            return null;
        }
        if (count($nodes) === 1) {
            return ['@context' => 'https://schema.org'] + $nodes[0];
        }

        return ['@context' => 'https://schema.org', '@graph' => $nodes];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private static function nodes(mixed $value): array
    {
        if (!is_array($value) || $value === []) {
            return [];
        }
        if (!array_is_list($value)) {
            return [$value];
        }

        return array_values(array_filter($value, static fn (mixed $node): bool => is_array($node) && $node !== [] && !array_is_list($node)));
    }
}
