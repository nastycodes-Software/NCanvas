<?php

declare(strict_types=1);

namespace NCanvas\Engine\Components;

use NCanvas\Engine\Document\DocumentNode;
use NCanvas\Engine\Document\HtmlElementCatalog;
use NCanvas\Engine\Domain\WebComponent;
use NCanvas\Engine\Services\WebComponentResolver;

/**
 * Components the platform ships, expressed in the ordinary Component format.
 *
 * A built-in is a `WebComponent` like any other — the same document of
 * DocumentNodes with Tailwind classes, the same public props, slots and
 * variants, resolved by the same resolver and rendered by the same renderer.
 * The only differences are that it is owned by the platform rather than a
 * workspace (so it is not duplicated per tenant) and that it is read-only in
 * place: duplicating one produces a normal editable project Component.
 *
 * Definitions are stored as data (resources/components/<source>.json) in a
 * compact tree form, so a built-in library is a catalog of structure, never
 * markup.
 */
final class BuiltInComponentLibrary
{
    private static ?self $instance = null;

    /** @var array<string, WebComponent> keyed by component id */
    private array $components = [];

    /** @var array<string, array{id: string, label: string, description: string, version: ?string}> */
    private array $sources = [];

    private function __construct()
    {
        foreach (glob(dirname(__DIR__, 2) . '/resources/components/*.json') ?: [] as $path) {
            if (basename($path) === 'commerce.json' && !\NCanvas\Scopes::hasShop()) {
                continue;
            }
            $this->load($path);
        }
        uasort($this->components, static fn (WebComponent $a, WebComponent $b): int => strcmp($a->name, $b->name));
    }

    public static function instance(): self
    {
        return self::$instance ??= new self();
    }

    /** @return list<WebComponent> */
    public function all(): array
    {
        return array_values($this->components);
    }

    public function find(string $id): ?WebComponent
    {
        return $this->components[$id] ?? null;
    }

    public function findByIdentifier(string $identifier): ?WebComponent
    {
        foreach ($this->components as $component) {
            if ($component->identifier === $identifier) {
                return $component;
            }
        }

        return null;
    }

    /** @return list<array{id: string, label: string, description: string, version: ?string}> */
    public function sources(): array
    {
        return array_values($this->sources);
    }

    private function load(string $path): void
    {
        $raw = @file_get_contents($path);
        if ($raw === false) {
            return;
        }
        /** @var array{source: array{id:string,label:string,description:string,version?:string}, components: list<array<string,mixed>>} $catalog */
        $catalog = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
        $source = $catalog['source'];
        $this->sources[$source['id']] = [
            'id' => $source['id'],
            'label' => $source['label'],
            'description' => $source['description'],
            'version' => $source['version'] ?? null,
        ];

        foreach ($catalog['components'] as $definition) {
            $component = $this->build($source['id'], $definition);
            $this->components[$component->id] = $component;
        }
    }

    /** @param array<string, mixed> $definition */
    private function build(string $sourceId, array $definition): WebComponent
    {
        $identifier = (string) $definition['identifier'];
        $id = 'component_' . $sourceId . '_' . str_replace('-', '_', $identifier);

        // The definition's root wrapper mirrors an authored Component: a `page`
        // root whose single child is the Component's root element.
        $root = DocumentNode::create($id . '_root', 'page', null, [], [], ['role' => 'root'])
            ->withChildren([self::expand($definition['node'], $id, 0)]);

        $timestamp = '2026-01-01T00:00:00+00:00';

        return new WebComponent(
            id: $id,
            workspaceId: WebComponent::BUILT_IN_WORKSPACE,
            name: (string) $definition['name'],
            identifier: $identifier,
            category: (string) ($definition['category'] ?? 'general'),
            description: isset($definition['description']) ? (string) $definition['description'] : null,
            icon: isset($definition['icon']) ? (string) $definition['icon'] : null,
            document: ['version' => 2, 'root' => $root->toArray()],
            publicProps: self::listOf($definition['public_props'] ?? []),
            slots: self::listOf($definition['slots'] ?? []),
            variants: self::listOf($definition['variants'] ?? []),
            revision: 1,
            metadata: [
                'built_in' => true,
                'built_in_source' => $sourceId,
                'keywords' => $definition['keywords'] ?? [],
                'interactive' => $definition['interactive'] ?? null,
            ],
            createdAt: $timestamp,
            updatedAt: null,
        );
    }

    /**
     * Expand the compact `[tag, attributes, children]` form into DocumentNodes.
     *
     * Node ids are deterministic so that public props, slots and variants can
     * target them by path, exactly as they do for an authored Component.
     *
     * @param array<int, mixed> $compact
     */
    private static function expand(array $compact, string $prefix, int $index, string $path = 'r'): DocumentNode
    {
        $tag = is_string($compact[0] ?? null) ? $compact[0] : 'div';
        /** @var array<string, mixed> $attributes */
        $attributes = is_array($compact[1] ?? null) ? $compact[1] : [];
        /** @var list<array<int, mixed>> $children */
        $children = is_array($compact[2] ?? null) ? $compact[2] : [];

        $classes = '';
        $text = '';
        $name = null;
        $menu = null;
        $when = null;
        $bind = [];
        $repeat = null;
        $htmlAttributes = [];
        foreach ($attributes as $key => $value) {
            if ($key === 'class') {
                $classes = is_string($value) ? $value : '';
            } elseif ($key === 'text') {
                $text = is_string($value) ? $value : '';
            } elseif ($key === 'name') {
                $name = is_string($value) ? $value : null;
            } elseif ($key === 'when') {
                // A branch that only exists for certain public prop values, e.g.
                // a Navbar's logo image when its branding is set to "logo".
                $when = is_array($value) ? $value : null;
            } elseif ($key === 'menu') {
                // A `nav` naming a website menu, so a shipped header lists the
                // site's real pages instead of placeholder links an author would
                // have to replace by hand on every website.
                $menu = is_string($value) ? $value : null;
            } elseif ($key === 'bind') {
                // Value bindings, `prop path => source`: what lets a shipped
                // product card read `product.title` and `product.image` from
                // the page's scope instead of carrying placeholder words.
                $bind = is_array($value) ? $value : [];
            } elseif ($key === 'repeat') {
                // A repeat binding: the element is rendered once per item of a
                // list in scope, the item available under `as`.
                $repeat = is_array($value) ? $value : null;
            } elseif ($key === 'field') {
                // The HTML `name` of a form control. `name` in this format is
                // the node's label in the Builder, so a control's submit name
                // needs a word of its own.
                if (is_string($value) && $value !== '') {
                    $htmlAttributes['name'] = $value;
                }
            } else {
                $htmlAttributes[$key] = $value;
            }
        }

        // `["wordpress", {"kind": "comments"}]`: what WordPress renders itself.
        $props = $tag === 'wordpress'
            ? ['kind' => (string) ($htmlAttributes['kind'] ?? 'html'), 'code' => (string) ($htmlAttributes['code'] ?? '')]
            : ['tag' => $tag, 'text' => $text, 'attributes' => $htmlAttributes];
        if ($menu !== null && $tag === 'nav') {
            $props[HtmlElementCatalog::SITE_MENU_PROP] = $menu;
            $props['menu_depth'] = 2;
        }

        $node = DocumentNode::create(
            $prefix . '_' . $path,
            $tag === 'wordpress' ? 'wordpress' : 'element',
            $name,
            $props,
            [],
            [],
            $classes,
        );

        $bindings = [];
        if ($when !== null) {
            $bindings[WebComponentResolver::CONDITION_BINDING] = $when;
        }
        foreach ($bind as $target => $source) {
            if (is_string($target) && $target !== '') {
                $bindings[$target] = is_array($source) ? $source : ['source' => (string) $source];
            }
        }
        if ($repeat !== null && is_string($repeat['source'] ?? null)) {
            $bindings['$repeat'] = $repeat;
        }
        if ($bindings !== []) {
            $node = $node->withBindings($bindings);
        }

        if ($children === []) {
            return $node;
        }

        $expanded = [];
        foreach ($children as $childIndex => $child) {
            $expanded[] = self::expand($child, $prefix, $childIndex, $path . $childIndex);
        }

        return $node->withChildren($expanded);
    }

    /**
     * @param mixed $value
     * @return list<array<string, mixed>>
     */
    private static function listOf(mixed $value): array
    {
        if (!is_array($value) || !array_is_list($value)) {
            return [];
        }

        return array_values(array_filter($value, 'is_array'));
    }
}
