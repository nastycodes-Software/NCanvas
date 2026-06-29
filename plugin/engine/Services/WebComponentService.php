<?php

declare(strict_types=1);

// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Messages are sent as JSON and escaped where they are shown.

namespace NCanvas\Engine\Services;

use NCanvas\Framework\Http\UserFacingException;
use NCanvas\Framework\Core\Events\BuildsEventPayloads;
use NCanvas\Framework\Core\Events\EventBusContract;
use NCanvas\Framework\Core\Events\EventContext;
use NCanvas\Engine\Document\ComponentRegistry;
use NCanvas\Engine\Document\ArtifactDocumentPolicy;
use NCanvas\Engine\Document\ComponentPropSchema;
use NCanvas\Engine\Document\DocumentException;
use NCanvas\Engine\Document\DocumentNode;
use NCanvas\Engine\Document\DocumentOperations;
use NCanvas\Engine\Document\PageDocument;
use NCanvas\Engine\Domain\WebComponent;
use NCanvas\Engine\Forms\FormWorkspaceGuard;
use NCanvas\Engine\Repositories\WebComponentRepositoryContract;
use NCanvas\Engine\Repositories\WebFormRepositoryContract;
use NCanvas\Engine\Repositories\WebThemeRepositoryContract;
use NCanvas\Engine\Support\IdGenerator;

final class WebComponentService
{
    use BuildsEventPayloads;

    public function __construct(
        private readonly WebComponentRepositoryContract $components,
        private readonly IdGenerator $ids,
        private readonly ?EventBusContract $eventBus = null,
        private readonly ?DocumentOperations $operations = null,
        private readonly ?WebDocumentRenderer $renderer = null,
        private readonly ?WebComponentResolver $resolver = null,
        private readonly ?WebComponentUsageService $usages = null,
        private readonly ?WebThemeRepositoryContract $themes = null,
        private readonly ?WebThemeFontResolver $fontResolver = null,
        private readonly ?WebArtifactPreviewRenderer $preview = null,
        /** Where the forms a Component names are looked up, so it only ever names its own workspace's. */
        private readonly ?WebFormRepositoryContract $forms = null,
    ) {
    }

    /**
     * Components with the usage count the overview needs to make reuse and
     * safe deletion visible without a request per row.
     *
     * @return list<array<string, mixed>>
     */
    public function listComponents(string $workspaceId): array
    {
        $components = $this->components->findByWorkspace($workspaceId);
        $counts = $this->usages?->usageCounts($workspaceId, array_map(static fn (WebComponent $c): string => $c->id, $components)) ?? [];

        return array_map(
            static fn (WebComponent $component): array => $component->toArray() + ['usage_count' => $counts[$component->id] ?? 0],
            $components,
        );
    }

    /**
     * @return list<array{type: string, id: string, name: string, status: ?string, website_id: ?string, editable: bool}>
     */
    public function componentUsages(string $workspaceId, string $componentId): array
    {
        $this->getComponent($workspaceId, $componentId);

        return $this->usages?->usages($workspaceId, $componentId) ?? [];
    }

    /**
     * A duplicate is an ordinary editable Component: same structure, fresh node
     * identities, its own identifier. Nested Component references are kept — a
     * copy of a Card still uses the same Button — while every authored node gets
     * a new id so props, slots and variant overrides stay consistent.
     */
    public function duplicateComponent(string $workspaceId, string $componentId, ?string $name = null, ?EventContext $context = null): WebComponent
    {
        $source = $this->getComponent($workspaceId, $componentId);
        // The copy is written into this workspace: a form it names must be this workspace's.
        FormWorkspaceGuard::assertOwn($this->forms, [$source->document, $source->publicProps, $source->slots, $source->variants], $workspaceId);
        $document = PageDocument::fromArray($source->document);
        $remap = [];
        $root = $this->reidentifyTree($document->root, $remap);
        $now = $this->now();

        $created = $this->components->create(new WebComponent(
            id: $this->ids->generate('comp'),
            workspaceId: $workspaceId,
            name: $this->uniqueName($workspaceId, $name !== null && trim($name) !== '' ? trim($name) : $source->name . ' copy'),
            identifier: $this->uniqueIdentifier($workspaceId, $source->identifier),
            category: $source->category,
            description: $source->description,
            icon: $source->icon,
            document: $document->withRoot($root)->toArray(),
            publicProps: $this->remapPublicProps($source->publicProps, $remap),
            slots: $this->remapSlots($source->slots, $remap),
            variants: $this->remapVariants($source->variants, $remap),
            revision: 1,
            // Duplicating a built-in produces an ordinary project Component, so
            // the built-in markers are dropped and replaced by provenance. Its
            // copy is editable, deletable and owned by this workspace.
            metadata: self::projectMetadata($source),
            createdAt: $now,
            updatedAt: $now,
        ));
        $this->emit('web.component.created', ['component' => $created->toArray(), 'duplicated_from' => $componentId], $context, $created->id, 'component');

        return $created;
    }

    /**
     * Metadata for a Component copied out of the built-in library.
     *
     * @return array<string, mixed>
     */
    private static function projectMetadata(WebComponent $source): array
    {
        $metadata = $source->metadata;
        unset($metadata['built_in'], $metadata['built_in_source']);
        if ($source->isBuiltIn()) {
            $metadata['duplicated_from_built_in'] = $source->identifier;
            if ($source->builtInSource() !== null) {
                $metadata['duplicated_from_source'] = $source->builtInSource();
            }
        }

        return $metadata;
    }

    /** @param array<string, string> $remap out-param: old node id => new node id */
    private function reidentifyTree(DocumentNode $node, array &$remap): DocumentNode
    {
        $newId = $this->ids->generate('node');
        $remap[$node->id] = $newId;
        $children = [];
        foreach ($node->children as $child) {
            $children[] = $this->reidentifyTree($child, $remap);
        }

        return $node->withChildren($children)->reidentify($newId);
    }

    /**
     * @param list<array<string, mixed>> $props
     * @param array<string, string> $remap
     * @return list<array<string, mixed>>
     */
    private function remapPublicProps(array $props, array $remap): array
    {
        return array_values(array_map(static function (mixed $prop) use ($remap): mixed {
            if (!is_array($prop) || !is_array($prop['targets'] ?? null)) {
                return $prop;
            }
            $prop['targets'] = array_values(array_map(static function (mixed $target) use ($remap): mixed {
                if (is_array($target) && is_string($target['node_id'] ?? null) && isset($remap[$target['node_id']])) {
                    $target['node_id'] = $remap[$target['node_id']];
                }

                return $target;
            }, $prop['targets']));

            return $prop;
        }, $props));
    }

    /**
     * @param list<array<string, mixed>> $slots
     * @param array<string, string> $remap
     * @return list<array<string, mixed>>
     */
    private function remapSlots(array $slots, array $remap): array
    {
        return array_values(array_map(static function (mixed $slot) use ($remap): mixed {
            if (is_array($slot) && is_string($slot['target_node_id'] ?? null) && isset($remap[$slot['target_node_id']])) {
                $slot['target_node_id'] = $remap[$slot['target_node_id']];
            }

            return $slot;
        }, $slots));
    }

    /**
     * @param list<array<string, mixed>> $variants
     * @param array<string, string> $remap
     * @return list<array<string, mixed>>
     */
    private function remapVariants(array $variants, array $remap): array
    {
        return array_values(array_map(static function (mixed $variant) use ($remap): mixed {
            if (!is_array($variant) || !is_array($variant['node_overrides'] ?? null)) {
                return $variant;
            }
            $overrides = [];
            foreach ($variant['node_overrides'] as $nodeId => $override) {
                $overrides[is_string($nodeId) && isset($remap[$nodeId]) ? $remap[$nodeId] : $nodeId] = $override;
            }
            $variant['node_overrides'] = $overrides;

            return $variant;
        }, $variants));
    }

    private function uniqueIdentifier(string $workspaceId, string $identifier): string
    {
        return $this->availableIdentifier($workspaceId, ($identifier !== '' ? $identifier : 'component') . '-copy');
    }

    private function availableIdentifier(string $workspaceId, string $base): string
    {
        $base = $base !== '' ? $base : 'component';
        $candidate = $base;
        for ($suffix = 2; $this->components->findByIdentifier($workspaceId, $candidate) !== null; $suffix++) {
            $candidate = $base . '-' . $suffix;
        }

        return $candidate;
    }

    private static function slug(string $value): string
    {
        $slug = trim(strtolower(preg_replace('/[^a-zA-Z0-9]+/', '-', remove_accents($value, 'de_DE')) ?? ''), '-');

        return $slug !== '' ? $slug : 'component';
    }

    private function uniqueName(string $workspaceId, string $name): string
    {
        $taken = [];
        foreach ($this->components->findByWorkspace($workspaceId) as $component) {
            $taken[$component->name] = true;
        }
        if (!isset($taken[$name])) {
            return $name;
        }
        for ($suffix = 2; isset($taken[$name . ' ' . $suffix]); $suffix++) {
        }

        return $name . ' ' . $suffix;
    }

    public function getComponent(string $workspaceId, string $componentId): WebComponent
    {
        $component = $this->components->findById($componentId);
        // Built-in Components belong to the platform, not a tenant, so they read
        // from every workspace; project Components stay workspace-scoped.
        if ($component === null || !$component->isReadableFrom($workspaceId)) {
            throw UserFacingException::notFound('web.errors.component_not_found', ['id' => $componentId], 'WEB_COMPONENT_NOT_FOUND');
        }

        return $component;
    }

    /** @param array<string, mixed> $payload */
    public function createComponent(string $workspaceId, array $payload, ?EventContext $context = null): WebComponent
    {
        $name = $this->requiredString($payload['name'] ?? '', 'web.errors.component_name_required');
        // Creating a Component should take a name and nothing else: the stable
        // internal identifier is derived unless the author deliberately set one.
        $requested = $this->nullableString($payload['identifier'] ?? null);
        if ($requested !== null) {
            $identifier = $requested;
            if ($this->components->findByIdentifier($workspaceId, $identifier) !== null) {
                throw UserFacingException::conflict('web.errors.component_identifier_taken', ['identifier' => $identifier], 'WEB_IDENTIFIER_TAKEN');
            }
        } else {
            $identifier = $this->availableIdentifier($workspaceId, self::slug($name));
        }

        $root = DocumentNode::create($this->ids->generate('node'), 'page', null, [], [], ['role' => 'root']);
        $element = DocumentNode::create($this->ids->generate('node'), 'element', 'Component', ['tag' => 'div', 'text' => '', 'attributes' => []]);
        $document = PageDocument::fromRoot($root->withChildren([$element]));
        $now = $this->now();

        $created = $this->components->create(new WebComponent(
            id: $this->ids->generate('comp'),
            workspaceId: $workspaceId,
            name: $name,
            identifier: $identifier,
            category: $this->nullableString($payload['category'] ?? null),
            description: $this->nullableString($payload['description'] ?? null),
            icon: $this->nullableString($payload['icon'] ?? null),
            document: $document->toArray(),
            publicProps: [],
            slots: [],
            variants: [['id' => 'default', 'name' => 'Default', 'node_overrides' => []]],
            revision: 1,
            metadata: is_array($payload['metadata'] ?? null) ? $payload['metadata'] : [],
            createdAt: $now,
            updatedAt: $now,
        ));
        $this->emit('web.component.created', ['component' => $created->toArray()], $context, $created->id, 'component');

        return $created;
    }

    /** @param array<string, mixed> $payload */
    public function updateComponent(string $workspaceId, string $componentId, array $payload, ?EventContext $context = null): WebComponent
    {
        $component = $this->getComponent($workspaceId, $componentId);
        $updates = [];
        foreach (['name', 'description', 'icon', 'category'] as $field) {
            if (array_key_exists($field, $payload)) {
                $updates[$field] = $field === 'name'
                    ? $this->requiredString($payload[$field], 'web.errors.component_name_required')
                    : $this->nullableString($payload[$field]);
            }
        }
        if (array_key_exists('identifier', $payload)) {
            $identifier = $this->requiredString($payload['identifier'], 'web.errors.component_identifier_required');
            $existing = $this->components->findByIdentifier($workspaceId, $identifier);
            if ($existing !== null && $existing->id !== $componentId) {
                throw UserFacingException::conflict('web.errors.component_identifier_taken', ['identifier' => $identifier], 'WEB_IDENTIFIER_TAKEN');
            }
            $updates['identifier'] = $identifier;
        }
        if (array_key_exists('metadata', $payload)) {
            if (!is_array($payload['metadata'])) {
                throw new \InvalidArgumentException('Component metadata must be an object.');
            }
            $updates['metadata_json'] = $payload['metadata'];
        }

        $updated = $this->components->update($component->id, $updates);
        $this->emit('web.component.updated', ['component' => $updated->toArray()], $context, $componentId, 'component', array_keys($updates));

        return $updated;
    }

    /**
     * @param array<string, mixed> $document
     * @param list<array<string, mixed>> $publicProps
     * @param list<array<string, mixed>> $slots
     * @param list<array<string, mixed>> $variants
     */
    public function saveDefinition(
        string $workspaceId,
        string $componentId,
        array $document,
        array $publicProps,
        array $slots,
        array $variants,
        int $expectedRevision,
        ?EventContext $context = null,
    ): WebComponent {
        $component = $this->getComponent($workspaceId, $componentId);
        $pageDocument = PageDocument::fromArray($document);
        if ($pageDocument->root->type !== 'page') {
            throw new DocumentException('Component document root must be of type "page".');
        }
        $this->operations()->validate($pageDocument);
        ArtifactDocumentPolicy::assertComponentDefinition($pageDocument);
        // A Component is placed on any website in the workspace, so — like a
        // Page Template — it may only carry files that belong to all of them.
        // Nested Components are resolved with this component already on the
        // stack, so a self-reference or a transitive cycle is refused here — in
        // the domain — and not only by the editor that happens to draw it.
        $this->resolver?->validateDefinition($pageDocument, $workspaceId, $componentId);

        $publicProps = array_map(
            fn (mixed $prop): mixed => is_array($prop) ? $this->normalizePublicProp($prop) : $prop,
            $publicProps,
        );
        $nodeIds = $pageDocument->root->flattenIds();
        $this->validatePublicProps($publicProps, $pageDocument, $nodeIds);
        $this->validateSlots($slots, $nodeIds);
        $this->validateVariants($variants, $nodeIds);
        // A Component is placed wherever its workspace places it (and travels
        // with what it is placed in): it may name that workspace's forms only —
        // in its document, and in what a variant overrides.
        FormWorkspaceGuard::assertOwn($this->forms, [$pageDocument->toArray(), $publicProps, $slots, $variants], $workspaceId);
        if (!$this->components->saveDefinition($workspaceId, $componentId, $pageDocument->toArray(), $publicProps, $slots, $variants, $expectedRevision)) {
            throw new DocumentException(\NCanvas\t('web.errors.component_modified_concurrently', ['expected' => $expectedRevision]));
        }

        $updated = $this->getComponent($workspaceId, $componentId);
        $this->emit('web.component.definition.updated', ['component' => $updated->toArray()], $context, $component->id, 'component', ['document', 'public_props', 'slots', 'variants']);

        return $updated;
    }

    /** @return array{html: string, css: string} */
    public function preview(string $workspaceId, string $componentId): array
    {
        $renderer = $this->renderer;
        if ($renderer === null) {
            throw new \RuntimeException('Component preview renderer is not configured.');
        }

        $theme = $this->themes?->findDefaults($workspaceId)[0] ?? null;
        $definition = $theme?->definition ?? \NCanvas\Engine\Domain\WebThemeDefinition::empty();
        $definition = $this->fontResolver?->resolve($workspaceId, $definition) ?? $definition;

        // Nested instances merge their variant classes under the Theme the
        // fragment is rendered with.
        $document = PageDocument::fromArray($this->getComponent($workspaceId, $componentId)->document);
        $document = $this->resolver?->resolve($document, $workspaceId, $definition->toTailwindTheme()) ?? $document;

        return $renderer->renderFragment($document, ['editor' => true, 'theme_definition' => $definition->toArray(), 'workspace_id' => $workspaceId]);
    }

    /**
     * The Component on its own, rendered by the production renderer.
     *
     * The same preview every other artifact gets, so "does it survive publishing"
     * is answerable from the Studio rather than only after placing it on a Page.
     */
    public function renderPreviewHtml(string $workspaceId, string $componentId, ?string $themeId = null, ?string $locale = null, bool $still = false): string
    {
        if ($this->preview === null) {
            throw new \RuntimeException('Component preview renderer is not configured.');
        }
        $component = $this->getComponent($workspaceId, $componentId);
        $websiteId = $this->previewWebsiteId($workspaceId, $componentId);
        // Nested instances merge their variant classes under the Theme the
        // preview renders with — one Theme for both.
        $theme = $this->preview->themeDefinition($workspaceId, $themeId, $websiteId);
        $document = PageDocument::fromArray($component->document);
        $document = $this->resolver?->resolve($document, $workspaceId, $theme->toTailwindTheme()) ?? $document;

        return $this->preview->render(
            $document,
            $workspaceId,
            $themeId,
            $component->name,
            WebArtifactPreviewRenderer::placeholderPageContext($component->name),
            \NCanvas\Engine\Runtime\InteractionRuntime::CONTEXT_COMPONENT_PREVIEW,
            $locale,
            $websiteId,
            $still,
            $theme,
        );
    }

    /**
     * The website a Component previews as — the first one that uses it — so
     * its bound values and menus show in the Studio what they show on Pages.
     */
    public function previewWebsiteId(string $workspaceId, string $componentId): ?string
    {
        return WebArtifactPreviewRenderer::websiteFromUsages($this->usages?->usages($workspaceId, $componentId) ?? []);
    }

    public function deleteComponent(string $workspaceId, string $componentId, ?EventContext $context = null): void
    {
        $this->getComponent($workspaceId, $componentId);
        $this->usages?->assertDeletable($workspaceId, $componentId);
        $this->components->delete($componentId);
        $this->emit('web.component.deleted', ['component_id' => $componentId], $context, $componentId, 'component');
    }

    /** @param list<array<string, mixed>> $props @param array<string, string> $nodeIds */
    private function validatePublicProps(array $props, PageDocument $document, array $nodeIds): void
    {
        $names = [];
        foreach ($props as $index => $prop) {
            if (!is_array($prop)) {
                throw new DocumentException("Public prop #{$index} must be an object.");
            }
            $name = $this->definitionName($prop['name'] ?? null, "Public prop #{$index}");
            $this->claimUnique($names, $name, 'public prop name');
            ComponentPropSchema::validate($prop, "Public prop [{$name}]");
            if (!is_array($prop['targets'] ?? null) || !array_is_list($prop['targets'])) {
                throw new DocumentException("Public prop [{$name}] targets must be a list.");
            }
            $targets = $prop['targets'];
            foreach ($targets as $target) {
                if (!is_array($target)) {
                    throw new DocumentException("Public prop [{$name}] has a malformed target.");
                }
                $nodeId = $target['node_id'] ?? null;
                $this->assertTargetNode($nodeId, $nodeIds, "Public prop [{$name}]");
                $targetProp = $this->definitionName($target['prop'] ?? null, "Public prop [{$name}] target prop");
                if (!is_string($nodeId) || !$this->hasPropPath($document->requireNode($nodeId)->props, $targetProp)) {
                    throw new DocumentException("Public prop [{$name}] targets unknown prop [{$targetProp}].");
                }
            }
        }
    }

    /** @param array<string, mixed> $prop @return array<string, mixed> */
    private function normalizePublicProp(array $prop): array
    {
        $prop = ComponentPropSchema::normalize($prop);
        if (array_key_exists('targets', $prop)) {
            return $prop;
        }
        $prop['targets'] = is_string($prop['target_node_id'] ?? null) && is_string($prop['target_prop'] ?? null)
            ? [['node_id' => $prop['target_node_id'], 'prop' => $prop['target_prop']]]
            : [];
        unset($prop['target_node_id'], $prop['target_prop']);
        return $prop;
    }

    /** @param array<string, mixed> $props */
    private function hasPropPath(array $props, string $path): bool
    {
        $segments = explode('.', $path);
        if (count($segments) === 1) {
            return array_key_exists($path, $props);
        }
        return count($segments) === 2
            && $segments[0] === 'attributes'
            && is_array($props['attributes'] ?? null)
            && array_key_exists($segments[1], $props['attributes']);
    }

    /** @param list<array<string, mixed>> $slots @param array<string, string> $nodeIds */
    private function validateSlots(array $slots, array $nodeIds): void
    {
        $ids = $names = [];
        foreach ($slots as $index => $slot) {
            if (!is_array($slot)) {
                throw new DocumentException("Slot #{$index} must be an object.");
            }
            $id = $this->definitionName($slot['id'] ?? null, "Slot #{$index} id");
            $name = $this->definitionName($slot['name'] ?? null, "Slot #{$index} name");
            $this->claimUnique($ids, $id, 'slot id');
            $this->claimUnique($names, $name, 'slot name');
            $this->assertTargetNode($slot['target_node_id'] ?? null, $nodeIds, "Slot [{$id}]");
        }
    }

    /** @param list<array<string, mixed>> $variants @param array<string, string> $nodeIds */
    private function validateVariants(array $variants, array $nodeIds): void
    {
        if ($variants === []) {
            throw new DocumentException('A component requires at least one variant.');
        }
        $ids = $names = [];
        foreach ($variants as $index => $variant) {
            if (!is_array($variant)) {
                throw new DocumentException("Variant #{$index} must be an object.");
            }
            $id = $this->definitionName($variant['id'] ?? null, "Variant #{$index} id");
            $name = $this->definitionName($variant['name'] ?? null, "Variant #{$index} name");
            $this->claimUnique($ids, $id, 'variant id');
            $this->claimUnique($names, $name, 'variant name');
            $overrides = $variant['node_overrides'] ?? [];
            if (!is_array($overrides)) {
                throw new DocumentException("Variant [{$id}] node_overrides must be an object.");
            }
            foreach ($overrides as $nodeId => $override) {
                $this->assertTargetNode($nodeId, $nodeIds, "Variant [{$id}]");
                if (!is_array($override)) {
                    throw new DocumentException("Variant [{$id}] has a malformed override for node [{$nodeId}].");
                }
            }
        }
        if (!isset($ids['default'])) {
            throw new DocumentException('A component requires a default variant.');
        }
    }

    /** @param array<string, string> $nodeIds */
    private function assertTargetNode(mixed $nodeId, array $nodeIds, string $subject): void
    {
        if (!is_string($nodeId) || $nodeId === '' || !isset($nodeIds[$nodeId]) || $nodeIds[$nodeId] === 'page') {
            throw new DocumentException("{$subject} targets an unknown authored node.");
        }
    }

    private function definitionName(mixed $value, string $subject): string
    {
        if (!is_string($value) || trim($value) === '') {
            throw new DocumentException("{$subject} must be a non-empty string.");
        }

        return trim($value);
    }

    /** @param array<string, true> $values */
    private function claimUnique(array &$values, string $value, string $subject): void
    {
        if (isset($values[$value])) {
            throw new DocumentException("Duplicate {$subject} [{$value}].");
        }
        $values[$value] = true;
    }

    private function operations(): DocumentOperations
    {
        return $this->operations ?? new DocumentOperations(new ComponentRegistry(), $this->ids);
    }

    /** @param array<string, mixed> $payload @param string[] $changed */
    private function emit(string $event, array $payload, ?EventContext $context, string $entityId, string $entityType, array $changed = []): void
    {
        $this->eventBus?->emit($event, $this->eventPayload($payload, $context, $entityId, $entityType, $changed), $context);
    }

    private function now(): string
    {
        return (new \DateTimeImmutable('now', new \DateTimeZone('UTC')))->format(\DateTimeInterface::ATOM);
    }

    private function requiredString(mixed $value, string $key): string
    {
        $value = trim((string) $value);
        if ($value === '') {
            throw UserFacingException::invalid($key);
        }

        return $value;
    }

    private function nullableString(mixed $value): ?string
    {
        $value = isset($value) ? trim((string) $value) : '';

        return $value !== '' ? $value : null;
    }
}
