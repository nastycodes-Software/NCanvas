<?php

declare(strict_types=1);

namespace NCanvas\Engine\Document;

/**
 * What counts as *content* — the server twin of `lib/document/contentModel.ts`.
 *
 * The Builder has two editing modes. Content mode lets an editor change what
 * a page says: copy, links, images, the values a Component exposes for exactly
 * that purpose. Design mode is the full Builder. The line between the two is
 * drawn here, once, from metadata the document model already carries — a
 * public prop's declared role or the prop paths it targets, an element's tag
 * and attributes, a built-in node's prop schema — so neither the Builder nor
 * the save path has to know a single prop by name.
 */
final class ContentRole
{
    public const CONTENT = 'content';
    public const DESIGN = 'design';

    /** @var list<string> Attributes whose value is editorial: what a visitor reads, follows or sees. */
    public const CONTENT_ATTRIBUTES = [
        'href', 'src', 'srcset', 'alt', 'title', 'placeholder', 'poster', 'datetime', 'value', 'aria-label', 'label', 'download', 'cite',
    ];

    /** @var list<string> Tags whose text node is never editorial copy. */
    private const NON_TEXT_TAGS = [
        'svg', 'g', 'defs', 'symbol', 'use', 'path', 'circle', 'ellipse', 'rect', 'line', 'polyline', 'polygon', 'lineargradient', 'radialgradient', 'stop', 'mask', 'clippath', 'pattern', 'marker',
        'br', 'wbr', 'hr', 'script', 'style', 'source', 'track', 'col', 'colgroup', 'picture', 'map', 'area', 'canvas', 'select', 'datalist', 'ul', 'ol', 'dl', 'table', 'thead', 'tbody', 'tfoot', 'tr', 'form', 'fieldset',
    ];

    /** @var list<string> Prop types that describe editorial values when nothing more specific is known. */
    private const CONTENT_PROP_TYPES = ['string', 'text', 'url', 'media', 'array', 'object', 'json'];

    /** @var array<string, list<string>> Built-in nodes whose content props the registry declares without a schema. */
    private const BUILT_IN_CONTENT_FALLBACK = ['image' => ['src', 'alt']];

    /**
     * The role of a Component's public prop.
     *
     * An explicit role always wins. Otherwise a prop is content when it writes
     * text or a content attribute somewhere in the Component, design when it
     * only writes anything else (a class, an SVG path, a `data-*` hook), and,
     * with no target to judge by, whatever its type suggests.
     *
     * @param array<string, mixed> $prop
     */
    public static function publicPropRole(array $prop): string
    {
        $role = $prop['role'] ?? null;
        if ($role === self::CONTENT || $role === self::DESIGN) {
            return $role;
        }
        $targets = is_array($prop['targets'] ?? null) ? $prop['targets'] : [];
        if ($targets === [] && is_string($prop['target_prop'] ?? null)) {
            $targets = [['prop' => $prop['target_prop']]];
        }
        if ($targets !== []) {
            foreach ($targets as $target) {
                if (is_array($target) && is_string($target['prop'] ?? null) && self::isContentPath($target['prop'])) {
                    return self::CONTENT;
                }
            }

            return self::DESIGN;
        }
        $type = is_string($prop['type'] ?? null) ? $prop['type'] : 'string';

        return in_array($type, self::CONTENT_PROP_TYPES, true) ? self::CONTENT : self::DESIGN;
    }

    /**
     * The role of one built-in node prop (heading text, button URL, grid columns …).
     *
     * @param array<string, mixed> $schema
     */
    public static function builtInPropRole(array $schema): string
    {
        $role = $schema['role'] ?? null;
        if ($role === self::CONTENT || $role === self::DESIGN) {
            return $role;
        }

        return ($schema['type'] ?? null) === 'select' ? self::DESIGN : self::CONTENT;
    }

    /** Whether a prop path on an element addresses content. */
    public static function isContentPath(string $path): bool
    {
        if ($path === 'text') {
            return true;
        }
        if (str_starts_with($path, 'attributes.')) {
            return in_array(substr($path, strlen('attributes.')), self::CONTENT_ATTRIBUTES, true);
        }

        return false;
    }

    /**
     * The prop keys of a non-instance node an editor may change, given the
     * node's type. For an element that is `text` (unless the tag never carries
     * copy) and `attributes` — the attribute map itself is then judged with
     * {@see isContentAttribute()}.
     *
     * @return list<string>
     */
    public static function contentPropKeys(DocumentNode $node, ComponentRegistry $registry): array
    {
        if ($node->type === 'element') {
            $tag = strtolower((string) ($node->props['tag'] ?? 'div'));
            $keys = ['attributes'];
            if (!in_array($tag, self::NON_TEXT_TAGS, true) && !HtmlElementCatalog::isVoid($tag)) {
                $keys[] = 'text';
            }

            return $keys;
        }
        if ($node->type === 'component_instance') {
            return [];
        }
        $definition = $registry->tryGet($node->type);
        $keys = [];
        foreach ($definition?->propSchema ?? [] as $key => $schema) {
            if (is_array($schema) && self::builtInPropRole($schema) === self::CONTENT) {
                $keys[] = (string) $key;
            }
        }

        return $keys !== [] ? $keys : (self::BUILT_IN_CONTENT_FALLBACK[$node->type] ?? []);
    }

    public static function isContentAttribute(string $name): bool
    {
        return in_array(strtolower($name), self::CONTENT_ATTRIBUTES, true);
    }
}
