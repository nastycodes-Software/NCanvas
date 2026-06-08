<?php

declare(strict_types=1);

// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Messages are sent as JSON and escaped where they are shown.

namespace NCanvas\Engine\Document;

/**
 * Immutable node of a page document tree.
 *
 * Every visual element on a page — from a section down to a single text run —
 * is a node with a stable identity. Nodes form an n-ary tree; the document
 * root is always a node of type "page".
 *
 * Serialization contract (stable JSON, consumed by editor + AI + renderer):
 * {
 *   id, type, name?, children: [], props: {}, classes: "",
 *   styles: {}, responsiveStyles: {tablet?: {}, mobile?: {}},
 *   visibility: {desktop, tablet, mobile},
 *   bindings: {}, metadata: {}
 * }
 *
 * `classes` is the canonical styling representation: a Tailwind class string
 * covering breakpoints and states through native variants. `styles` and
 * `responsiveStyles` are the superseded pre-Tailwind model, kept only so
 * documents authored before the migration keep rendering; nothing writes to
 * them any more.
 */
final class DocumentNode
{
    public const DEVICES = ['desktop', 'tablet', 'mobile'];

    /**
     * @param list<DocumentNode> $children
     * @param array<string, mixed> $props
     * @param array<string, mixed> $styles superseded by $classes
     * @param array<string, array<string, mixed>> $responsiveStyles superseded by $classes
     * @param array<string, bool> $visibility
     * @param array<string, mixed> $bindings
     * @param array<string, mixed> $metadata
     * @param string $classes canonical Tailwind class string
     */
    public function __construct(
        public readonly string $id,
        public readonly string $type,
        public readonly ?string $name,
        public readonly array $children,
        public readonly array $props,
        public readonly array $styles,
        public readonly array $responsiveStyles,
        public readonly array $visibility,
        public readonly array $bindings,
        public readonly array $metadata,
        public readonly string $classes = '',
    ) {
    }

    /**
     * @param array<string, mixed> $props
     * @param array<string, mixed> $styles
     * @param array<string, mixed> $metadata
     */
    public static function create(
        string $id,
        string $type,
        ?string $name = null,
        array $props = [],
        array $styles = [],
        array $metadata = [],
        string $classes = '',
    ): self {
        return new self(
            id: $id,
            type: $type,
            name: $name !== null && $name !== '' ? $name : null,
            children: [],
            props: self::stringKeyed($props),
            styles: self::stringKeyed($styles),
            responsiveStyles: [],
            visibility: ['desktop' => true, 'tablet' => true, 'mobile' => true],
            bindings: [],
            metadata: self::stringKeyed($metadata),
            classes: self::normalizeClasses($classes),
        );
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $id = isset($data['id']) && is_string($data['id']) && $data['id'] !== '' ? $data['id'] : '';
        $type = isset($data['type']) && is_string($data['type']) && $data['type'] !== '' ? $data['type'] : '';
        if ($id === '' || $type === '') {
            throw new DocumentException('Node requires non-empty "id" and "type".');
        }

        $children = [];
        foreach ($data['children'] ?? [] as $child) {
            if (!is_array($child)) {
                throw new DocumentException(sprintf('Node [%s] has a non-object child.', $id));
            }
            $children[] = self::fromArray($child);
        }

        $responsive = [];
        $rawResponsive = is_array($data['responsiveStyles'] ?? null) ? $data['responsiveStyles'] : [];
        foreach ($rawResponsive as $device => $styles) {
            if (in_array($device, self::DEVICES, true) && is_array($styles)) {
                /** @var string $device */
                $responsive[$device] = self::stringKeyed($styles);
            }
        }

        $visibility = [];
        $rawVisibility = is_array($data['visibility'] ?? null) ? $data['visibility'] : [];
        foreach (self::DEVICES as $device) {
            $visibility[$device] = (bool) ($rawVisibility[$device] ?? true);
        }

        return new self(
            id: $id,
            type: $type,
            name: isset($data['name']) && is_string($data['name']) && $data['name'] !== '' ? $data['name'] : null,
            children: $children,
            props: self::stringKeyed(is_array($data['props'] ?? null) ? $data['props'] : []),
            styles: self::stringKeyed(is_array($data['styles'] ?? null) ? $data['styles'] : []),
            responsiveStyles: $responsive,
            visibility: $visibility,
            bindings: self::stringKeyed(is_array($data['bindings'] ?? null) ? $data['bindings'] : []),
            metadata: self::stringKeyed(is_array($data['metadata'] ?? null) ? $data['metadata'] : []),
            classes: self::normalizeClasses(is_string($data['classes'] ?? null) ? $data['classes'] : ''),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type,
            'name' => $this->name,
            'children' => array_map(static fn (self $child): array => $child->toArray(), $this->children),
            'props' => $this->props,
            'classes' => $this->classes,
            'styles' => $this->styles,
            'responsiveStyles' => $this->responsiveStyles === [] ? new \stdClass() : $this->responsiveStyles,
            'visibility' => $this->visibility,
            'bindings' => $this->bindings === [] ? new \stdClass() : $this->bindings,
            'metadata' => $this->metadata === [] ? new \stdClass() : $this->metadata,
        ];
    }

    /**
     * @param list<DocumentNode> $children
     */
    public function withChildren(array $children): self
    {
        return new self($this->id, $this->type, $this->name, $children, $this->props, $this->styles, $this->responsiveStyles, $this->visibility, $this->bindings, $this->metadata, $this->classes);
    }

    /**
     * @param array<string, mixed> $props
     */
    public function withProps(array $props): self
    {
        return new self($this->id, $this->type, $this->name, $this->children, self::stringKeyed($props), $this->styles, $this->responsiveStyles, $this->visibility, $this->bindings, $this->metadata, $this->classes);
    }

    /**
     * @param array<string, mixed> $styles
     */
    public function withStyles(array $styles): self
    {
        return new self($this->id, $this->type, $this->name, $this->children, $this->props, self::stringKeyed($styles), $this->responsiveStyles, $this->visibility, $this->bindings, $this->metadata, $this->classes);
    }

    /**
     * @param array<string, mixed> $styles
     */
    public function withResponsiveStyles(string $device, array $styles): self
    {
        if (!in_array($device, self::DEVICES, true)) {
            throw new DocumentException(sprintf('Unknown device "%s".', $device));
        }
        $responsive = $this->responsiveStyles;
        if ($device !== 'desktop') {
            $responsive[$device] = $styles;
        }

        return new self($this->id, $this->type, $this->name, $this->children, $this->props, $this->styles, $responsive, $this->visibility, $this->bindings, $this->metadata, $this->classes);
    }

    /**
     * @param array<string, bool> $visibility
     */
    public function withVisibility(array $visibility): self
    {
        $resolved = [];
        foreach (self::DEVICES as $device) {
            $resolved[$device] = (bool) ($visibility[$device] ?? $this->visibility[$device] ?? true);
        }

        return new self($this->id, $this->type, $this->name, $this->children, $this->props, $this->styles, $this->responsiveStyles, $resolved, $this->bindings, $this->metadata, $this->classes);
    }

    public function withName(?string $name): self
    {
        return new self($this->id, $this->type, $name, $this->children, $this->props, $this->styles, $this->responsiveStyles, $this->visibility, $this->bindings, $this->metadata, $this->classes);
    }

    /**
     * @param array<string, mixed> $bindings
     */
    public function withBindings(array $bindings): self
    {
        return new self($this->id, $this->type, $this->name, $this->children, $this->props, $this->styles, $this->responsiveStyles, $this->visibility, self::stringKeyed($bindings), $this->metadata, $this->classes);
    }

    /**
     * @param array<string, mixed> $metadata
     */
    public function withMetadata(array $metadata): self
    {
        return new self($this->id, $this->type, $this->name, $this->children, $this->props, $this->styles, $this->responsiveStyles, $this->visibility, $this->bindings, self::stringKeyed($metadata), $this->classes);
    }

    /**
     * Drop the superseded style maps.
     *
     * Called once their content has been converted into `classes`. Clearing
     * them is what makes migration idempotent and what stops the two models
     * coexisting on a node: after this there is nothing left to re-convert.
     */
    public function withoutLegacyStyles(): self
    {
        return new self($this->id, $this->type, $this->name, $this->children, $this->props, [], [], $this->visibility, $this->bindings, $this->metadata, $this->classes);
    }

    /**
     * Replace the canonical Tailwind class string.
     *
     * Callers that need per-property edits go through Tailwind\ClassList, which
     * knows which utility owns which property; this is the raw setter it and
     * the advanced class editor both land on.
     */
    public function withClasses(string $classes): self
    {
        return new self($this->id, $this->type, $this->name, $this->children, $this->props, $this->styles, $this->responsiveStyles, $this->visibility, $this->bindings, $this->metadata, self::normalizeClasses($classes));
    }

    /**
     * A structural copy of this subtree with a new identity (children keep theirs).
     */
    public function reidentify(string $newId): self
    {
        return new self($newId, $this->type, $this->name, $this->children, $this->props, $this->styles, $this->responsiveStyles, $this->visibility, $this->bindings, $this->metadata, $this->classes);
    }

    /**
     * Depth-first search for a node by id.
     */
    public function find(string $nodeId): ?self
    {
        if ($this->id === $nodeId) {
            return $this;
        }
        foreach ($this->children as $child) {
            $found = $child->find($nodeId);
            if ($found !== null) {
                return $found;
            }
        }

        return null;
    }

    /**
     * Path of nodes from this node to the given descendant (inclusive), or null.
     *
     * @return list<self>|null
     */
    public function pathTo(string $nodeId): ?array
    {
        if ($this->id === $nodeId) {
            return [$this];
        }
        foreach ($this->children as $child) {
            $subPath = $child->pathTo($nodeId);
            if ($subPath !== null) {
                return [$this, ...$subPath];
            }
        }

        return null;
    }

    /**
     * @return array<string, string>
     */
    public function flattenIds(): array
    {
        $ids = [$this->id => $this->type];
        foreach ($this->children as $child) {
            foreach ($child->flattenIds() as $id => $type) {
                if (isset($ids[$id])) {
                    throw new DocumentException(sprintf('Duplicate node id "%s".', $id));
                }
                $ids[$id] = $type;
            }
        }

        return $ids;
    }

    public function countNodes(): int
    {
        $count = 1;
        foreach ($this->children as $child) {
            $count += $child->countNodes();
        }

        return $count;
    }

    /**
     * Collapse whitespace and drop anything that could not be a class token.
     *
     * The class string ends up inside a `class="…"` attribute and, for the
     * utilities the grammar knows, inside a CSS selector — so a token
     * containing quotes, angle brackets or braces is dropped outright rather
     * than escaped, and unknown-but-safe tokens are kept so they round-trip.
     */
    private static function normalizeClasses(string $classes): string
    {
        $tokens = [];
        foreach (preg_split('/\s+/', trim($classes)) ?: [] as $token) {
            if ($token === '' || strlen($token) > 200) {
                continue;
            }
            if (preg_match('~[\s"\'<>{};\\\\]~', $token) === 1) {
                continue;
            }
            $tokens[] = $token;
        }

        return implode(' ', array_slice($tokens, 0, 200));
    }

    /**
     * @param mixed $map
     * @return array<string, mixed>
     */
    private static function stringKeyed(mixed $map): array
    {
        if (!is_array($map)) {
            throw new DocumentException('Expected an object/map value.');
        }
        $result = [];
        foreach ($map as $key => $value) {
            if (!is_string($key) || $key === '') {
                throw new DocumentException('Map keys must be non-empty strings.');
            }
            $result[$key] = $value;
        }

        return $result;
    }
}
