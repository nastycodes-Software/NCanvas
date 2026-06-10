<?php

declare(strict_types=1);

// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Messages are sent as JSON and escaped where they are shown.

namespace NCanvas\Engine\Document;

/**
 * Registry of component types available in documents.
 *
 * A component definition declares the structural contract of a node type:
 * where it may appear (parent constraints), what it may contain (children
 * policy), and its default props/styles. Rendering is delegated to
 * WebDocumentRenderer; validation to DocumentOperations.
 */
final class ComponentRegistry
{
    /** @var array<string, ComponentDefinition> */
    private array $components;

    /** @param array<ComponentDefinition> $custom additional definitions (e.g. workspace components) */
    public function __construct(array $custom = [])
    {
        $this->components = self::builtIn();
        foreach ($custom as $definition) {
            $this->components[$definition->type] = $definition;
        }
    }

    /**
     * @return array<string, ComponentDefinition>
     */
    private static function builtIn(): array
    {
        return [
            'page' => new ComponentDefinition(
                type: 'page',
                label: 'Page',
                category: 'root',
                allowedParents: [],
                allowedChildren: ['element', 'section', 'wordpress', 'component_instance', ArtifactDocumentPolicy::TEMPLATE_CONTENT_TYPE],
                isAbstractRoot: true,
            ),
            // Where a Page Template hands over to the Page. It has no props, no
            // styles and no children: it is a position in the template, not a
            // thing that renders, which is why ArtifactDocumentPolicy allows it
            // in a Page Template document and nowhere else.
            ArtifactDocumentPolicy::TEMPLATE_CONTENT_TYPE => new ComponentDefinition(
                type: ArtifactDocumentPolicy::TEMPLATE_CONTENT_TYPE,
                label: 'Content',
                category: 'structure',
                allowedParents: ['page'],
                allowedChildren: [],
            ),
            'element' => new ComponentDefinition(
                type: 'element',
                label: 'HTML Element',
                category: 'structure',
                allowedParents: null,
                allowedChildren: null,
                defaultProps: ['tag' => 'div', 'text' => '', 'attributes' => []],
            ),
            // ── Layout ──────────────────────────────────────────
            'section' => new ComponentDefinition(
                type: 'section',
                label: 'Section',
                category: 'layout',
                allowedParents: ['page', 'section'],
                allowedChildren: null,
                defaultProps: [],
                defaultStyles: ['padding_top' => '64px', 'padding_bottom' => '64px', 'background_color' => '#ffffff'],
            ),
            'container' => new ComponentDefinition(
                type: 'container',
                label: 'Container',
                category: 'layout',
                allowedParents: null,
                allowedChildren: null,
                defaultProps: [],
                defaultStyles: ['max_width' => '1120px', 'margin_left' => 'auto', 'margin_right' => 'auto', 'padding_left' => '24px', 'padding_right' => '24px'],
            ),
            'stack' => new ComponentDefinition(
                type: 'stack',
                label: 'Stack',
                category: 'layout',
                allowedParents: null,
                allowedChildren: null,
                defaultProps: ['direction' => 'column', 'gap' => '16px', 'align' => 'stretch'],
                defaultStyles: ['display' => 'flex'],
            ),
            'grid' => new ComponentDefinition(
                type: 'grid',
                label: 'Grid',
                category: 'layout',
                allowedParents: null,
                allowedChildren: null,
                defaultProps: ['columns' => 3, 'gap' => '24px'],
                defaultStyles: ['display' => 'grid'],
            ),
            'card' => new ComponentDefinition(
                type: 'card',
                label: 'Card',
                category: 'layout',
                allowedParents: null,
                allowedChildren: null,
                defaultProps: [],
                defaultStyles: ['background_color' => '#ffffff', 'border_radius' => '12px', 'padding' => '24px'],
                propSchema: [],
            ),
            // ── Typography ──────────────────────────────────────
            'heading' => new ComponentDefinition(
                type: 'heading',
                label: 'Heading',
                category: 'typography',
                allowedParents: null,
                allowedChildren: [],
                defaultProps: ['text' => 'Heading', 'level' => 2],
                propSchema: [
                    'text' => ['type' => 'text', 'label' => 'Text'],
                    'level' => ['type' => 'select', 'label' => 'Level', 'options' => [1, 2, 3, 4, 5, 6]],
                ],
            ),
            'text' => new ComponentDefinition(
                type: 'text',
                label: 'Text',
                category: 'typography',
                allowedParents: null,
                allowedChildren: [],
                defaultProps: ['text' => 'Lorem ipsum dolor sit amet.'],
                propSchema: [
                    'text' => ['type' => 'textarea', 'label' => 'Text'],
                ],
            ),
            'link' => new ComponentDefinition(
                type: 'link',
                label: 'Link',
                category: 'typography',
                allowedParents: null,
                allowedChildren: [],
                defaultProps: ['text' => 'Learn more', 'url' => '/'],
                propSchema: [
                    'text' => ['type' => 'text', 'label' => 'Label'],
                    'url' => ['type' => 'text', 'label' => 'URL'],
                ],
            ),
            'list' => new ComponentDefinition(
                type: 'list',
                label: 'List',
                category: 'typography',
                allowedParents: null,
                allowedChildren: [],
                defaultProps: ['items' => ['Feature one', 'Feature two', 'Feature three'], 'style' => 'checkmark'],
                propSchema: [
                    'items' => ['type' => 'textarea', 'label' => 'Items (one per line)'],
                    'style' => ['type' => 'select', 'label' => 'Style', 'options' => ['checkmark', 'bullet', 'numbered']],
                ],
            ),
            // ── Media ───────────────────────────────────────────
            'image' => new ComponentDefinition(
                type: 'image',
                label: 'Image',
                category: 'media',
                allowedParents: null,
                allowedChildren: [],
                defaultProps: ['src' => '', 'alt' => '', 'fit' => 'cover'],
            ),
            'video' => new ComponentDefinition(
                type: 'video',
                label: 'Video',
                category: 'media',
                allowedParents: null,
                allowedChildren: [],
                defaultProps: ['src' => '', 'poster' => '', 'autoplay' => false, 'loop' => false, 'muted' => true, 'controls' => true],
                propSchema: [
                    'src' => ['type' => 'text', 'label' => 'Video URL'],
                    'poster' => ['type' => 'text', 'label' => 'Poster Image URL'],
                    'autoplay' => ['type' => 'select', 'label' => 'Autoplay', 'options' => [true, false]],
                    'loop' => ['type' => 'select', 'label' => 'Loop', 'options' => [true, false]],
                    'muted' => ['type' => 'select', 'label' => 'Muted', 'options' => [true, false]],
                    'controls' => ['type' => 'select', 'label' => 'Controls', 'options' => [true, false]],
                ],
            ),
            'embed' => new ComponentDefinition(
                type: 'embed',
                label: 'Embed',
                category: 'media',
                allowedParents: null,
                allowedChildren: [],
                defaultProps: ['url' => '', 'aspect_ratio' => '16:9', 'title' => 'Embedded content'],
                propSchema: [
                    'url' => ['type' => 'text', 'label' => 'Embed URL (YouTube, Vimeo, etc.)'],
                    'aspect_ratio' => ['type' => 'select', 'label' => 'Aspect Ratio', 'options' => ['16:9', '4:3', '1:1', '21:9']],
                    'title' => ['type' => 'text', 'label' => 'Title (accessibility)'],
                ],
            ),
            'wordpress' => new ComponentDefinition(
                type: 'wordpress',
                label: 'WordPress content',
                category: 'media',
                allowedParents: null,
                allowedChildren: [],
                defaultProps: ['kind' => 'html', 'code' => ''],
                propSchema: [
                    'kind' => ['type' => 'select', 'label' => 'ncanvas.shows', 'options' => \NCanvas\WordPressElement::KINDS],
                    'code' => ['type' => 'textarea', 'label' => 'ncanvas.code'],
                ],
            ),
            'icon' => new ComponentDefinition(
                type: 'icon',
                label: 'Icon',
                category: 'media',
                allowedParents: null,
                allowedChildren: [],
                defaultProps: ['name' => 'star', 'size' => '24px', 'color' => 'currentColor'],
                propSchema: [
                    'name' => ['type' => 'text', 'label' => 'Icon Name', 'role' => 'design'],
                    'size' => ['type' => 'text', 'label' => 'Size', 'role' => 'design'],
                    'color' => ['type' => 'text', 'label' => 'Color', 'role' => 'design'],
                ],
            ),
            'carousel' => new ComponentDefinition(
                type: 'carousel',
                label: 'Horizontal Scroller',
                category: 'media',
                allowedParents: null,
                allowedChildren: null,
                defaultProps: [],
                propSchema: [],
            ),
            // ── Actions ─────────────────────────────────────────
            'button' => new ComponentDefinition(
                type: 'button',
                label: 'Button',
                category: 'actions',
                allowedParents: null,
                allowedChildren: [],
                defaultProps: ['text' => 'Get started', 'url' => '#', 'variant' => 'primary'],
                propSchema: [
                    'text' => ['type' => 'text', 'label' => 'Label'],
                    'url' => ['type' => 'text', 'label' => 'URL'],
                    'variant' => ['type' => 'select', 'label' => 'Variant', 'options' => ['primary', 'secondary', 'ghost']],
                ],
            ),
            // ── Structure ───────────────────────────────────────
            'divider' => new ComponentDefinition(
                type: 'divider',
                label: 'Divider',
                category: 'structure',
                allowedParents: null,
                allowedChildren: [],
            ),
            'spacer' => new ComponentDefinition(
                type: 'spacer',
                label: 'Spacer',
                category: 'structure',
                allowedParents: null,
                allowedChildren: [],
                defaultProps: ['height' => '48px'],
            ),
            // ── Interactive ─────────────────────────────────────
            'accordion' => new ComponentDefinition(
                type: 'accordion',
                label: 'Accordion',
                category: 'interactive',
                allowedParents: null,
                allowedChildren: null,
                defaultProps: ['title' => 'Accordion item', 'open' => false],
                propSchema: [
                    'title' => ['type' => 'text', 'label' => 'Title'],
                    'open' => ['type' => 'select', 'label' => 'Default Open', 'options' => [true, false]],
                ],
            ),
            'tabs' => new ComponentDefinition(
                type: 'tabs',
                label: 'Content Group',
                category: 'interactive',
                allowedParents: null,
                allowedChildren: null,
                defaultProps: [],
                propSchema: [],
            ),
            'faq' => new ComponentDefinition(
                type: 'faq',
                label: 'FAQ',
                category: 'interactive',
                allowedParents: null,
                allowedChildren: null,
                defaultProps: ['question' => 'Frequently asked question?', 'open' => false],
                propSchema: [
                    'question' => ['type' => 'text', 'label' => 'Question'],
                    'open' => ['type' => 'select', 'label' => 'Default Open', 'options' => [true, false]],
                ],
            ),
            // ── Patterns ────────────────────────────────────────
            'testimonial' => new ComponentDefinition(
                type: 'testimonial',
                label: 'Testimonial',
                category: 'patterns',
                allowedParents: null,
                allowedChildren: null,
                defaultProps: ['quote' => 'This product changed our workflow completely.', 'author' => 'Jane Doe', 'role' => 'CTO, Acme Inc', 'avatar' => ''],
                defaultStyles: ['background_color' => '#f9fafb', 'border_radius' => '12px', 'padding' => '32px'],
                propSchema: [
                    'quote' => ['type' => 'textarea', 'label' => 'Quote'],
                    'author' => ['type' => 'text', 'label' => 'Author Name'],
                    'role' => ['type' => 'text', 'label' => 'Role / Company'],
                    'avatar' => ['type' => 'text', 'label' => 'Avatar URL'],
                ],
            ),
            'pricing' => new ComponentDefinition(
                type: 'pricing',
                label: 'Pricing',
                category: 'patterns',
                allowedParents: null,
                allowedChildren: null,
                defaultProps: ['plan' => 'Pro', 'price' => '$49', 'period' => '/month', 'features' => ['Unlimited projects', 'Priority support', 'Custom domain'], 'highlighted' => false, 'button_text' => 'Get started', 'button_url' => '#'],
                defaultStyles: ['background_color' => '#ffffff', 'border_radius' => '12px', 'padding' => '32px'],
                propSchema: [
                    'plan' => ['type' => 'text', 'label' => 'Plan Name'],
                    'price' => ['type' => 'text', 'label' => 'Price'],
                    'period' => ['type' => 'text', 'label' => 'Period'],
                    'features' => ['type' => 'textarea', 'label' => 'Features (one per line)'],
                    'highlighted' => ['type' => 'select', 'label' => 'Highlighted', 'options' => [true, false]],
                    'button_text' => ['type' => 'text', 'label' => 'Button Text'],
                    'button_url' => ['type' => 'text', 'label' => 'Button URL'],
                ],
            ),
            'cta' => new ComponentDefinition(
                type: 'cta',
                label: 'CTA',
                category: 'patterns',
                allowedParents: null,
                allowedChildren: null,
                defaultProps: ['heading' => 'Ready to get started?', 'subheading' => 'Join thousands of teams already using our platform.', 'button_text' => 'Start free trial', 'button_url' => '#'],
                defaultStyles: ['background_color' => '#2563eb', 'border_radius' => '12px', 'padding' => '48px'],
                propSchema: [
                    'heading' => ['type' => 'text', 'label' => 'Heading'],
                    'subheading' => ['type' => 'text', 'label' => 'Subheading'],
                    'button_text' => ['type' => 'text', 'label' => 'Button Text'],
                    'button_url' => ['type' => 'text', 'label' => 'Button URL'],
                ],
            ),
            'stats' => new ComponentDefinition(
                type: 'stats',
                label: 'Stats',
                category: 'patterns',
                allowedParents: null,
                allowedChildren: null,
                defaultProps: ['items' => [['value' => '10K+', 'label' => 'Active Users'], ['value' => '99.9%', 'label' => 'Uptime'], ['value' => '50+', 'label' => 'Integrations']]],
                propSchema: [
                    'items' => ['type' => 'array', 'label' => 'Stats', 'items' => [['key' => 'value', 'label' => 'Value', 'type' => 'text'], ['key' => 'label', 'label' => 'Label', 'type' => 'text']]],
                ],
            ),
            'logo-cloud' => new ComponentDefinition(
                type: 'logo-cloud',
                label: 'Logo Cloud',
                category: 'patterns',
                allowedParents: null,
                allowedChildren: null,
                defaultProps: ['logos' => [['alt' => 'Company 1'], ['alt' => 'Company 2'], ['alt' => 'Company 3'], ['alt' => 'Company 4']], 'heading' => 'Trusted by leading companies'],
                propSchema: [
                    'logos' => ['type' => 'array', 'label' => 'Logos', 'items' => [['key' => 'alt', 'label' => 'Name', 'type' => 'text'], ['key' => 'src', 'label' => 'Image URL', 'type' => 'text']]],
                    'heading' => ['type' => 'text', 'label' => 'Heading'],
                ],
            ),
            // Forms are not a document component type. A managed NCanvas Form
            // is rendered by an `element` node with tag "form" carrying a
            // `form_id` reference, so the Form stays the canonical owner of its
            // schema, validation, logic and submissions.
            //
            // Navigation follows the same rule: a website menu is rendered by an
            // `element` node with tag "nav" carrying a `menu` reference, so
            // Navigation stays the canonical owner of the items, their labels,
            // their order and their destinations. That is what lets one header
            // Component serve every website in the workspace and still show each
            // site's own menu.
            'component_instance' => new ComponentDefinition(
                type: 'component_instance',
                label: 'Reusable Component',
                category: 'internal',
                allowedParents: null,
                allowedChildren: [],
            ),
        ];
    }

    public function has(string $type): bool
    {
        return isset($this->components[$type]);
    }

    public function get(string $type): ComponentDefinition
    {
        if (!isset($this->components[$type])) {
            throw new DocumentException(sprintf('Unknown component type "%s".', $type));
        }

        return $this->components[$type];
    }

    public function tryGet(string $type): ?ComponentDefinition
    {
        return $this->components[$type] ?? null;
    }

    /**
     * Definitions exposed to the editor/AI (excluding the abstract root).
     *
     * @return list<array<string, mixed>>
     */
    public function catalog(): array
    {
        $catalog = [];
        foreach ($this->components as $definition) {
            if ($definition->type === 'element') {
                $catalog[] = [
                    'type' => $definition->type,
                    'label' => $definition->label,
                    'category' => $definition->category,
                    'allowed_parents' => $definition->allowedParents,
                    'allowed_children' => $definition->allowedChildren,
                    'default_props' => $definition->defaultProps,
                    'default_styles' => $definition->defaultStyles,
                    'prop_schema' => $definition->propSchema,
                    'element_catalog' => HtmlElementCatalog::catalog(),
                ];
                continue;
            }
            if ($definition->isAbstractRoot || !in_array($definition->type, ['element', 'wordpress'], true)) {
                continue;
            }
            $catalog[] = [
                'type' => $definition->type,
                'label' => $definition->label,
                'category' => $definition->category,
                'allowed_parents' => $definition->allowedParents,
                'allowed_children' => $definition->allowedChildren,
                'default_props' => $definition->defaultProps,
                'default_styles' => $definition->defaultStyles,
                'prop_schema' => $definition->propSchema,
            ];
        }

        return $catalog;
    }
}
