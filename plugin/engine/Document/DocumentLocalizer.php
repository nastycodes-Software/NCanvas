<?php

declare(strict_types=1);

namespace NCanvas\Engine\Document;

/**
 * Applies a document's translations for one locale.
 *
 * A translation lives next to the content it translates: a node carries a
 * `$i18n` binding of the shape `{ "<locale>": { "<prop path>": value } }`, and
 * the value replaces the authored prop when the page is rendered in that
 * locale. That keeps one structure per page — sections, slots, Component
 * instances are shared by every language — and lets a Component master, a slot
 * element and an instance's public props all be translated with the same rule.
 *
 * Prop paths follow the resolver's addressing: `text`, `attributes.href`,
 * `form_id`, `menu`, and on a Component instance `public_props.<name>`.
 * The default locale needs no entry; an entry for it is honoured all the same.
 */
final class DocumentLocalizer
{
    public const BINDING = '$i18n';

    public static function localize(PageDocument $document, string $locale): PageDocument
    {
        $locale = self::normalize($locale);
        if ($locale === '') {
            return $document;
        }

        return $document->withRoot(self::localizeNode($document->root, $locale));
    }

    /**
     * Locales a document carries translations for, in the order they appear.
     *
     * @return list<string>
     */
    public static function locales(PageDocument $document): array
    {
        $found = [];
        self::collect($document->root, $found);

        return array_keys($found);
    }

    /**
     * Whether a locale code is safe to appear in a URL segment or a `lang` attribute.
     */
    public static function isValidCode(string $locale): bool
    {
        return preg_match('/^[a-z]{2,3}(?:-[a-z0-9]{2,8})*$/i', $locale) === 1;
    }

    public static function normalize(string $locale): string
    {
        $locale = strtolower(trim($locale));

        return self::isValidCode($locale) ? $locale : '';
    }

    private static function localizeNode(DocumentNode $node, string $locale): DocumentNode
    {
        $children = array_map(fn (DocumentNode $child): DocumentNode => self::localizeNode($child, $locale), $node->children);
        $node = $node->withChildren($children);
        // Slot content of a Component instance is authored on the page too, so
        // the nodes placed in a slot — elements and nested instances alike —
        // translate before the instance is resolved into its master.
        $node = $node->withProps(self::localizeSlots($node->props, $locale));

        $translations = $node->bindings[self::BINDING] ?? null;
        if (!is_array($translations)) {
            return $node;
        }
        $values = $translations[$locale] ?? null;
        if (!is_array($values) || $values === []) {
            return $node;
        }

        $props = $node->props;
        foreach ($values as $path => $value) {
            if (!is_string($path) || $path === '' || (!is_scalar($value) && $value !== null)) {
                continue;
            }
            $props = self::setPropPath($props, $path, $value);
        }

        return $node->withProps($props);
    }

    /**
     * @param array<string, mixed> $props
     * @return array<string, mixed>
     */
    private static function localizeSlots(array $props, string $locale): array
    {
        if (!is_array($props['slots'] ?? null)) {
            return $props;
        }
        foreach ($props['slots'] as $slotId => $nodes) {
            if (!is_array($nodes)) {
                continue;
            }
            foreach ($nodes as $index => $raw) {
                if (is_array($raw) && isset($raw['id'], $raw['type'])) {
                    $props['slots'][$slotId][$index] = self::localizeNode(DocumentNode::fromArray($raw), $locale)->toArray();
                }
            }
        }

        return $props;
    }

    /** @param array<string, true> $found */
    private static function collect(DocumentNode $node, array &$found): void
    {
        $translations = $node->bindings[self::BINDING] ?? null;
        if (is_array($translations)) {
            foreach (array_keys($translations) as $locale) {
                if (is_string($locale) && self::isValidCode($locale)) {
                    $found[strtolower($locale)] = true;
                }
            }
        }
        foreach ($node->children as $child) {
            self::collect($child, $found);
        }
        foreach (is_array($node->props['slots'] ?? null) ? $node->props['slots'] : [] as $nodes) {
            foreach (is_array($nodes) ? $nodes : [] as $raw) {
                if (is_array($raw) && isset($raw['id'], $raw['type'])) {
                    self::collect(DocumentNode::fromArray($raw), $found);
                }
            }
        }
    }

    /** @param array<string, mixed> $props @return array<string, mixed> */
    private static function setPropPath(array $props, string $path, mixed $value): array
    {
        $segments = explode('.', $path, 2);
        if (count($segments) === 2 && in_array($segments[0], ['attributes', 'public_props'], true) && $segments[1] !== '') {
            $map = is_array($props[$segments[0]] ?? null) ? $props[$segments[0]] : [];
            $map[$segments[1]] = $value;
            $props[$segments[0]] = $map;

            return $props;
        }
        $props[$path] = $value;

        return $props;
    }
}
