<?php

declare(strict_types=1);

namespace NCanvas\Engine\Blueprints\Kit;

/**
 * Builds the element tree of one Component master.
 *
 * One builder per Component: node ids are deterministic (`<prefix>-n<k>`), so
 * building the same section twice — once per tone — yields the same ids, and
 * the difference between the two builds becomes the tone variant's overrides.
 *
 * Public props are declared on the node they write to (`'prop' => 'heading'`),
 * which keeps a section's content contract next to its markup: the label and
 * type follow from the name (see {@see Labels}), the default is the node's own
 * authored text or attribute. Fixed interface words (a skip link, an
 * aria-label) are written in the website's default language with `$i18n`
 * translations for its other languages, so a master reads right on every
 * language version of the site without becoming a prop.
 */
final class Node
{
    private int $counter = 0;

    /** @var array<string, array<string, mixed>> name => prop definition */
    private array $props = [];

    /** @var list<array{id: string, name: string, target_node_id: string}> */
    private array $slots = [];

    /** @var list<string> node ids in creation order */
    private array $order = [];

    /**
     * @param list<string> $translations the website's other locales
     * @param \Closure(string, string): string $ui interface wording: (key, locale) → text
     * @param \Closure(string): string $label prop label for a prop name, in the default locale
     */
    public function __construct(
        private readonly string $prefix,
        private readonly array $translations,
        private readonly \Closure $ui,
        private readonly \Closure $label,
    ) {
    }

    public function id(): string
    {
        return $this->prefix . '-n' . (++$this->counter);
    }

    /**
     * An element node.
     *
     * @param array<string, string> $attrs
     * @param list<array<string, mixed>|null> $children null entries are skipped (optional parts)
     * @param array{
     *   prop?: string|list<string|array<int|string, mixed>>|array<int|string, mixed>,
     *   slot?: array{0: string, 1: string},
     *   bind?: array<string, string|array<string, mixed>>,
     *   ui?: array<string, string>,
     *   i18n?: array<string, array<string, string>>,
     *   extra?: array<string, mixed>,
     *   name?: string,
     *   when?: array{prop: string, equals?: mixed, not_equals?: mixed},
     *   id?: string
     * } $o
     * @return array<string, mixed>
     */
    public function el(string $tag, string $classes = '', array $attrs = [], array $children = [], string $text = '', array $o = []): array
    {
        $id = $o['id'] ?? $this->id();
        $this->order[] = $id;
        $bindings = [];

        // Interface words: the default language inline, the others as $i18n.
        foreach ($o['ui'] ?? [] as $path => $key) {
            $value = ($this->ui)($key, '');
            if ($path === 'text') {
                $text = $value;
            } elseif (str_starts_with($path, 'attributes.')) {
                $attrs[substr($path, 11)] = $value;
            }
            foreach ($this->translations as $locale) {
                $translated = ($this->ui)($key, $locale);
                if ($translated !== $value) {
                    $bindings['$i18n'][$locale][$path] = $translated;
                }
            }
        }
        foreach ($o['i18n'] ?? [] as $locale => $values) {
            foreach ($values as $path => $value) {
                $bindings['$i18n'][$locale][$path] = $value;
            }
        }
        foreach ($o['bind'] ?? [] as $path => $source) {
            $bindings[$path] = is_string($source) ? ['source' => $source] : $source;
        }
        if (isset($o['when'])) {
            $bindings['$when'] = $o['when'];
        }

        $props = ['tag' => $tag, 'text' => $text, 'attributes' => $attrs];
        foreach ($o['extra'] ?? [] as $key => $value) {
            $props[$key] = $value;
        }

        foreach ($this->propList($o['prop'] ?? null) as $prop) {
            $this->declareProp($id, $prop, $props);
        }
        if (isset($o['slot'])) {
            $this->slots[] = ['id' => $o['slot'][0], 'name' => $o['slot'][1], 'target_node_id' => $id];
        }

        return [
            'id' => $id,
            'type' => 'element',
            'name' => $o['name'] ?? null,
            'children' => array_values(array_filter($children, static fn (mixed $child): bool => is_array($child))),
            'props' => $props,
            'classes' => self::classes($classes),
            'styles' => [],
            'responsiveStyles' => [],
            'visibility' => ['desktop' => true, 'tablet' => true, 'mobile' => true],
            'bindings' => $bindings,
            'metadata' => [],
        ];
    }

    /**
     * An inline SVG. Shapes are `[tag, attrs, children?]`; `class` inside the
     * attributes becomes the node's classes.
     *
     * @param array<string, string> $attrs
     * @param list<array<int, mixed>> $shapes
     * @return array<string, mixed>
     */
    public function svg(string $classes, array $attrs, array $shapes, array $o = []): array
    {
        $children = array_map(fn (array $shape): array => $this->shape($shape), $shapes);

        return $this->el('svg', $classes, $attrs + ['xmlns' => 'http://www.w3.org/2000/svg', 'aria-hidden' => 'true'], $children, '', $o);
    }

    /** @param array<int, mixed> $shape @return array<string, mixed> */
    public function shape(array $shape): array
    {
        [$tag, $attrs] = [$shape[0], $shape[1] ?? []];
        $classes = (string) ($attrs['class'] ?? '');
        unset($attrs['class']);
        $children = array_map(fn (array $child): array => $this->shape($child), $shape[2] ?? []);
        $attributes = [];
        foreach ($attrs as $name => $value) {
            $attributes[(string) $name] = (string) $value;
        }

        return $this->el($tag, $classes, $attributes, $children);
    }

    /**
     * Public props in the order their first target appears in the document,
     * so the inspector reads like the section does.
     *
     * @return list<array<string, mixed>>
     */
    public function props(): array
    {
        $position = array_flip($this->order);
        $props = array_values($this->props);
        usort($props, static fn (array $a, array $b): int => ($position[$a['targets'][0]['node_id'] ?? ''] ?? PHP_INT_MAX) <=> ($position[$b['targets'][0]['node_id'] ?? ''] ?? PHP_INT_MAX));

        return $props;
    }

    /**
     * A prop that only drives `$when` conditions (no node writes it).
     */
    public function flag(string $name, string $type, mixed $default, array $options = []): void
    {
        $prop = ['name' => $name, 'label' => ($this->label)($name), 'type' => $type, 'default' => $default, 'role' => 'design', 'targets' => []];
        if ($type === 'enum') {
            $prop['options'] = $options;
        }
        $this->props[$name] = $prop;
    }

    /** @return list<array{id: string, name: string, target_node_id: string}> */
    public function slots(): array
    {
        return $this->slots;
    }

    /**
     * @param string|list<mixed>|array<int|string, mixed>|null $spec
     * @return list<array{name: string, target: string, type: ?string, label: ?string, options?: list<string>}>
     */
    private function propList(mixed $spec): array
    {
        if ($spec === null) {
            return [];
        }
        if (is_string($spec)) {
            return [['name' => $spec, 'target' => 'text', 'type' => null, 'label' => null]];
        }
        // ['name', 'attributes.href'] or [['a'], ['b', 'attributes.href']] or
        // ['name' => …, 'target' => …, 'type' => 'enum', 'options' => […]]
        if (isset($spec['name'])) {
            $prop = ['name' => (string) $spec['name'], 'target' => (string) ($spec['target'] ?? 'text'), 'type' => $spec['type'] ?? null, 'label' => $spec['label'] ?? null];
            if (isset($spec['options'])) {
                $prop['options'] = array_values(array_map('strval', (array) $spec['options']));
            }

            return [$prop];
        }
        if (is_string($spec[0] ?? null) && (!isset($spec[1]) || is_string($spec[1]))) {
            return [['name' => $spec[0], 'target' => $spec[1] ?? 'text', 'type' => $spec[2] ?? null, 'label' => null]];
        }
        $list = [];
        foreach ($spec as $entry) {
            array_push($list, ...$this->propList($entry));
        }

        return $list;
    }

    /**
     * @param array{name: string, target: string, type: ?string, label: ?string, options?: list<string>} $prop
     * @param array<string, mixed> $props the node's props (the default is read from them)
     */
    private function declareProp(string $nodeId, array $prop, array $props): void
    {
        $name = $prop['name'];
        $target = $prop['target'];
        if (isset($this->props[$name])) {
            $this->props[$name]['targets'][] = ['node_id' => $nodeId, 'prop' => $target];

            return;
        }
        $default = match (true) {
            $target === 'text' => (string) $props['text'],
            str_starts_with($target, 'attributes.') => (string) ($props['attributes'][substr($target, 11)] ?? ''),
            default => (string) ($props[$target] ?? ''),
        };
        $type = $prop['type'] ?? self::inferType($name, $target);
        $definition = [
            'name' => $name,
            'label' => $prop['label'] ?? ($this->label)($name),
            'type' => $type,
            'default' => $default,
            'targets' => [['node_id' => $nodeId, 'prop' => $target]],
        ];
        if ($target === 'form_id') {
            $definition['role'] = 'content';
        }
        if (isset($prop['options'])) {
            $definition['options'] = $prop['options'];
        }
        $this->props[$name] = $definition;
    }

    private static function inferType(string $name, string $target): string
    {
        if ($target === 'attributes.src' || $target === 'attributes.poster') {
            return 'media';
        }
        if ($target === 'attributes.href') {
            return 'url';
        }
        if (str_starts_with($target, 'attributes.') || $target === 'form_id') {
            return 'string';
        }
        foreach (['intro', 'lead', 'text', 'quote', 'body', 'tagline', 'answer', 'description'] as $long) {
            if ($name === $long || str_ends_with($name, '_' . $long)) {
                return 'text';
            }
        }

        return 'string';
    }

    /** Collapse whitespace so class strings stay canonical. */
    public static function classes(string $classes): string
    {
        return trim((string) preg_replace('/\s+/', ' ', $classes));
    }
}
