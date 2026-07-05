<?php

declare(strict_types=1);

// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Messages are sent as JSON and escaped where they are shown.

namespace NCanvas\Engine\Services;

use NCanvas\Framework\Auth\AuthorizationException;
use NCanvas\Engine\Document\ComponentRegistry;
use NCanvas\Engine\Document\ContentRole;
use NCanvas\Engine\Document\DocumentLocalizer;
use NCanvas\Engine\Document\DocumentNode;
use NCanvas\Engine\Document\PageDocument;
use NCanvas\Engine\Domain\WebComponent;
use NCanvas\Engine\Repositories\WebComponentRepositoryContract;

/**
 * What a content editor may change in a document.
 *
 * `web.pages.update` opens the Builder as a content editor; `web.pages.design`
 * is what allows structure, styles and Component usage to change. The
 * interface hides those tools without the permission, and this policy is the
 * same rule on the save path: a document saved by someone without the design
 * permission may differ from the stored one only in content — text and
 * content attributes, a Component instance's content props and content
 * overrides, translations, slot content edited the same way. Everything else
 * — nodes added, moved or removed, classes, visibility, variants, slots
 * rearranged — is refused with the permission that would allow it.
 */
final class WebContentEditPolicy
{
    public const DESIGN_PERMISSION = 'web.pages.design';

    /** @var array<string, WebComponent|null> */
    private array $components = [];

    public function __construct(
        private readonly WebComponentRepositoryContract $repository,
        private readonly ComponentRegistry $registry,
    ) {
    }

    public function assertContentOnly(PageDocument $before, PageDocument $after, string $workspaceId): void
    {
        $this->components = [];
        $this->compareNodes($before->root, $after->root, $workspaceId, 'the document');
    }

    private function compareNodes(DocumentNode $before, DocumentNode $after, string $workspaceId, string $where): void
    {
        if ($before->id !== $after->id || $before->type !== $after->type) {
            $this->refuse("the structure of {$where} changed");
        }
        $label = $before->name !== null ? "\"{$before->name}\"" : ($before->type === 'element' ? '<' . (string) ($before->props['tag'] ?? 'div') . '>' : $before->type);
        if ($before->name !== $after->name) {
            $this->refuse("{$label} was renamed");
        }
        if ($before->classes !== $after->classes || $before->styles != $after->styles || $before->responsiveStyles != $after->responsiveStyles) {
            $this->refuse("the styling of {$label} changed");
        }
        if ($before->visibility != $after->visibility) {
            $this->refuse("the visibility of {$label} changed");
        }
        if ($before->metadata != $after->metadata) {
            $this->refuse("the settings of {$label} changed");
        }
        $this->compareBindings($before->bindings, $after->bindings, $label);

        $beforeIds = array_map(static fn (DocumentNode $child): string => $child->id, $before->children);
        $afterIds = array_map(static fn (DocumentNode $child): string => $child->id, $after->children);
        if ($beforeIds !== $afterIds) {
            $this->refuse("the children of {$label} changed");
        }
        foreach ($before->children as $index => $child) {
            $this->compareNodes($child, $after->children[$index], $workspaceId, $label);
        }

        if ($before->type === 'component_instance') {
            $this->compareInstanceProps($before->props, $after->props, $workspaceId, $label);

            return;
        }
        $this->compareProps($before, $after->props, $label);
    }

    /**
     * Bindings are behaviour — a repeat, a data source — except `$i18n`, which
     * is the content in another language.
     *
     * @param array<string, mixed> $before
     * @param array<string, mixed> $after
     */
    private function compareBindings(array $before, array $after, string $label): void
    {
        unset($before[DocumentLocalizer::BINDING], $after[DocumentLocalizer::BINDING]);
        if ($before != $after) {
            $this->refuse("the bindings of {$label} changed");
        }
    }

    /**
     * A non-instance node may change its content props only.
     *
     * @param array<string, mixed> $afterProps
     */
    private function compareProps(DocumentNode $before, array $afterProps, string $label): void
    {
        $allowed = ContentRole::contentPropKeys($before, $this->registry);
        foreach (array_unique([...array_keys($before->props), ...array_keys($afterProps)]) as $key) {
            $key = (string) $key;
            $old = $before->props[$key] ?? null;
            $new = $afterProps[$key] ?? null;
            if ($old == $new) {
                continue;
            }
            if (!in_array($key, $allowed, true)) {
                $this->refuse("\"{$key}\" of {$label} is not content");
            }
            if ($key === 'attributes' && $before->type === 'element') {
                $this->compareAttributes(is_array($old) ? $old : [], is_array($new) ? $new : [], $label);
            }
        }
    }

    /**
     * @param array<string, mixed> $before
     * @param array<string, mixed> $after
     */
    private function compareAttributes(array $before, array $after, string $label): void
    {
        foreach (array_unique([...array_keys($before), ...array_keys($after)]) as $name) {
            $name = (string) $name;
            if (($before[$name] ?? null) == ($after[$name] ?? null)) {
                continue;
            }
            if (!ContentRole::isContentAttribute($name)) {
                $this->refuse("the {$name} attribute of {$label} is not content");
            }
        }
    }

    /**
     * An instance keeps its Component and variant; it may change content
     * props, content overrides of its Component's parts, and its slot content
     * under the same rules.
     *
     * @param array<string, mixed> $before
     * @param array<string, mixed> $after
     */
    private function compareInstanceProps(array $before, array $after, string $workspaceId, string $label): void
    {
        $componentId = is_string($before['component_id'] ?? null) ? $before['component_id'] : '';
        if (($before['component_id'] ?? null) !== ($after['component_id'] ?? null)) {
            $this->refuse("{$label} was replaced by another Component");
        }
        if (($before['variant_id'] ?? 'default') !== ($after['variant_id'] ?? 'default')) {
            $this->refuse("the variant of {$label} changed");
        }
        foreach (array_unique([...array_keys($before), ...array_keys($after)]) as $key) {
            if (!in_array($key, ['component_id', 'variant_id', 'public_props', 'slots', 'local_overrides'], true) && ($before[$key] ?? null) != ($after[$key] ?? null)) {
                $this->refuse("\"{$key}\" of {$label} is not content");
            }
        }

        $component = $this->component($workspaceId, $componentId);
        $this->comparePublicProps(
            is_array($before['public_props'] ?? null) ? $before['public_props'] : [],
            is_array($after['public_props'] ?? null) ? $after['public_props'] : [],
            $component,
            $label,
        );
        $this->compareSlots(
            is_array($before['slots'] ?? null) ? $before['slots'] : [],
            is_array($after['slots'] ?? null) ? $after['slots'] : [],
            $workspaceId,
            $label,
        );
        $this->compareOverrides(
            is_array($before['local_overrides'] ?? null) ? $before['local_overrides'] : [],
            is_array($after['local_overrides'] ?? null) ? $after['local_overrides'] : [],
            $component,
            $workspaceId,
            $label,
        );
    }

    /**
     * @param array<string, mixed> $before
     * @param array<string, mixed> $after
     */
    private function comparePublicProps(array $before, array $after, ?WebComponent $component, string $label): void
    {
        $roles = [];
        foreach ($component?->publicProps ?? [] as $prop) {
            if (is_array($prop) && is_string($prop['name'] ?? null)) {
                $roles[$prop['name']] = ContentRole::publicPropRole($prop);
            }
        }
        foreach (array_unique([...array_keys($before), ...array_keys($after)]) as $name) {
            $name = (string) $name;
            if (($before[$name] ?? null) == ($after[$name] ?? null) && array_key_exists($name, $before) === array_key_exists($name, $after)) {
                continue;
            }
            if (($roles[$name] ?? null) !== ContentRole::CONTENT) {
                $this->refuse("\"{$name}\" of {$label} is a design setting");
            }
        }
    }

    /**
     * @param array<string, mixed> $before
     * @param array<string, mixed> $after
     */
    private function compareSlots(array $before, array $after, string $workspaceId, string $label): void
    {
        foreach (array_unique([...array_keys($before), ...array_keys($after)]) as $slotId) {
            $slotId = (string) $slotId;
            $oldNodes = is_array($before[$slotId] ?? null) ? $before[$slotId] : [];
            $newNodes = is_array($after[$slotId] ?? null) ? $after[$slotId] : [];
            if (count($oldNodes) !== count($newNodes)) {
                $this->refuse("the {$slotId} slot of {$label} changed");
            }
            foreach ($oldNodes as $index => $raw) {
                if (!is_array($raw) || !is_array($newNodes[$index] ?? null)) {
                    $this->refuse("the {$slotId} slot of {$label} changed");
                }
                $this->compareNodes(DocumentNode::fromArray($raw), DocumentNode::fromArray($newNodes[$index]), $workspaceId, "the {$slotId} slot of {$label}");
            }
        }
    }

    /**
     * An override may add, change or drop content of one of the Component's
     * parts: text, content attributes, a translation — or, when the part is a
     * nested Component, its content props and its own content overrides.
     *
     * @param array<string, mixed> $before
     * @param array<string, mixed> $after
     */
    private function compareOverrides(array $before, array $after, ?WebComponent $component, string $workspaceId, string $label): void
    {
        $master = $component !== null ? PageDocument::fromArray($component->document)->root : null;
        foreach (array_unique([...array_keys($before), ...array_keys($after)]) as $nodeId) {
            $nodeId = (string) $nodeId;
            $old = is_array($before[$nodeId] ?? null) ? $before[$nodeId] : [];
            $new = is_array($after[$nodeId] ?? null) ? $after[$nodeId] : [];
            if ($old == $new) {
                continue;
            }
            $part = $master?->find($nodeId);
            if ($part === null) {
                $this->refuse("a part of {$label} that the Component does not have was changed");
            }
            $partLabel = ($part->name !== null ? "\"{$part->name}\"" : $part->type) . " of {$label}";
            foreach (array_unique([...array_keys($old), ...array_keys($new)]) as $kind) {
                $kind = (string) $kind;
                if (($old[$kind] ?? null) == ($new[$kind] ?? null)) {
                    continue;
                }
                if ($kind === 'bindings') {
                    $this->compareBindings(is_array($old[$kind] ?? null) ? $old[$kind] : [], is_array($new[$kind] ?? null) ? $new[$kind] : [], $partLabel);
                    continue;
                }
                if ($kind !== 'props') {
                    $this->refuse("the {$kind} of {$partLabel} are not content");
                }
                $oldProps = is_array($old['props'] ?? null) ? $old['props'] : [];
                $newProps = is_array($new['props'] ?? null) ? $new['props'] : [];
                if ($part->type === 'component_instance') {
                    $this->compareInstanceProps([...$part->props, ...$oldProps], [...$part->props, ...$newProps], $workspaceId, $partLabel);
                    continue;
                }
                $this->compareProps($part->withProps([...$part->props, ...$oldProps]), [...$part->props, ...$newProps], $partLabel);
            }
        }
    }

    private function component(string $workspaceId, string $componentId): ?WebComponent
    {
        if (!array_key_exists($componentId, $this->components)) {
            $component = $componentId !== '' ? $this->repository->findById($componentId) : null;
            $this->components[$componentId] = $component !== null && $component->isReadableFrom($workspaceId) ? $component : null;
        }

        return $this->components[$componentId];
    }

    private function refuse(string $reason): never
    {
        throw new AuthorizationException(
            'Only content can be changed here: ' . $reason . '. Permission required: ' . self::DESIGN_PERMISSION,
        );
    }
}
