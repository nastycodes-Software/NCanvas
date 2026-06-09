<?php

declare(strict_types=1);

// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Messages are sent as JSON and escaped where they are shown.

namespace NCanvas\Engine\Document;

/** Expands repeat bindings and resolves scoped values into a render-only tree. */
final class DocumentBindingResolver
{
    private const MAX_EFFECTIVE_NODES = 5000;
    private const MAX_REPEAT_ITEMS = 1000;
    private const PAGE_SOURCES = ['page.title', 'page.slug', 'page.path', 'page.description', 'page.seo_title', 'page.seo_description', 'page.locale', 'page.locales', 'page.url'];
    /**
     * Prefixes a top-level source may carry besides the page facts:
     * `component.` (an instance's public props) and `data.` (the website's
     * data sets, `data.<identifier>[.<path>]`), `shop.` (the website's shop) and the
     * entity of a dynamic page (`product.`, `category.`, `collection.` — a category or
     * collection carries the products it lists under `.products`). Kept in sync with
     * `SCOPE_PREFIXES` in `web/src/lib/document/bindings.ts`.
     */
    private const SCOPE_PREFIXES = ['component.', 'data.', 'site.', 'post.', 'posts', 'archive.', 'shop.', 'product.', 'category.'];

    /** @param array<string, mixed> $context */
    public static function resolve(PageDocument $document, array $context): PageDocument
    {
        $count = 0;
        $roots = self::resolveNode($document->root, [$context], '', $count, false);
        if (count($roots) !== 1) {
            throw new DocumentException('The document root cannot be repeated.');
        }
        return $document->withRoot($roots[0]);
    }

    /**
     * @param list<array<string, mixed>> $scopes
     * @return list<DocumentNode>
     */
    private static function resolveNode(DocumentNode $node, array $scopes, string $scopeToken, int &$count, bool $skipRepeat): array
    {
        $componentContext = $node->metadata['component_context'] ?? null;
        if (is_array($componentContext)) {
            $scopes[] = ['component' => $componentContext];
        }

        $repeat = !$skipRepeat && is_array($node->bindings['$repeat'] ?? null) ? $node->bindings['$repeat'] : null;
        if ($repeat !== null && is_string($repeat['source'] ?? null)) {
            [$found, $items] = self::lookup($repeat['source'], $scopes);
            if (!$found || !is_array($items) || !array_is_list($items)) {
                return [];
            }
            $items = self::filterItems($items, $repeat['filter'] ?? null);
            if (count($items) > self::MAX_REPEAT_ITEMS) {
                throw new DocumentException(sprintf('Repeat [%s] exceeds the maximum of %d items.', $node->id, self::MAX_REPEAT_ITEMS));
            }
            $alias = is_string($repeat['as'] ?? null) && preg_match('/^[a-z][a-z0-9_]*$/i', $repeat['as']) === 1 ? $repeat['as'] : 'item';
            $keyPath = is_string($repeat['key'] ?? null) ? trim($repeat['key']) : '';
            $result = [];
            $duplicates = [];
            foreach ($items as $index => $item) {
                $itemKey = $keyPath !== '' ? self::walkPath($item, explode('.', $keyPath)) : [false, null];
                $key = $itemKey[0] && (is_scalar($itemKey[1]) || $itemKey[1] === null) ? get_debug_type($itemKey[1]) . ':' . (string) $itemKey[1] : 'index:' . $index;
                $ordinal = $duplicates[$key] ?? 0;
                $duplicates[$key] = $ordinal + 1;
                $occurrence = hash('sha256', $scopeToken . "\0" . $node->id . "\0" . $key . "\0" . $ordinal);
                $copy = self::reidentify($node, $occurrence);
                $bindings = $copy->bindings;
                unset($bindings['$repeat']);
                $copy = $copy->withBindings($bindings)->withMetadata([...$copy->metadata, 'repeat_template_id' => $node->id, 'repeat_index' => $index]);
                $itemScope = [$alias => $item, 'item' => $item, 'index' => $index];
                array_push($result, ...self::resolveNode($copy, [...$scopes, $itemScope], $occurrence, $count, true));
            }
            return $result;
        }

        $props = $node->props;
        $foreign = false;
        foreach ($node->bindings as $targetProp => $binding) {
            // `$when` belongs to Component resolution (WebComponentResolver),
            // which has already applied it by the time a document gets here.
            if ($targetProp === '$repeat' || $targetProp === '$when' || !is_array($binding) || !is_string($binding['source'] ?? null)) {
                continue;
            }
            [$found, $value] = self::lookup($binding['source'], $scopes);
            if ($found) {
                $props = self::setPropPath($props, (string) $targetProp, self::decorate($value, $binding));
                // Data may come from anybody. Only what was typed on the page, or into a Component on it, may contain shortcodes.
                $foreign = $foreign || ($targetProp === 'text' && !str_starts_with($binding['source'], 'component.'));
            }
        }
        $children = [];
        foreach ($node->children as $child) {
            array_push($children, ...self::resolveNode($child, $scopes, $scopeToken, $count, false));
        }
        if (++$count > self::MAX_EFFECTIVE_NODES) {
            throw new DocumentException('Resolved document exceeds the maximum node count.');
        }
        $node = $node->withProps($props)->withChildren($children);

        return [$foreign ? $node->withMetadata([...$node->metadata, 'foreign_text' => true]) : $node];
    }

    /** @param list<array<string, mixed>> $scopes @return array{bool, mixed} */
    private static function lookup(string $path, array $scopes): array
    {
        for ($i = count($scopes) - 1; $i >= 0; $i--) {
            if ($i === 0 && !in_array($path, self::PAGE_SOURCES, true) && !self::hasScopePrefix($path)) {
                continue;
            }
            if (array_key_exists($path, $scopes[$i])) {
                return [true, $scopes[$i][$path]];
            }
            $resolved = self::walkPath($scopes[$i], explode('.', $path));
            if ($resolved[0]) {
                return $resolved;
            }
        }
        return [false, null];
    }

    /**
     * A value binding may carry a `prefix` and a `suffix` that wrap a scalar
     * value (`#` + a section key, `tel:` + a number, a price + ` €`), so a
     * data set stores the fact once and the document derives its addresses.
     * Empty and non-scalar values pass through untouched.
     *
     * @param array<string, mixed> $binding
     */
    private static function decorate(mixed $value, array $binding): mixed
    {
        $prefix = is_string($binding['prefix'] ?? null) ? $binding['prefix'] : '';
        $suffix = is_string($binding['suffix'] ?? null) ? $binding['suffix'] : '';
        if (($prefix === '' && $suffix === '') || !is_scalar($value) || $value === '' || $value === false) {
            return $value;
        }

        return $prefix . $value . $suffix;
    }

    private static function hasScopePrefix(string $path): bool
    {
        foreach (self::SCOPE_PREFIXES as $prefix) {
            if (str_starts_with($path, $prefix)) {
                return true;
            }
        }

        return false;
    }

    /**
     * `$repeat.filter = {path, equals?}` keeps the items whose value at `path`
     * equals `equals`, or is truthy when no comparison value is given — so a
     * teaser can repeat over the same list a full listing uses and show only
     * what an editor flagged, without a second copy of the data.
     *
     * @param list<mixed> $items
     * @return list<mixed>
     */
    private static function filterItems(array $items, mixed $filter): array
    {
        if (!is_array($filter) || !is_string($filter['path'] ?? null) || trim($filter['path']) === '') {
            return $items;
        }
        $segments = explode('.', trim($filter['path']));
        $hasComparison = array_key_exists('equals', $filter);
        $kept = [];
        foreach ($items as $item) {
            [$found, $value] = self::walkPath($item, $segments);
            if (!$found) {
                continue;
            }
            if ($hasComparison ? $value === $filter['equals'] : (bool) $value) {
                $kept[] = $item;
            }
        }

        return $kept;
    }

    /** @param list<string> $segments @return array{bool, mixed} */
    private static function walkPath(mixed $value, array $segments): array
    {
        foreach ($segments as $segment) {
            if ($segment === '' || !is_array($value) || !array_key_exists($segment, $value)) {
                return [false, null];
            }
            $value = $value[$segment];
        }
        return [true, $value];
    }

    private static function reidentify(DocumentNode $node, string $occurrence): DocumentNode
    {
        $sourceId = $node->id;
        $children = array_map(fn (DocumentNode $child): DocumentNode => self::reidentify($child, $occurrence), $node->children);
        return $node->withChildren($children)->reidentify('node_' . substr(hash('sha256', $occurrence . "\0" . $sourceId), 0, 24));
    }

    /** @param array<string, mixed> $props @return array<string, mixed> */
    private static function setPropPath(array $props, string $path, mixed $value): array
    {
        $segments = explode('.', $path);
        if (count($segments) !== 2 || $segments[0] !== 'attributes' || $segments[1] === '') {
            $props[$path] = $value;
            return $props;
        }
        $attributes = is_array($props['attributes'] ?? null) ? $props['attributes'] : [];
        $attributes[$segments[1]] = $value;
        $props['attributes'] = $attributes;
        return $props;
    }
}
