<?php

declare(strict_types=1);

// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Messages are sent as JSON and escaped where they are shown.

namespace NCanvas\Engine\Document;

use NCanvas\Engine\Support\IdGenerator;

/**
 * Deterministic, validated transformations of a PageDocument.
 *
 * Every operation validates structural invariants (unique ids, registry
 * membership, parent/child policies, depth/node limits) and returns the new
 * immutable document plus operation metadata. These operations are the single
 * mutation surface shared by the visual editor, templates, importers and
 * future AI agents.
 *
 * Result contract: each method returns array{document: PageDocument, result: array<string,mixed>}
 * where `result` carries machine-readable outcomes (e.g. created node ids) so
 * callers can chain operations without inspecting the tree.
 */
final class DocumentOperations
{
    private const STYLE_KEY_PATTERN = '/^[a-z][a-z0-9_]*$/';

    public function __construct(
        private readonly ComponentRegistry $registry,
        private readonly IdGenerator $ids,
    ) {
    }

    /**
     * @param array<string, mixed> $props
     * @param array<string, mixed> $styles
     * @param array<string, mixed> $metadata
     * @return array{0: PageDocument, 1: array<string, mixed>}
     */
    public function createNode(
        PageDocument $document,
        string $parentId,
        int $index,
        string $type,
        array $props = [],
        array $styles = [],
        ?string $name = null,
        array $metadata = [],
    ): array {
        $definition = $this->registry->get($type);
        if ($definition->isAbstractRoot) {
            throw new DocumentException(sprintf('Type "%s" cannot be instantiated.', $type));
        }

        $parent = $document->requireNode($parentId);
        $this->assertElementCanContain($parent);
        $this->assertSemanticChild($parent, $type, $props);
        if (!$definition->allowsParent($parent->type)) {
            throw new DocumentException(sprintf('Type "%s" is not allowed inside "%s".', $type, $parent->type));
        }
        if (!$this->registry->get($parent->type)->allowsChild($type)) {
            throw new DocumentException(sprintf('"%s" cannot contain children of type "%s".', $parent->type, $type));
        }

        $this->assertCapacity($document, 1);

        $nodeId = $this->ids->generate('node');
        $mergedProps = [...$definition->defaultProps, ...$this->sanitizeMap($props, 'props')];
        $this->validateElementProps($type, $mergedProps, false);
        $this->assertSemanticParent($parent, $type, $mergedProps);
        $mergedStyles = [...$definition->defaultStyles, ...$this->sanitizeStyleMap($styles)];

        $newNode = DocumentNode::create($nodeId, $type, $name, $mergedProps, $mergedStyles, $metadata);
        $updatedRoot = $this->insertChild($document->root, $parentId, $index, $newNode);
        $this->assertDepth($updatedRoot);

        return [$document->withRoot($updatedRoot), ['node_id' => $nodeId]];
    }

    /**
     * Insert a complete subtree as one validated operation. Every inserted
     * node receives a fresh id while all authoring state is preserved.
     *
     * @return array{0: PageDocument, 1: array<string, mixed>}
     */
    public function insertSubtree(PageDocument $document, string $parentId, int $index, DocumentNode $subtree): array
    {
        if ($subtree->type === 'page') {
            throw new DocumentException('A document root cannot be inserted as a subtree.');
        }

        $document->requireNode($parentId);
        $this->assertCapacity($document, $subtree->countNodes());

        $copy = $this->regenerateIds($subtree);
        $updated = $document->withRoot($this->insertChild($document->root, $parentId, $index, $copy));
        $this->validate($updated);

        return [$updated, ['node_id' => $copy->id]];
    }

    public function deleteNode(PageDocument $document, string $nodeId): PageDocument
    {
        $root = $document->root;
        if ($root->id === $nodeId) {
            throw new DocumentException('The document root cannot be deleted.');
        }
        if ($root->find($nodeId) === null) {
            throw new DocumentException(sprintf('Node [%s] not found.', $nodeId));
        }

        return $document->withRoot($this->removeChild($root, $nodeId));
    }

    /**
     * @return array{0: PageDocument, 1: array<string, mixed>}
     */
    public function moveNode(PageDocument $document, string $nodeId, string $newParentId, int $index): array
    {
        $node = $document->requireNode($nodeId);
        $target = $document->requireNode($newParentId);
        $this->assertElementCanContain($target);
        $this->assertSemanticChild($target, $node->type, $node->props);

        if ($node->id === $target->id || $node->find($target->id) !== null) {
            throw new DocumentException('A node cannot be moved into itself or its descendants.');
        }
        $definition = $this->registry->get($node->type);
        $this->assertSemanticParent($target, $node->type, $node->props);
        if (!$definition->allowsParent($target->type)) {
            throw new DocumentException(sprintf('Type "%s" is not allowed inside "%s".', $node->type, $target->type));
        }
        if (!$this->registry->get($target->type)->allowsChild($node->type)) {
            throw new DocumentException(sprintf('"%s" cannot contain children of type "%s".', $target->type, $node->type));
        }

        // Normalize index against current sibling count (excluding the node itself when moved within same parent).
        $currentPath = $document->root->pathTo($nodeId);
        $currentParent = null;
        $currentIndex = -1;
        if ($currentPath !== null && count($currentPath) >= 2) {
            $currentParent = $currentPath[count($currentPath) - 2];
            $currentIndex = array_search($node, $currentParent->children, true);
            $currentIndex = $currentIndex === false ? -1 : (int) $currentIndex;
        }

        $withoutNode = $this->removeChild($document->root, $nodeId);
        $siblingCount = count($withoutNode->find($newParentId)?->children ?? []);
        $clampedIndex = max(0, min($index, $siblingCount));

        $movedRoot = $this->insertChild($withoutNode, $newParentId, $clampedIndex, $node);
        $this->assertDepth($movedRoot);

        return [
            $document->withRoot($movedRoot),
            [
                'from_parent_id' => $currentParent?->id,
                'from_index' => $currentIndex,
                'to_index' => $clampedIndex,
            ],
        ];
    }

    /**
     * Duplicate a subtree. All copied nodes receive fresh ids.
     *
     * @return array{0: PageDocument, 1: array<string, mixed>}
     */
    public function duplicateNode(PageDocument $document, string $nodeId, ?string $newParentId = null, ?int $index = null): array
    {
        $source = $document->requireNode($nodeId);
        $path = $document->root->pathTo($nodeId);
        if ($path === null || count($path) < 2) {
            throw new DocumentException('The document root cannot be duplicated.');
        }
        $parent = $path[count($path) - 2];
        $originalIndex = (int) (array_search($source, $parent->children, true));

        $copy = $this->regenerateIds($source);

        $targetParentId = $newParentId ?? $parent->id;
        if ($newParentId !== null) {
            $targetDef = $this->registry->get($copy->type);
            $targetParent = $document->requireNode($newParentId);
            if (!$targetDef->allowsParent($targetParent->type)) {
                throw new DocumentException(sprintf('Type "%s" is not allowed inside "%s".', $copy->type, $targetParent->type));
            }
        } else {
            $index = $originalIndex + 1;
        }

        $this->assertCapacity($document, $copy->countNodes());

        // In-place duplication keeps the source; only cross-parent moves relocate.
        $rootWithoutSource = $document->root;
        $finalIndex = max(0, min($index ?? 0, count($rootWithoutSource->find($targetParentId)?->children ?? [])));
        $newRoot = $this->insertChild($rootWithoutSource, $targetParentId, $finalIndex, $copy);
        $this->assertDepth($newRoot);

        return [
            $document->withRoot($newRoot),
            [
                'node_id' => $copy->id,
                'index' => $finalIndex,
            ],
        ];
    }

    /**
     * Merge props into a node.
     *
     * @param array<string, mixed> $props
     */
    public function updateProps(PageDocument $document, string $nodeId, array $props, bool $replace = false): PageDocument
    {
        $node = $document->requireNode($nodeId);
        $sanitized = $this->sanitizeMap($props, 'props');
        $merged = $replace ? $sanitized : [...$node->props, ...$sanitized];
        $this->validateElementProps($node->type, $merged, $node->children !== []);

        return $document->withRoot($this->mapNode($document->root, $nodeId, fn (DocumentNode $n): DocumentNode => $n->withProps($merged)));
    }

    /**
     * Replace a node's canonical Tailwind class string.
     *
     * The Inspector composes the new string with Tailwind\ClassList, which
     * knows which utility owns which property, so this operation only has to
     * store the result. DocumentNode normalizes and bounds the tokens.
     */
    public function updateClasses(PageDocument $document, string $nodeId, string $classes): PageDocument
    {
        $document->requireNode($nodeId);

        return $document->withRoot($this->mapNode($document->root, $nodeId, fn (DocumentNode $n): DocumentNode => $n->withClasses($classes)));
    }


    /**
     * @param array<string, bool> $visibility
     */
    public function setVisibility(PageDocument $document, string $nodeId, array $visibility): PageDocument
    {
        return $document->withRoot($this->mapNode($document->root, $nodeId, fn (DocumentNode $n): DocumentNode => $n->withVisibility($visibility)));
    }

    public function renameNode(PageDocument $document, string $nodeId, ?string $name): PageDocument
    {
        return $document->withRoot($this->mapNode($document->root, $nodeId, fn (DocumentNode $n): DocumentNode => $n->withName($name)));
    }

    /**
     * @param array<string, mixed> $bindings
     */
    public function updateBindings(PageDocument $document, string $nodeId, array $bindings, bool $replace = false): PageDocument
    {
        $node = $document->requireNode($nodeId);
        $sanitized = $this->sanitizeMap($bindings, 'bindings');
        $merged = $replace ? $sanitized : [...$node->bindings, ...$sanitized];

        return $document->withRoot($this->mapNode($document->root, $nodeId, fn (DocumentNode $n): DocumentNode => $n->withBindings($merged)));
    }

    /**
     * Validate a full document against registry + structural limits.
     * Used on save/import to reject malformed documents early.
     */
    public function validate(PageDocument $document): void
    {
        if ($document->root->countNodes() > PageDocument::MAX_NODES) {
            throw new DocumentException(sprintf('Document exceeds the maximum of %d nodes.', PageDocument::MAX_NODES));
        }
        $this->assertUniqueIds($document->root);
        $this->assertDepth($document->root);
        $this->walkValidate($document->root, 0);
    }

    // â”€â”€ Internal helpers â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€

    private function walkValidate(DocumentNode $node, int $depth): void
    {
        if (!$this->registry->has($node->type)) {
            throw new DocumentException(sprintf('Unknown component type "%s" on node [%s].', $node->type, $node->id));
        }
        $definition = $this->registry->get($node->type);
        $this->validateRepeatBinding($node);
        $this->validateElementProps($node->type, $node->props, $node->children !== []);
        foreach ($node->children as $child) {
            $this->assertSemanticChild($node, $child->type, $child->props);
            if ($child->type === 'element') {
                $parentTag = $node->type === 'element' ? strtolower((string) ($node->props['tag'] ?? 'div')) : null;
                $childTag = strtolower((string) ($child->props['tag'] ?? 'div'));
                $requiredParents = HtmlElementCatalog::requiredParentTags($childTag);
                if ($requiredParents !== null && ($parentTag === null || !in_array($parentTag, $requiredParents, true))) {
                    throw new DocumentException(sprintf('<%s> must be inside one of: %s.', $childTag, implode(', ', $requiredParents)));
                }
            }
            if (!$definition->allowsChild($child->type)) {
                throw new DocumentException(sprintf('"%s" [%s] cannot contain child of type "%s".', $node->type, $node->id, $child->type));
            }
            if (!$this->registry->get($child->type)->allowsParent($node->type)) {
                throw new DocumentException(sprintf('Type "%s" is not allowed inside "%s".', $child->type, $node->type));
            }
            $this->walkValidate($child, $depth + 1);
        }
    }

    private function assertUniqueIds(DocumentNode $root): void
    {
        $root->flattenIds();
    }

    private function validateRepeatBinding(DocumentNode $node): void
    {
        if (!array_key_exists('$repeat', $node->bindings)) {
            return;
        }
        $repeat = $node->bindings['$repeat'];
        if ($node->type === 'page' || !is_array($repeat) || !is_string($repeat['source'] ?? null) || trim($repeat['source']) === '') {
            throw new DocumentException(sprintf('Node [%s] has an invalid repeat binding.', $node->id));
        }
        $alias = $repeat['as'] ?? 'item';
        $key = $repeat['key'] ?? '';
        if (!is_string($alias) || preg_match('/^[a-z][a-z0-9_]*$/i', $alias) !== 1) {
            throw new DocumentException('Repeat alias must be a safe identifier.');
        }
        if (!is_string($key) || ($key !== '' && preg_match('/^[a-z0-9_]+(?:\.[a-z0-9_]+)*$/i', $key) !== 1)) {
            throw new DocumentException('Repeat key must be a dotted field path.');
        }
    }

    /** @param array<string, mixed> $props */
    private function validateElementProps(string $type, array $props, bool $hasChildren): void
    {
        if ($type !== 'element') {
            return;
        }
        $tag = strtolower(trim((string) ($props['tag'] ?? '')));
        if (!HtmlElementCatalog::supports($tag)) {
            throw new DocumentException(sprintf('Unsupported HTML element "%s".', $tag));
        }
        if (HtmlElementCatalog::isVoid($tag) && $hasChildren) {
            throw new DocumentException(sprintf('Void HTML element <%s> cannot contain children.', $tag));
        }
        if (array_key_exists(HtmlElementCatalog::MANAGED_FORM_PROP, $props)) {
            $reference = $props[HtmlElementCatalog::MANAGED_FORM_PROP];
            if (HtmlElementCatalog::behavior($tag) !== HtmlElementCatalog::BEHAVIOR_MANAGED_FORM) {
                throw new DocumentException(sprintf('Only a <form> element can reference a managed form; <%s> cannot.', $tag));
            }
            if (!is_string($reference) || ($reference !== '' && preg_match('/^[A-Za-z0-9_-]{1,64}$/', $reference) !== 1)) {
                throw new DocumentException('A managed form reference must be a form identifier.');
            }
        }

        $attributes = $props['attributes'] ?? [];
        if (!is_array($attributes)) {
            throw new DocumentException('HTML element attributes must be a map.');
        }
        foreach ($attributes as $name => $value) {
            if (!is_string($name) || !HtmlElementCatalog::allowsAttribute($tag, $name)) {
                throw new DocumentException(sprintf('Attribute "%s" is not allowed on <%s>.', is_string($name) ? $name : get_debug_type($name), $tag));
            }
            if (!is_scalar($value) && $value !== null) {
                throw new DocumentException(sprintf('Attribute "%s" must be scalar.', $name));
            }
        }
    }

    private function assertElementCanContain(DocumentNode $node): void
    {
        if ($node->type === 'element' && HtmlElementCatalog::isVoid((string) ($node->props['tag'] ?? 'div'))) {
            throw new DocumentException(sprintf('Void HTML element <%s> cannot contain children.', $node->props['tag'] ?? 'div'));
        }
    }

    /** @param array<string, mixed> $childProps */
    private function assertSemanticParent(DocumentNode $parent, string $childType, array $childProps): void
    {
        if ($childType !== 'element') {
            return;
        }
        $childTag = strtolower((string) ($childProps['tag'] ?? 'div'));
        $requiredParents = HtmlElementCatalog::requiredParentTags($childTag);
        $parentTag = $parent->type === 'element' ? strtolower((string) ($parent->props['tag'] ?? 'div')) : null;
        if ($requiredParents !== null && ($parentTag === null || !in_array($parentTag, $requiredParents, true))) {
            throw new DocumentException(sprintf('<%s> must be inside one of: %s.', $childTag, implode(', ', $requiredParents)));
        }
    }

    /** @param array<string, mixed> $childProps */
    private function assertSemanticChild(DocumentNode $parent, string $childType, array $childProps): void
    {
        if ($parent->type !== 'element') return;
        $allowed = HtmlElementCatalog::allowedChildTags((string) ($parent->props['tag'] ?? 'div'));
        if ($allowed === null) return;
        $childTag = $childType === 'element' ? strtolower((string) ($childProps['tag'] ?? 'div')) : null;
        if ($childTag === null || !in_array($childTag, $allowed, true)) {
            $parentTag = (string) ($parent->props['tag'] ?? 'div');
            // Long content-model lists help nobody; name the rule instead.
            $expectation = count($allowed) > 8
                ? 'text and inline elements'
                : implode(', ', array_map(static fn (string $tag): string => '<' . $tag . '>', $allowed));

            throw new DocumentException(sprintf('<%s> can only contain %s.', $parentTag, $expectation));
        }
    }

    /**
     * @param int $extra extra nodes about to be inserted
     */
    private function assertCapacity(PageDocument $document, int $extra): void
    {
        if ($document->root->countNodes() + $extra > PageDocument::MAX_NODES) {
            throw new DocumentException(sprintf('Document exceeds the maximum of %d nodes.', PageDocument::MAX_NODES));
        }
    }

    private function assertDepth(DocumentNode $root): void
    {
        $measure = function (DocumentNode $node, int $depth) use (&$measure): void {
            if ($depth > PageDocument::MAX_DEPTH) {
                throw new DocumentException(sprintf('Document exceeds the maximum depth of %d.', PageDocument::MAX_DEPTH));
            }
            foreach ($node->children as $child) {
                $measure($child, $depth + 1);
            }
        };
        $measure($root, 1);
    }

    private function insertChild(DocumentNode $subtree, string $parentId, int $index, DocumentNode $child): DocumentNode
    {
        return $this->mapNode($subtree, $parentId, function (DocumentNode $parent) use ($index, $child): DocumentNode {
            $children = $parent->children;
            $clamped = max(0, min($index, count($children)));
            array_splice($children, $clamped, 0, [$child]);

            return $parent->withChildren($children);
        });
    }

    private function removeChild(DocumentNode $subtree, string $nodeId): DocumentNode
    {
        $children = [];
        foreach ($subtree->children as $child) {
            if ($child->id === $nodeId) {
                continue;
            }
            $children[] = $this->removeChild($child, $nodeId);
        }
        $rebuilt = $subtree->withChildren($children);

        return $rebuilt;
    }

    private function mapNode(DocumentNode $subtree, string $nodeId, callable $fn): DocumentNode
    {
        if ($subtree->id === $nodeId) {
            /** @var DocumentNode */
            return $fn($subtree);
        }
        $changed = false;
        $children = [];
        foreach ($subtree->children as $child) {
            $mapped = $this->mapNode($child, $nodeId, $fn);
            $changed = $changed || $mapped !== $child;
            $children[] = $mapped;
        }

        return $changed ? $subtree->withChildren($children) : $subtree;
    }

    private function regenerateIds(DocumentNode $node): DocumentNode
    {
        $children = array_map(fn (DocumentNode $child): DocumentNode => $this->regenerateIds($child), $node->children);

        return $node->withChildren(array_values($children))->reidentify($this->ids->generate('node'));
    }

    /**
     * @param array<string, mixed> $map
     * @return array<string, mixed>
     */
    private function sanitizeMap(array $map, string $context): array
    {
        $result = [];
        foreach ($map as $key => $value) {
            if (!is_string($key)) {
                continue;
            }
            if ($value === null) {
                continue;
            }
            if (str_contains($key, '<') || str_starts_with($key, '__')) {
                throw new DocumentException(sprintf('Invalid %s key "%s".', $context, $key));
            }
            $result[$key] = $this->deepScalarGuard($value, $context);
        }

        return $result;
    }

    /**
     * Style maps are restricted to flat string/number values with known key shape.
     *
     * @param array<string, mixed> $map
     * @return array<string, string|int|float>
     */
    private function sanitizeStyleMap(array $map): array
    {
        $result = [];
        foreach ($map as $key => $value) {
            if (!is_string($key) || preg_match(self::STYLE_KEY_PATTERN, $key) !== 1) {
                throw new DocumentException(sprintf('Invalid style key "%s".', is_string($key) ? $key : get_debug_type($key)));
            }
            if (is_int($value) || is_float($value)) {
                $result[$key] = $value;
                continue;
            }
            if (!is_string($value)) {
                throw new DocumentException(sprintf('Style value for "%s" must be a string or number.', $key));
            }
            if (mb_strlen($value) > 200) {
                throw new DocumentException(sprintf('Style value for "%s" is too long.', $key));
            }
            $result[$key] = $value;
        }

        return $result;
    }

    private function deepScalarGuard(mixed $value, string $context, int $depth = 0): mixed
    {
        if ($depth > 8) {
            throw new DocumentException(sprintf('%s nesting too deep.', ucfirst($context)));
        }
        if (is_array($value)) {
            $out = [];
            foreach ($value as $k => $v) {
                if (is_string($k) && str_starts_with($k, '__')) {
                    throw new DocumentException(sprintf('Invalid key in %s.', $context));
                }
                $out[$k] = $this->deepScalarGuard($v, $context, $depth + 1);
            }

            return $out;
        }
        if (is_scalar($value) || $value === null) {
            return $value;
        }

        throw new DocumentException(sprintf('Unsupported value type in %s.', $context));
    }
}

