<?php

declare(strict_types=1);

// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Messages are sent as JSON and escaped where they are shown.

namespace NCanvas\Engine\Blueprints\Creation;

/**
 * The page and template documents a plan describes.
 *
 * One place builds them, so the preview shows exactly the documents the
 * instantiator will save: Component instances in the shape the Builder
 * creates, with the plan's placeholder references.
 */
final class PlanDocuments
{
    private const VISIBLE = ['desktop' => true, 'tablet' => true, 'mobile' => true];

    /**
     * A Component instance node.
     *
     * @param array<string, string> $props
     * @param array<string, array<string, string>> $i18n locale => public_props.<name> => text
     * @param array<string, list<array<string, mixed>>> $slots
     * @return array<string, mixed>
     */
    public static function instance(string $id, string $componentKey, string $variant, string $name, array $props, array $i18n, array $slots = []): array
    {
        return [
            'id' => $id,
            'type' => 'component_instance',
            'name' => $name,
            'children' => [],
            'props' => [
                'component_id' => CreationPlan::COMPONENT_REF . $componentKey,
                'variant_id' => $variant,
                'public_props' => $props,
                'slots' => $slots,
                'local_overrides' => [],
            ],
            'classes' => '',
            'styles' => [],
            'responsiveStyles' => [],
            'visibility' => self::VISIBLE,
            'bindings' => $i18n === [] ? [] : ['$i18n' => $i18n],
            'metadata' => ['component_revision_at_creation' => 1],
        ];
    }

    /**
     * The page's own content: its section instances, without the template.
     *
     * @param array<string, mixed> $page
     * @return list<array<string, mixed>>
     */
    public static function sections(array $page): array
    {
        $nodes = [];
        foreach ($page['sections'] as $i => $section) {
            $nodes[] = self::instance(
                'inst-' . $page['key'] . '-' . ($i + 1),
                (string) $section['component'],
                (string) $section['component_variant'],
                (string) $section['name'],
                $section['props'],
                $section['i18n'],
                $section['slots'] ?? [],
            );
        }

        return $nodes;
    }

    /**
     * A Page Template document: header, the Content placeholder, footer.
     *
     * @param array<string, mixed> $template
     * @return array<string, mixed>
     */
    public static function template(array $template): array
    {
        return self::document('tpl-' . $template['key'] . '-root', [
            self::instance('tpl-' . $template['key'] . '-header', $template['header']['component'], $template['header']['variant'], 'Header', $template['header']['props'], $template['header']['i18n']),
            [
                'id' => 'tpl-' . $template['key'] . '-content', 'type' => 'template_content', 'name' => null, 'children' => [], 'props' => [],
                'classes' => '', 'styles' => [], 'responsiveStyles' => [], 'visibility' => self::VISIBLE, 'bindings' => [], 'metadata' => [],
            ],
            self::instance('tpl-' . $template['key'] . '-footer', $template['footer']['component'], $template['footer']['variant'], 'Footer', $template['footer']['props'], $template['footer']['i18n']),
        ]);
    }

    /**
     * A page as it will first render: the template's chrome around its sections.
     *
     * @return array<string, mixed>
     */
    public static function composed(CreationPlan $plan, string $pageKey): array
    {
        $page = $plan->page($pageKey) ?? throw new \InvalidArgumentException("The plan has no page [{$pageKey}].");
        $template = null;
        foreach ($plan->data['templates'] as $candidate) {
            if ($candidate['key'] === ($page['template'] ?? 'standard')) {
                $template = $candidate;
            }
        }
        $children = self::sections($page);
        if ($template !== null) {
            array_unshift($children, self::instance('tpl-header', $template['header']['component'], $template['header']['variant'], 'Header', $template['header']['props'], $template['header']['i18n']));
            $children[] = self::instance('tpl-footer', $template['footer']['component'], $template['footer']['variant'], 'Footer', $template['footer']['props'], $template['footer']['i18n']);
        }

        return self::document('page-' . $pageKey . '-root', $children);
    }

    /**
     * @param list<array<string, mixed>> $children
     * @return array<string, mixed>
     */
    public static function document(string $rootId, array $children): array
    {
        return [
            'version' => 2,
            'root' => [
                'id' => $rootId, 'type' => 'page', 'name' => null, 'children' => $children, 'props' => [],
                'classes' => '', 'styles' => [], 'responsiveStyles' => [], 'visibility' => self::VISIBLE,
                'bindings' => [], 'metadata' => ['role' => 'root'],
            ],
        ];
    }

    /**
     * Replace plan references with real ids, structurally: only the values
     * of `component_id` and `form_id` keys, and only exact matches.
     *
     * @param array<string, mixed> $tree
     * @param array<string, string> $components plan key => component id
     * @param array<string, string> $forms plan key => form id
     * @return array<string, mixed>
     */
    public static function bind(array $tree, array $components, array $forms): array
    {
        foreach ($tree as $key => $value) {
            if (is_array($value)) {
                $tree[$key] = self::bind($value, $components, $forms);
                continue;
            }
            if (!is_string($value)) {
                continue;
            }
            if ($key === 'component_id' && str_starts_with($value, CreationPlan::COMPONENT_REF)) {
                $ref = substr($value, strlen(CreationPlan::COMPONENT_REF));
                $tree[$key] = $components[$ref] ?? throw new \RuntimeException("The plan references an unknown component [{$ref}].");
            } elseif ($key === 'form_id' && str_starts_with($value, CreationPlan::FORM_REF)) {
                $ref = substr($value, strlen(CreationPlan::FORM_REF));
                $tree[$key] = $forms[$ref] ?? '';
            }
        }

        return $tree;
    }
}
