<?php

declare(strict_types=1);

// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Messages are sent as JSON and escaped where they are shown.

namespace NCanvas\Engine\Document;

use NCanvas\Engine\Support\IdGenerator;

/**
 * What a Page inherits from its Page Template, and how it keeps inheriting.
 *
 * A Page Template composes the Components that surround a Page — a header
 * before the Content placeholder, a footer after it. Creating a Page copies
 * those nodes onto it, and this class is what keeps the copy a *relationship*
 * rather than a one-time transfer:
 *
 *   Template master  →  Page instance  +  page-local overrides
 *
 * Every inherited node on a Page carries `metadata.template_origin`: which
 * template it came from, which template node it stands for, and the exact
 * form of that template node the Page last inherited — its *base*. The base is
 * what makes the merge honest. Whatever differs between the Page's node and
 * its base is something the Page changed on purpose and wins; everything else
 * follows the template. A template edit therefore reaches every Page that
 * still inherits, and an override made on one Page stays that Page's alone —
 * without flattening the whole node into a local copy because one value was
 * touched.
 *
 * Structure follows the template too: a node added to the template appears on
 * the Page, a removed one disappears, a reorder reorders. The Page's own
 * content keeps its place around them, and a node a user has explicitly
 * detached is the Page's from then on and follows nothing.
 *
 * The merge is applied whenever a Page document is read for editing, preview
 * or publication, never behind the author's back on write: what a Page stores
 * is what its author last saw and saved, base included, so the next read can
 * tell a template change from a page change again.
 */
final class TemplateInheritance
{
    /** The metadata key an inherited node carries. */
    public const ORIGIN_KEY = 'template_origin';

    /** Which side of the Content placeholder an inherited node stands on. */
    public const REGIONS = ['before', 'after'];

    /** Instance props that are keyed collections and merge per key. */
    private const KEYED_PROPS = ['public_props', 'local_overrides', 'slots'];

    public function __construct(private readonly IdGenerator $ids)
    {
    }

    // ── Reading the relationship ──────────────────────────────────

    /**
     * The origin an inherited node records, or null for a page-owned node.
     *
     * The `region` says on which side of the template's Content placeholder
     * the node stands — `before` (a header) or `after` (a footer) — so an
     * editor knows where the Page's own content ends without reading the
     * template. Pages stamped before the region was recorded carry null until
     * their next read.
     *
     * @return array{template_id: string, node_id: string, base: array<string, mixed>|null, detached: bool, region: 'before'|'after'|null}|null
     */
    public static function origin(DocumentNode $node): ?array
    {
        $origin = $node->metadata[self::ORIGIN_KEY] ?? null;
        if (!is_array($origin) || !is_string($origin['template_id'] ?? null) || !is_string($origin['node_id'] ?? null)) {
            return null;
        }
        $region = $origin['region'] ?? null;

        return [
            'template_id' => $origin['template_id'],
            'node_id' => $origin['node_id'],
            'base' => is_array($origin['base'] ?? null) ? $origin['base'] : null,
            'detached' => ($origin['detached'] ?? false) === true,
            'region' => in_array($region, self::REGIONS, true) ? $region : null,
        ];
    }

    /** Whether a node still follows the given template. */
    public static function inherits(DocumentNode $node, string $templateId): bool
    {
        $origin = self::origin($node);

        return $origin !== null && $origin['template_id'] === $templateId && !$origin['detached'];
    }

    // ── Creating the relationship ─────────────────────────────────

    /**
     * The template as it is handed to a new Page: every inheritable root node
     * marked with its origin and its base, so the copy the Page receives knows
     * where it came from. The Content placeholder is not inheritable — it is a
     * position, not content — and is left alone.
     */
    public static function stampTemplate(PageDocument $template, string $templateId): PageDocument
    {
        $children = [];
        $region = 'before';
        foreach ($template->root->children as $child) {
            if ($child->type === ArtifactDocumentPolicy::TEMPLATE_CONTENT_TYPE) {
                $children[] = $child;
                $region = 'after';
                continue;
            }
            $children[] = self::withOrigin($child, $templateId, $child->id, self::baseOf($child), false, $region);
        }

        return $template->withRoot($template->root->withChildren($children));
    }

    /**
     * Stop a node from following its template. It keeps everything it shows;
     * it just stops receiving. The origin stays recorded, so the Builder can
     * still say where the node came from.
     */
    public function detach(PageDocument $page, string $nodeId): PageDocument
    {
        $node = $page->requireNode($nodeId);
        $origin = self::origin($node);
        if ($origin === null) {
            throw new DocumentException("Node [{$nodeId}] is not inherited from a template.");
        }
        if ($origin['detached']) {
            throw new DocumentException("Node [{$nodeId}] is already detached from its template.");
        }
        $detached = self::withOrigin($node, $origin['template_id'], $origin['node_id'], $origin['base'], true, $origin['region']);

        return $page->withRoot(self::replaceNode($page->root, $nodeId, $detached));
    }

    // ── Applying the relationship ─────────────────────────────────

    /**
     * The Page as it inherits from its template right now.
     *
     * Template nodes before the Content placeholder come first, the Page's own
     * content follows, template nodes after the placeholder close the Page.
     * A Page node that still inherits is merged onto its current template
     * node; a template node the Page has never seen is added; a Page node whose
     * template node is gone is dropped. Detached and page-owned nodes are kept
     * exactly where the Page put them relative to the inherited ones.
     */
    public function apply(PageDocument $page, PageDocument $template, string $templateId): PageDocument
    {
        [$before, $after] = self::split($template);

        // Which inherited nodes the Page holds, by the template node they stand
        // for — and which template slots a *detached* node still occupies. A
        // detached header is the Page's own header now, but it is still the
        // header: the template's must not appear beside it.
        $linked = [];
        $detached = [];
        foreach ($page->root->children as $child) {
            $origin = self::origin($child);
            if ($origin === null || $origin['template_id'] !== $templateId) {
                continue;
            }
            if ($origin['detached']) {
                $detached[$origin['node_id']] ??= $child;
            } elseif (!isset($linked[$origin['node_id']])) {
                $linked[$origin['node_id']] = $child;
            }
        }
        $slotIds = array_map(static fn (DocumentNode $n): string => $n->id, [...$template->root->children]);
        $occupies = static fn (DocumentNode $child): bool => ($origin = self::origin($child)) !== null
            && $origin['template_id'] === $templateId
            && ((($linked[$origin['node_id']] ?? null) === $child) || ($origin['detached'] && ($detached[$origin['node_id']] ?? null) === $child && in_array($origin['node_id'], $slotIds, true)));

        // Where the Page's own nodes sit relative to the inherited ones: above
        // the first leading template node, below the last trailing one, or in
        // the content between. That position is the author's and is kept. A
        // linked node whose template node no longer exists is not carried
        // over at all: the template removed it.
        $beforeIds = array_map(static fn (DocumentNode $n): string => $n->id, $before);
        $afterIds = array_map(static fn (DocumentNode $n): string => $n->id, $after);
        $firstLeading = null;
        $lastTrailing = null;
        foreach ($page->root->children as $index => $child) {
            if (!$occupies($child)) {
                continue;
            }
            $originId = (string) self::origin($child)['node_id'];
            if ($firstLeading === null && in_array($originId, $beforeIds, true)) {
                $firstLeading = $index;
            }
            if (in_array($originId, $afterIds, true)) {
                $lastTrailing = $index;
            }
        }
        $top = [];
        $content = [];
        $bottom = [];
        foreach ($page->root->children as $index => $child) {
            if ($occupies($child)) {
                continue;
            }
            $origin = self::origin($child);
            if ($origin !== null && $origin['template_id'] === $templateId && !$origin['detached']) {
                // Inherited, but its template node is gone: the template removed it.
                continue;
            }
            if ($firstLeading !== null && $index < $firstLeading) {
                $top[] = $child;
            } elseif ($lastTrailing !== null && $index > $lastTrailing) {
                $bottom[] = $child;
            } else {
                $content[] = $child;
            }
        }

        // A slot is filled by the merged inherited node, by the detached node
        // the Page made its own in that place, or by a fresh copy of a
        // template node the Page has never seen. Either way the node learns
        // which side of the content it stands on.
        $fill = fn (DocumentNode $node, string $region): DocumentNode => isset($detached[$node->id])
            ? self::withRegion($detached[$node->id], $region)
            : $this->inherit($node, $linked[$node->id] ?? null, $templateId, $region);

        $children = $top;
        foreach ($before as $node) {
            $children[] = $fill($node, 'before');
        }
        $children = [...$children, ...$content];
        foreach ($after as $node) {
            $children[] = $fill($node, 'after');
        }
        $children = [...$children, ...$bottom];

        return $page->withRoot($page->root->withChildren($children));
    }

    // ── Recovering the relationship ───────────────────────────────

    /**
     * Link a Page created before origins were recorded to its template.
     *
     * Only what is unambiguous is linked: the Page's leading nodes are matched
     * one by one against the template nodes before the placeholder, its
     * trailing nodes against those after it, and matching stops at the first
     * node that is not the same kind of thing (for a Component instance, the
     * same Component). The base recorded is the *template's* node, so any
     * difference the Page already had counts as its own override and nothing
     * the Page shows is lost. The report says what was linked, what was left,
     * and where the Page and the template disagreed.
     *
     * @return array{document: PageDocument, linked: list<string>, unmatched: list<string>, differing: list<string>, changed: bool}
     */
    public function reconstruct(PageDocument $page, PageDocument $template, string $templateId): array
    {
        [$before, $after] = self::split($template);
        $children = $page->root->children;
        $linked = [];
        $differing = [];
        $matchedIndexes = [];

        foreach ($children as $child) {
            if (self::origin($child) !== null) {
                // Already carries a relationship (this template or another): nothing to recover.
                return ['document' => $page, 'linked' => [], 'unmatched' => [], 'differing' => [], 'changed' => false];
            }
        }

        $count = count($children);
        // Leading nodes, top down.
        foreach ($before as $index => $templateNode) {
            if (!isset($children[$index]) || !self::sameKind($children[$index], $templateNode)) {
                break;
            }
            $matchedIndexes[$index] = $templateNode;
        }
        // Trailing nodes, bottom up — never overlapping a leading match.
        $trailing = array_reverse($after);
        foreach ($trailing as $offset => $templateNode) {
            $index = $count - 1 - $offset;
            if ($index < 0 || isset($matchedIndexes[$index]) || !self::sameKind($children[$index], $templateNode)) {
                break;
            }
            $matchedIndexes[$index] = $templateNode;
        }

        $result = [];
        foreach ($children as $index => $child) {
            $templateNode = $matchedIndexes[$index] ?? null;
            if ($templateNode === null) {
                $result[] = $child;
                continue;
            }
            if (!self::same(self::comparable($child), self::comparable($templateNode))) {
                $differing[] = $child->id;
            }
            $region = in_array($templateNode, $before, true) ? 'before' : 'after';
            $result[] = self::withOrigin($child, $templateId, $templateNode->id, self::baseOf($templateNode), false, $region);
            $linked[] = $child->id;
        }

        $unmatched = [];
        foreach ([...$before, ...$after] as $templateNode) {
            if (!in_array($templateNode, $matchedIndexes, true)) {
                $unmatched[] = $templateNode->id;
            }
        }

        return [
            'document' => $linked === [] ? $page : $page->withRoot($page->root->withChildren($result)),
            'linked' => $linked,
            'unmatched' => $unmatched,
            'differing' => $differing,
            'changed' => $linked !== [],
        ];
    }

    // ── The merge ─────────────────────────────────────────────────

    /**
     * One inherited node as the Page should now hold it.
     *
     * With no Page node, the template node is new: it is copied with fresh
     * ids. With one, the template node is the structure and every value the
     * Page changed since its base is written over it.
     */
    private function inherit(DocumentNode $templateNode, ?DocumentNode $pageNode, string $templateId, string $region): DocumentNode
    {
        $base = self::baseOf($templateNode);
        if ($pageNode === null) {
            return self::withOrigin($this->freshIds($templateNode), $templateId, $templateNode->id, $base, false, $region);
        }

        $origin = self::origin($pageNode);
        $previousBase = $origin['base'] ?? null;
        // A node without a recorded base cannot say what it changed, so it
        // takes the template as it is. Reconstruction records a base precisely
        // to avoid arriving here.
        $previous = $previousBase !== null ? DocumentNode::fromArray($previousBase) : $templateNode;

        $merged = self::merge($templateNode, $pageNode, $previous);

        // The Page keeps its own id and its own metadata — what it recorded
        // about this node is the Page's — and the origin is rewritten to the
        // template node as it is now, which is the base the next read diffs
        // against.
        $metadata = [...$merged->metadata, ...$pageNode->metadata];
        unset($metadata[self::ORIGIN_KEY]);

        return self::withOrigin(
            self::identifiedAs($merged->withMetadata($metadata), $pageNode->id),
            $templateId,
            $templateNode->id,
            $base,
            false,
            $region,
        );
    }

    /** The same node under another id. */
    private static function identifiedAs(DocumentNode $node, string $id): DocumentNode
    {
        return new DocumentNode(
            id: $id,
            type: $node->type,
            name: $node->name,
            children: $node->children,
            props: $node->props,
            styles: $node->styles,
            responsiveStyles: $node->responsiveStyles,
            visibility: $node->visibility,
            bindings: $node->bindings,
            metadata: $node->metadata,
            classes: $node->classes,
        );
    }

    /**
     * Three-way merge of one node: the template's current node is the
     * structure, and each value the Page holds that differs from the base the
     * Page inherited it from is the Page's and is kept.
     */
    private static function merge(DocumentNode $template, DocumentNode $page, DocumentNode $base): DocumentNode
    {
        // A different kind of node — or an instance of a different Component —
        // is a structural change: nothing the Page set on the old one applies.
        if ($template->type !== $base->type || self::componentOf($template) !== self::componentOf($base)) {
            return $template;
        }

        $node = $template;

        if ($page->name !== $base->name) {
            $node = $node->withName($page->name);
        }
        if ($page->classes !== $base->classes) {
            $node = $node->withClasses($page->classes);
        }
        if (!self::same($page->visibility, $base->visibility)) {
            $node = $node->withVisibility(self::mergeKeyed($template->visibility, $page->visibility, $base->visibility));
        }
        if (!self::same($page->bindings, $base->bindings)) {
            $node = $node->withBindings(self::mergeKeyed($template->bindings, $page->bindings, $base->bindings));
        }
        if (!self::same($page->styles, $base->styles)) {
            $node = $node->withStyles(self::mergeKeyed($template->styles, $page->styles, $base->styles));
        }

        $props = $template->props;
        foreach (array_unique([...array_keys($page->props), ...array_keys($base->props)]) as $key) {
            $pageValue = $page->props[$key] ?? null;
            $baseValue = $base->props[$key] ?? null;
            if (self::same($pageValue, $baseValue)) {
                continue;
            }
            if (in_array($key, self::KEYED_PROPS, true) && is_array($pageValue) && (is_array($baseValue) || $baseValue === null)) {
                $props[$key] = self::mergeKeyed(
                    is_array($template->props[$key] ?? null) ? $template->props[$key] : [],
                    $pageValue,
                    is_array($baseValue) ? $baseValue : [],
                );
                continue;
            }
            if (array_key_exists($key, $page->props)) {
                $props[$key] = $pageValue;
            } else {
                unset($props[$key]);
            }
        }
        $node = $node->withProps($props);

        // Children are the template's unless the Page reshaped them itself.
        if (!self::same(self::childArrays($page), self::childArrays($base))) {
            $node = $node->withChildren($page->children);
        }

        return $node;
    }

    /**
     * Per-key three-way merge: a key the Page changed keeps the Page's value,
     * every other key is the template's.
     *
     * @param array<string, mixed> $template
     * @param array<string, mixed> $page
     * @param array<string, mixed> $base
     * @return array<string, mixed>
     */
    private static function mergeKeyed(array $template, array $page, array $base): array
    {
        $result = $template;
        foreach (array_unique([...array_keys($page), ...array_keys($base)]) as $key) {
            $pageValue = $page[$key] ?? null;
            $baseValue = $base[$key] ?? null;
            if (self::same($pageValue, $baseValue) && array_key_exists($key, $page) === array_key_exists($key, $base)) {
                continue;
            }
            if (array_key_exists($key, $page)) {
                $result[$key] = $pageValue;
            } else {
                unset($result[$key]);
            }
        }

        return $result;
    }

    // ── Helpers ───────────────────────────────────────────────────

    /**
     * The template's root children in two groups: before and after the
     * Content placeholder. Without a placeholder everything leads.
     *
     * @return array{0: list<DocumentNode>, 1: list<DocumentNode>}
     */
    private static function split(PageDocument $template): array
    {
        $before = [];
        $after = [];
        $seenPlaceholder = false;
        foreach ($template->root->children as $child) {
            if ($child->type === ArtifactDocumentPolicy::TEMPLATE_CONTENT_TYPE) {
                $seenPlaceholder = true;
                continue;
            }
            if ($seenPlaceholder) {
                $after[] = $child;
            } else {
                $before[] = $child;
            }
        }

        return [$before, $after];
    }

    /** @param array<string, mixed>|null $base */
    private static function withOrigin(DocumentNode $node, string $templateId, string $nodeId, ?array $base, bool $detached, ?string $region): DocumentNode
    {
        return $node->withMetadata([...$node->metadata, self::ORIGIN_KEY => [
            'template_id' => $templateId,
            'node_id' => $nodeId,
            'base' => $base,
            'detached' => $detached,
            'region' => $region,
        ]]);
    }

    /** The same origin, with the region the template currently gives the node. */
    private static function withRegion(DocumentNode $node, string $region): DocumentNode
    {
        $origin = $node->metadata[self::ORIGIN_KEY] ?? null;
        if (!is_array($origin)) {
            return $node;
        }

        return $node->withMetadata([...$node->metadata, self::ORIGIN_KEY => [...$origin, 'region' => $region]]);
    }

    /**
     * The form of a template node a Page records as its base: the node itself,
     * without any origin of its own.
     *
     * @return array<string, mixed>
     */
    private static function baseOf(DocumentNode $node): array
    {
        $metadata = $node->metadata;
        unset($metadata[self::ORIGIN_KEY]);

        return $node->withMetadata($metadata)->toArray();
    }

    /** @return array<string, mixed> */
    private static function comparable(DocumentNode $node): array
    {
        $array = self::baseOf($node);
        unset($array['id'], $array['metadata']);

        return $array;
    }

    private static function sameKind(DocumentNode $a, DocumentNode $b): bool
    {
        return $a->type === $b->type && self::componentOf($a) === self::componentOf($b);
    }

    private static function componentOf(DocumentNode $node): ?string
    {
        return is_string($node->props['component_id'] ?? null) ? $node->props['component_id'] : null;
    }

    /** @return list<array<string, mixed>> */
    private static function childArrays(DocumentNode $node): array
    {
        return array_map(static fn (DocumentNode $child): array => $child->toArray(), $node->children);
    }

    /** Value equality that does not care about key order. */
    private static function same(mixed $a, mixed $b): bool
    {
        return self::normalize($a) === self::normalize($b);
    }

    private static function normalize(mixed $value): mixed
    {
        // Serialisation writes an empty map as an object so it stays a map in
        // JSON; two such objects are never identical, so they are compared as
        // the maps they stand for.
        if ($value instanceof \stdClass) {
            $value = (array) $value;
        }
        if (!is_array($value)) {
            return $value;
        }
        $normalized = [];
        foreach ($value as $key => $item) {
            $normalized[$key] = self::normalize($item);
        }
        if (!array_is_list($normalized)) {
            ksort($normalized);
        }

        return $normalized;
    }

    private function freshIds(DocumentNode $node): DocumentNode
    {
        return new DocumentNode(
            id: $this->ids->generate('node'),
            type: $node->type,
            name: $node->name,
            children: array_map(fn (DocumentNode $child): DocumentNode => $this->freshIds($child), $node->children),
            props: $node->props,
            styles: $node->styles,
            responsiveStyles: $node->responsiveStyles,
            visibility: $node->visibility,
            bindings: $node->bindings,
            metadata: $node->metadata,
            classes: $node->classes,
        );
    }

    private static function replaceNode(DocumentNode $node, string $id, DocumentNode $replacement): DocumentNode
    {
        if ($node->id === $id) {
            return $replacement;
        }

        return $node->withChildren(array_map(
            static fn (DocumentNode $child): DocumentNode => self::replaceNode($child, $id, $replacement),
            $node->children,
        ));
    }
}
