<?php

declare(strict_types=1);

namespace NCanvas\Engine\Blueprints\Creation;

use NCanvas\Engine\Support\IdGenerator;

/**
 * Gives a planned document the ids of a real one.
 *
 * Plans use readable, deterministic node ids so two plans can be compared;
 * stored documents use generated ids like everything the Builder creates.
 * A Component's public props, slots and variant overrides point at node ids,
 * so they are remapped together with the document.
 */
final class NodeIds
{
    public function __construct(private readonly IdGenerator $ids)
    {
    }

    /**
     * @param array{document: array<string, mixed>, public_props: list<array<string, mixed>>, slots: list<array<string, mixed>>, variants: list<array<string, mixed>>} $definition
     * @return array{document: array<string, mixed>, public_props: list<array<string, mixed>>, slots: list<array<string, mixed>>, variants: list<array<string, mixed>>}
     */
    public function component(array $definition): array
    {
        $map = [];
        $document = $definition['document'];
        $document['root'] = $this->node($document['root'], $map);
        $props = array_map(static function (array $prop) use ($map): array {
            $prop['targets'] = array_map(static fn (array $target): array => ['node_id' => $map[$target['node_id']] ?? $target['node_id']] + $target, $prop['targets'] ?? []);

            return $prop;
        }, $definition['public_props']);
        $slots = array_map(static fn (array $slot): array => ['target_node_id' => $map[$slot['target_node_id']] ?? $slot['target_node_id']] + $slot, $definition['slots']);
        $variants = array_map(static function (array $variant) use ($map): array {
            $overrides = [];
            foreach ((array) ($variant['node_overrides'] ?? []) as $nodeId => $override) {
                $overrides[$map[$nodeId] ?? $nodeId] = $override;
            }
            $variant['node_overrides'] = $overrides;

            return $variant;
        }, $definition['variants']);

        return ['document' => $document, 'public_props' => $props, 'slots' => $slots, 'variants' => $variants];
    }

    /**
     * Fresh ids for a list of nodes (and their slot contents).
     *
     * @param list<array<string, mixed>> $nodes
     * @return list<array<string, mixed>>
     */
    public function nodes(array $nodes): array
    {
        $map = [];
        $out = [];
        foreach ($nodes as $node) {
            $out[] = $this->node($node, $map);
        }

        return $out;
    }

    /**
     * @param array<string, mixed> $document
     * @return array<string, mixed>
     */
    public function document(array $document): array
    {
        $map = [];
        $document['root'] = $this->node($document['root'], $map);

        return $document;
    }

    /**
     * @param array<string, mixed> $node
     * @param array<string, string> $map
     * @return array<string, mixed>
     */
    private function node(array $node, array &$map): array
    {
        $id = $this->ids->generate('node');
        $map[(string) $node['id']] = $id;
        $node['id'] = $id;
        // Loops, not array_map: an arrow function would capture the map by
        // value and lose every id remapped below this node.
        $children = [];
        foreach ($node['children'] ?? [] as $child) {
            $children[] = $this->node($child, $map);
        }
        $node['children'] = $children;
        if (($node['type'] ?? '') === 'component_instance' && is_array($node['props']['slots'] ?? null)) {
            foreach ($node['props']['slots'] as $slot => $content) {
                $placed = [];
                foreach (is_array($content) ? $content : [] as $child) {
                    $placed[] = $this->node($child, $map);
                }
                $node['props']['slots'][$slot] = $placed;
            }
        }

        return $node;
    }
}
