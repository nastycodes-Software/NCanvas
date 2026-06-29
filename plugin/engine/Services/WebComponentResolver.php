<?php

declare(strict_types=1);

// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Messages are sent as JSON and escaped where they are shown.

namespace NCanvas\Engine\Services;

use NCanvas\Engine\Document\DocumentException;
use NCanvas\Engine\Document\DocumentLocalizer;
use NCanvas\Engine\Document\ComponentPropSchema;
use NCanvas\Engine\Document\DocumentNode;
use NCanvas\Engine\Document\DocumentOperations;
use NCanvas\Engine\Document\PageDocument;
use NCanvas\Engine\Domain\WebComponent;
use NCanvas\Engine\Repositories\WebComponentRepositoryContract;
use NCanvas\Engine\Support\IdGenerator;
use NCanvas\Engine\Tailwind\ClassList;
use NCanvas\Engine\Tailwind\TailwindParser;
use NCanvas\Engine\Tailwind\TailwindTheme;

/**
 * Expands reusable component instance wrappers into their latest effective trees.
 *
 * The resolving methods take the Tailwind theme the document renders with.
 * Variant and instance classes are merged over the master's (see
 * mergeClasses()), and whether two classes compete for the same property is
 * decided by the theme: `bg-slab` is a background colour only because the
 * website's theme defines `--color-slab`. Without a theme the NCanvas base
 * theme decides, which knows none of a website's own tokens.
 */
final class WebComponentResolver
{
    public function __construct(
        private readonly WebComponentRepositoryContract $components,
        private readonly IdGenerator $ids,
        private readonly DocumentOperations $operations,
    ) {
    }

    public function resolve(PageDocument $document, string $workspaceId, ?TailwindTheme $theme = null): PageDocument
    {
        $resolved = $document->withRoot($this->resolveNode($document->root, $workspaceId, [], false, new TailwindParser($theme)));
        $this->operations->validate($resolved);

        return $resolved;
    }

    public function resolvePublished(PageDocument $document, string $workspaceId, ?TailwindTheme $theme = null): PageDocument
    {
        $resolved = $document->withRoot($this->resolveNode($document->root, $workspaceId, [], true, new TailwindParser($theme)));
        $this->operations->validate($resolved);

        return $resolved;
    }

    public function freeze(PageDocument $document, string $workspaceId): PageDocument
    {
        return $document->withRoot($this->freezeNode($document->root, $workspaceId, []));
    }

    public function validateDefinition(PageDocument $document, string $workspaceId, string $componentId): void
    {
        $resolved = $document->withRoot($this->resolveNode($document->root, $workspaceId, [$componentId], false, new TailwindParser()));
        $this->operations->validate($resolved);
    }

    public function createInstance(string $workspaceId, string $componentId, ?string $variantId = null): DocumentNode
    {
        $component = $this->requireComponent($workspaceId, $componentId);
        $variantId ??= 'default';
        if ($this->findVariant($component, $variantId) === null) {
            throw new DocumentException("Variant [{$variantId}] not found on component [{$componentId}].");
        }

        return DocumentNode::create(
            $this->ids->generate('node'),
            'component_instance',
            $component->name,
            [
                'component_id' => $component->id,
                'variant_id' => $variantId,
                'public_props' => [],
                'slots' => [],
                'local_overrides' => [],
            ],
            [],
            ['component_revision_at_creation' => $component->revision],
        );
    }

    public function detachInstance(PageDocument $document, string $nodeId, string $workspaceId, ?TailwindTheme $theme = null): PageDocument
    {
        $instance = $document->requireNode($nodeId);
        if ($instance->type !== 'component_instance') {
            throw new DocumentException("Node [{$nodeId}] is not a component instance.");
        }

        $effective = $this->resolveInstance($instance, $workspaceId, [], false, new TailwindParser($theme));
        $detached = $this->freshIds($effective);
        $updated = $document->withRoot($this->replaceNode($document->root, $nodeId, $detached));
        $this->operations->validate($updated);

        return $updated;
    }

    /** @param list<string> $componentStack */
    private function resolveNode(DocumentNode $node, string $workspaceId, array $componentStack, bool $published, TailwindParser $classParser): DocumentNode
    {
        if ($node->type === 'component_instance') {
            return $this->resolveInstance($node, $workspaceId, $componentStack, $published, $classParser);
        }

        $children = array_map(fn (DocumentNode $child): DocumentNode => $this->resolveNode($child, $workspaceId, $componentStack, $published, $classParser), $node->children);

        return $node->withChildren($children);
    }

    /** @param list<string> $componentStack */
    private function resolveInstance(DocumentNode $instance, string $workspaceId, array $componentStack, bool $published, TailwindParser $classParser): DocumentNode
    {
        $componentId = $instance->props['component_id'] ?? null;
        if (!is_string($componentId) || $componentId === '') {
            throw new DocumentException("Component instance [{$instance->id}] has no component_id.");
        }
        if (in_array($componentId, $componentStack, true)) {
            throw new DocumentException('Component cycle detected: ' . implode(' -> ', [...$componentStack, $componentId]));
        }

        $component = $published ? $this->snapshotComponent($instance, $workspaceId, $componentId) : $this->requireComponent($workspaceId, $componentId);
        $masterDocument = PageDocument::fromArray($component->document);
        if (count($masterDocument->root->children) !== 1) {
            throw new DocumentException("Component [{$componentId}] does not contain exactly one authored fragment.");
        }

        $fragment = $masterDocument->root->children[0];
        $variantId = is_string($instance->props['variant_id'] ?? null) ? $instance->props['variant_id'] : 'default';
        $variant = $this->findVariant($component, $variantId);
        if ($variant === null) {
            throw new DocumentException("Variant [{$variantId}] not found on component [{$componentId}].");
        }

        $variantOverrides = is_array($variant['node_overrides'] ?? null) ? $variant['node_overrides'] : [];
        $localOverrides = is_array($instance->props['local_overrides'] ?? null) ? $instance->props['local_overrides'] : [];
        $publicValues = is_array($instance->props['public_props'] ?? null) ? $instance->props['public_props'] : [];
        $slotValues = is_array($instance->props['slots'] ?? null) ? $instance->props['slots'] : [];

        $fragment = $this->applyOverrides($fragment, $variantOverrides, $classParser);

        // A prop the instance has not set keeps whatever the Component itself
        // authors, so editing the master still reaches every usage. Only a value
        // the instance actually chose — or a declared default where the target
        // has nothing to inherit — is written over the authored content.
        $effectivePublicValues = [];
        $appliedValues = [];
        foreach ($component->publicProps as $publicProp) {
            if (!is_array($publicProp) || !is_string($publicProp['name'] ?? null)) {
                continue;
            }
            $publicProp = ComponentPropSchema::normalize($publicProp);
            $name = $publicProp['name'];
            if (array_key_exists($name, $publicValues)) {
                $effectivePublicValues[$name] = $publicValues[$name];
                $appliedValues[$name] = $publicValues[$name];
            } else {
                $authored = $this->authoredPropValue($fragment, $publicProp);
                if ($authored !== null) {
                    $effectivePublicValues[$name] = $authored;
                } elseif (array_key_exists('default', $publicProp)) {
                    $effectivePublicValues[$name] = $publicProp['default'];
                    $appliedValues[$name] = $publicProp['default'];
                } else {
                    continue;
                }
            }
            ComponentPropSchema::assertValue($publicProp, $effectivePublicValues[$name], "Public prop [{$name}]");
        }

        $fragment = $this->applyPublicProps($fragment, $component, $appliedValues);
        $fragment = $this->applySlots($fragment, $component, $slotValues);
        $fragment = $this->applyOverrides($fragment, $localOverrides, $classParser);
        // Structure a prop switches off is removed here rather than hidden with
        // a class: a branch that is not part of this instance must not reach the
        // renderer, the canvas or the published HTML at all.
        $fragment = self::applyConditions($fragment, $effectivePublicValues);
        $fragment = $this->resolveNode($fragment, $workspaceId, [...$componentStack, $componentId], $published, $classParser);
        $fragment = $this->scopeIds($fragment, $instance->id);

        // Preserve the instance's stable wrapper identity while exposing a native renderable node type.
        return new DocumentNode(
            $instance->id,
            $fragment->type,
            $instance->name ?? $fragment->name,
            $fragment->children,
            $fragment->props,
            [...$fragment->styles, ...$instance->styles],
            [...$fragment->responsiveStyles, ...$instance->responsiveStyles],
            $instance->visibility,
            $fragment->bindings,
            [...$fragment->metadata, ...$instance->metadata, 'master_node_id' => $masterDocument->root->children[0]->id, 'component_id' => $componentId, 'component_identifier' => $component->identifier, 'component_revision' => $component->revision, 'component_context' => $effectivePublicValues],
            // The instance's own classes are applied over the component's, so an
            // instance-level utility wins the conflict against the definition.
            self::mergeClasses($fragment->classes, $instance->classes, $classParser),
        );
    }

    /** @param list<string> $componentStack */
    private function freezeNode(DocumentNode $node, string $workspaceId, array $componentStack): DocumentNode
    {
        if ($node->type !== 'component_instance') {
            return $node->withChildren(array_map(fn (DocumentNode $child): DocumentNode => $this->freezeNode($child, $workspaceId, $componentStack), $node->children));
        }
        $componentId = $node->props['component_id'] ?? null;
        if (!is_string($componentId) || $componentId === '') {
            throw new DocumentException("Component instance [{$node->id}] has no component_id.");
        }
        if (in_array($componentId, $componentStack, true)) {
            throw new DocumentException('Component cycle detected: ' . implode(' -> ', [...$componentStack, $componentId]));
        }
        $component = $this->requireComponent($workspaceId, $componentId);
        $frozenDocument = PageDocument::fromArray($component->document)
            ->withRoot($this->freezeNode(PageDocument::fromArray($component->document)->root, $workspaceId, [...$componentStack, $componentId]));
        $snapshot = $component->toArray();
        $snapshot['document'] = $frozenDocument->toArray();

        $props = $node->props;
        $slots = is_array($props['slots'] ?? null) ? $props['slots'] : [];
        foreach ($slots as $slotId => $slotNodes) {
            if (!is_array($slotNodes)) {
                throw new DocumentException("Slot [{$slotId}] content must be a list of document nodes.");
            }
            $frozenNodes = [];
            foreach ($slotNodes as $slotNode) {
                if (!is_array($slotNode)) {
                    throw new DocumentException("Slot [{$slotId}] contains a malformed node.");
                }
                $frozenNodes[] = $this->freezeNode(
                    DocumentNode::fromArray($slotNode),
                    $workspaceId,
                    [...$componentStack, $componentId],
                )->toArray();
            }
            $slots[$slotId] = $frozenNodes;
        }
        $props['slots'] = $slots;

        return $node
            ->withProps($props)
            ->withChildren(array_map(fn (DocumentNode $child): DocumentNode => $this->freezeNode($child, $workspaceId, $componentStack), $node->children))
            ->withMetadata([...$node->metadata, 'published_component_snapshot' => $snapshot]);
    }

    private function snapshotComponent(DocumentNode $instance, string $workspaceId, string $componentId): WebComponent
    {
        $snapshot = $instance->metadata['published_component_snapshot'] ?? null;
        // Revisions created before component snapshots were introduced remain renderable.
        if ($snapshot === null) {
            return $this->requireComponent($workspaceId, $componentId);
        }
        // A snapshot is trusted when it belongs to this workspace or to the
        // built-in library, which every workspace reads from; anything else is
        // a foreign tenant's Component and must not render here.
        $snapshotWorkspace = is_array($snapshot) && is_string($snapshot['workspace_id'] ?? null) ? $snapshot['workspace_id'] : null;
        $ownedHere = $snapshotWorkspace === $workspaceId || $snapshotWorkspace === WebComponent::BUILT_IN_WORKSPACE;
        if (!is_array($snapshot) || ($snapshot['id'] ?? null) !== $componentId || !$ownedHere) {
            throw new DocumentException("Published component snapshot [{$componentId}] not found.");
        }

        return new WebComponent(
            id: $componentId,
            workspaceId: $snapshotWorkspace,
            name: (string) ($snapshot['name'] ?? ''),
            identifier: (string) ($snapshot['identifier'] ?? ''),
            category: is_string($snapshot['category'] ?? null) ? $snapshot['category'] : null,
            description: is_string($snapshot['description'] ?? null) ? $snapshot['description'] : null,
            icon: is_string($snapshot['icon'] ?? null) ? $snapshot['icon'] : null,
            document: is_array($snapshot['document'] ?? null) ? $snapshot['document'] : [],
            publicProps: is_array($snapshot['public_props'] ?? null) ? $snapshot['public_props'] : [],
            slots: is_array($snapshot['slots'] ?? null) ? $snapshot['slots'] : [],
            variants: is_array($snapshot['variants'] ?? null) ? $snapshot['variants'] : [],
            revision: (int) ($snapshot['revision'] ?? 1),
            metadata: is_array($snapshot['metadata'] ?? null) ? $snapshot['metadata'] : [],
            createdAt: (string) ($snapshot['created_at'] ?? ''),
            updatedAt: is_string($snapshot['updated_at'] ?? null) ? $snapshot['updated_at'] : null,
        );
    }

    /**
     * Binding a Component uses to make one part of its structure conditional on
     * a public prop: `{"prop": "brand_mode", "equals": "logo"}`.
     *
     * It is a Component-level concept, not a page binding, which is why it is
     * resolved here — where the effective public prop values are known — rather
     * than in DocumentBindingResolver. Both binding resolvers therefore leave
     * the key alone.
     */
    public const CONDITION_BINDING = '$when';

    /**
     * Drop the branches this instance's prop values switch off.
     *
     * @param array<string, mixed> $values effective public prop values
     */
    private static function applyConditions(DocumentNode $node, array $values): DocumentNode
    {
        $children = [];
        foreach ($node->children as $child) {
            if (self::conditionHolds($child, $values)) {
                $children[] = self::applyConditions($child, $values);
            }
        }

        return $node->withChildren($children);
    }

    /** @param array<string, mixed> $values */
    private static function conditionHolds(DocumentNode $node, array $values): bool
    {
        $condition = $node->bindings[self::CONDITION_BINDING] ?? null;
        if (!is_array($condition) || !is_string($condition['prop'] ?? null)) {
            return true;
        }
        $actual = $values[$condition['prop']] ?? null;
        if (array_key_exists('equals', $condition)) {
            return $actual === $condition['equals'];
        }
        if (array_key_exists('not_equals', $condition)) {
            return $actual !== $condition['not_equals'];
        }

        return true;
    }

    /** @param array<string, mixed> $overrides */
    private function applyOverrides(DocumentNode $node, array $overrides, TailwindParser $classParser): DocumentNode
    {
        $children = array_map(fn (DocumentNode $child): DocumentNode => $this->applyOverrides($child, $overrides, $classParser), $node->children);
        $node = $node->withChildren($children);
        $override = $overrides[$node->id] ?? null;
        if (!is_array($override)) {
            return $node;
        }
        $node = self::unbind($node, self::propPathsOf(is_array($override['props'] ?? null) ? $override['props'] : []));

        return new DocumentNode(
            $node->id,
            $node->type,
            array_key_exists('name', $override) && is_string($override['name']) ? $override['name'] : $node->name,
            $node->children,
            [...$node->props, ...(is_array($override['props'] ?? null) ? $override['props'] : [])],
            [...$node->styles, ...(is_array($override['styles'] ?? null) ? $override['styles'] : [])],
            $this->mergeResponsiveStyles(
                $node->responsiveStyles,
                is_array($override['responsiveStyles'] ?? null) ? $override['responsiveStyles'] : [],
            ),
            [...$node->visibility, ...(is_array($override['visibility'] ?? null) ? $override['visibility'] : [])],
            [...$node->bindings, ...(is_array($override['bindings'] ?? null) ? $override['bindings'] : [])],
            [...$node->metadata, ...(is_array($override['metadata'] ?? null) ? $override['metadata'] : [])],
            self::mergeClasses($node->classes, is_string($override['classes'] ?? null) ? $override['classes'] : '', $classParser),
        );
    }

    /**
     * A value the instance sets wins over a binding the Component authored
     * for the same prop.
     *
     * A master may bind a heading's text to `data.business.name`. A page that
     * writes its own text there — through a public prop or a local override —
     * has made a later, more specific decision; a binding that quietly wrote
     * the data value back over it at render time would make the edit look
     * ignored. So the binding is dropped for exactly the props the instance
     * sets, and stays live for everything it leaves alone. An override that
     * sets a binding of its own is layered on afterwards as before.
     *
     * @param list<string> $paths prop paths as bindings name them: `text`, `attributes.href`
     */
    private static function unbind(DocumentNode $node, array $paths): DocumentNode
    {
        $bindings = $node->bindings;
        foreach ($paths as $path) {
            unset($bindings[$path]);
            // The master's translation of the same prop would otherwise be laid
            // over the instance's value when the resolved tree is localized.
            if (is_array($bindings[DocumentLocalizer::BINDING] ?? null)) {
                foreach ($bindings[DocumentLocalizer::BINDING] as $locale => $values) {
                    if (is_array($values)) {
                        unset($bindings[DocumentLocalizer::BINDING][$locale][$path]);
                    }
                }
            }
        }

        return $bindings === $node->bindings ? $node : $node->withBindings($bindings);
    }

    /**
     * The prop paths a props patch sets, in binding notation — a replaced
     * `attributes` map names each attribute it carries.
     *
     * @param array<string, mixed> $props
     * @return list<string>
     */
    private static function propPathsOf(array $props): array
    {
        $paths = [];
        foreach ($props as $key => $value) {
            if ($key === 'attributes' && is_array($value)) {
                foreach (array_keys($value) as $attribute) {
                    $paths[] = 'attributes.' . $attribute;
                }
                continue;
            }
            $paths[] = (string) $key;
        }

        return $paths;
    }

    /**
     * Layer one class string over another.
     *
     * Merging through ClassList rather than concatenating means an override
     * that sets `p-8` replaces the base `p-4` instead of leaving both to fight,
     * while utilities the override does not touch survive untouched.
     *
     * The parser carries the theme the document renders with. A class the
     * theme does not know evicts nothing, so a base theme parser would leave a
     * website's own tokens — `bg-slab` under `bg-background`, `rounded-card`
     * under `rounded-none` — on the node side by side, and stylesheet order,
     * not the override, would decide which one shows.
     */
    private static function mergeClasses(string $base, string $override, TailwindParser $classParser): string
    {
        $override = trim($override);
        if ($override === '') {
            return $base;
        }
        if (trim($base) === '') {
            return $override;
        }

        $list = ClassList::parse($base, $classParser);
        foreach (preg_split('/\s+/', $override) ?: [] as $className) {
            if ($className !== '') {
                $list = $list->set($className);
            }
        }

        return $list->toString();
    }

    /** @param array<string, array<string, mixed>> $base @param array<string, mixed> $override */
    private function mergeResponsiveStyles(array $base, array $override): array
    {
        foreach ($override as $device => $styles) {
            if (is_string($device) && is_array($styles)) {
                $base[$device] = [...($base[$device] ?? []), ...$styles];
            }
        }

        return $base;
    }

    /** @param array<string, mixed> $values */
    private function applyPublicProps(DocumentNode $fragment, WebComponent $component, array $values): DocumentNode
    {
        foreach ($component->publicProps as $definition) {
            $name = $definition['name'] ?? null;
            if (!is_string($name) || !array_key_exists($name, $values)) {
                continue;
            }
            $targets = is_array($definition['targets'] ?? null) && array_is_list($definition['targets'])
                ? $definition['targets']
                : [['node_id' => $definition['target_node_id'] ?? null, 'prop' => $definition['target_prop'] ?? null]];
            foreach ($targets as $target) {
                if (is_array($target) && is_string($target['node_id'] ?? null) && is_string($target['prop'] ?? null)) {
                    $fragment = $this->mapNode($fragment, $target['node_id'], fn (DocumentNode $node): DocumentNode => self::unbind($node, [$target['prop']])
                        ->withProps($this->setPropPath($node->props, $target['prop'], $values[$name])));
                }
            }
        }

        return $fragment;
    }

    /**
     * The value this prop currently reads from the Component itself.
     *
     * @param array<string, mixed> $definition
     */
    private function authoredPropValue(DocumentNode $fragment, array $definition): mixed
    {
        $targets = is_array($definition['targets'] ?? null) && array_is_list($definition['targets'])
            ? $definition['targets']
            : [];
        foreach ($targets as $target) {
            if (!is_array($target) || !is_string($target['node_id'] ?? null) || !is_string($target['prop'] ?? null)) {
                continue;
            }
            $node = $fragment->find($target['node_id']);
            if ($node === null) {
                continue;
            }
            $value = $this->readPropPath($node->props, $target['prop']);
            // An empty target has nothing to inherit, so a declared fallback wins.
            if ($value !== null && $value !== '') {
                return $value;
            }
        }

        return null;
    }

    /** @param array<string, mixed> $props */
    private function readPropPath(array $props, string $path): mixed
    {
        $segments = explode('.', $path);
        if (count($segments) === 1) {
            return $props[$path] ?? null;
        }

        return count($segments) === 2 && $segments[0] === 'attributes' && is_array($props['attributes'] ?? null)
            ? ($props['attributes'][$segments[1]] ?? null)
            : null;
    }

    /** @param array<string, mixed> $props @return array<string, mixed> */
    private function setPropPath(array $props, string $path, mixed $value): array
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

    /** @param array<string, mixed> $values */
    private function applySlots(DocumentNode $fragment, WebComponent $component, array $values): DocumentNode
    {
        foreach ($component->slots as $slot) {
            $slotId = $slot['id'] ?? null;
            $targetId = $slot['target_node_id'] ?? null;
            if (!is_string($slotId) || !is_string($targetId) || !array_key_exists($slotId, $values)) {
                continue;
            }
            $rawNodes = $values[$slotId];
            if (!is_array($rawNodes)) {
                throw new DocumentException("Slot [{$slotId}] content must be a list of document nodes.");
            }
            $children = [];
            foreach ($rawNodes as $rawNode) {
                if (!is_array($rawNode)) {
                    throw new DocumentException("Slot [{$slotId}] contains a malformed node.");
                }
                $children[] = DocumentNode::fromArray($rawNode);
            }
            $fragment = $this->mapNode($fragment, $targetId, static fn (DocumentNode $node): DocumentNode => $node->withChildren($children));
        }

        return $fragment;
    }

    /**
     * Token a Component writes into an attribute when it needs a DOM id that is
     * unique to each instance — for example an accordion whose trigger points
     * at its own panel. Two instances of the same Component on one page get
     * different values, so their controls never cross-wire.
     */
    public const INSTANCE_UID = '{{uid}}';

    private function scopeIds(DocumentNode $node, string $instanceId): DocumentNode
    {
        $masterId = $node->id;
        $children = array_map(fn (DocumentNode $child): DocumentNode => $this->scopeIds($child, $instanceId), $node->children);
        $uid = substr(hash('sha256', $instanceId), 0, 10);

        return $node->withChildren($children)
            ->withProps(self::resolveInstanceUid($node->props, $uid))
            ->withMetadata([...$node->metadata, 'master_node_id' => $masterId])
            ->reidentify('node_' . substr(hash('sha256', $instanceId . ':' . $masterId), 0, 24));
    }

    /**
     * Replace `{{uid}}` in this node's HTML attributes with the instance token.
     *
     * @param array<string, mixed> $props
     * @return array<string, mixed>
     */
    private static function resolveInstanceUid(array $props, string $uid): array
    {
        if (!is_array($props['attributes'] ?? null)) {
            return $props;
        }
        $attributes = [];
        foreach ($props['attributes'] as $name => $value) {
            $attributes[$name] = is_string($value) ? str_replace(self::INSTANCE_UID, $uid, $value) : $value;
        }
        $props['attributes'] = $attributes;

        return $props;
    }

    private function freshIds(DocumentNode $node): DocumentNode
    {
        $metadata = $node->metadata;
        unset($metadata['master_node_id'], $metadata['component_id'], $metadata['component_identifier'], $metadata['component_revision']);
        $children = array_map(fn (DocumentNode $child): DocumentNode => $this->freshIds($child), $node->children);

        return $node->withChildren($children)->withMetadata($metadata)->reidentify($this->ids->generate('node'));
    }

    private function replaceNode(DocumentNode $node, string $nodeId, DocumentNode $replacement): DocumentNode
    {
        if ($node->id === $nodeId) {
            return $replacement;
        }

        return $node->withChildren(array_map(fn (DocumentNode $child): DocumentNode => $this->replaceNode($child, $nodeId, $replacement), $node->children));
    }

    private function mapNode(DocumentNode $node, string $nodeId, callable $callback): DocumentNode
    {
        if ($node->id === $nodeId) {
            return $callback($node);
        }

        return $node->withChildren(array_map(fn (DocumentNode $child): DocumentNode => $this->mapNode($child, $nodeId, $callback), $node->children));
    }

    /** @return array<string, mixed>|null */
    private function findVariant(WebComponent $component, string $variantId): ?array
    {
        foreach ($component->variants as $variant) {
            if (($variant['id'] ?? null) === $variantId) {
                return $variant;
            }
        }

        return null;
    }

    private function requireComponent(string $workspaceId, string $componentId): WebComponent
    {
        $component = $this->components->findById($componentId);
        if ($component === null || !$component->isReadableFrom($workspaceId)) {
            throw new DocumentException("Component [{$componentId}] not found.");
        }

        return $component;
    }
}
