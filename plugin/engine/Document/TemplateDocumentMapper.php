<?php

declare(strict_types=1);

namespace NCanvas\Engine\Document;

use NCanvas\Engine\Support\IdGenerator;

/**
 * Converts legacy template block definitions into Document Engine trees.
 *
 * Template blocks have the format: {type: string, content: array, variant?: string}
 * This mapper produces valid DocumentNode trees that the renderer can handle.
 */
final class TemplateDocumentMapper
{
    public function __construct(
        private readonly IdGenerator $ids,
    ) {
    }

    /**
     * Build a complete PageDocument from a template page definition.
     *
     * @param array<string, mixed> $pageDef {title, slug, blocks: [{type, content, variant?}]}
     */
    public function mapPage(array $pageDef): PageDocument
    {
        $rootId = $this->ids->generate('doc');
        $sections = [];

        $blocks = is_array($pageDef['blocks'] ?? null) ? $pageDef['blocks'] : [];
        foreach ($blocks as $block) {
            $sectionNode = $this->mapBlock($block);
            if ($sectionNode !== null) {
                $sections[] = $sectionNode;
            }
        }

        $root = new DocumentNode(
            id: $rootId,
            type: 'page',
            name: null,
            children: $sections,
            props: [],
            styles: [],
            responsiveStyles: [],
            visibility: ['desktop' => true, 'tablet' => true, 'mobile' => true],
            bindings: [],
            metadata: ['role' => 'root'],
        );

        return PageDocument::fromRoot($root);
    }

    /**
     * Map a single template block to a section DocumentNode tree.
     */
    private function mapBlock(array $block): ?DocumentNode
    {
        $type = (string) ($block['type'] ?? '');
        $content = is_array($block['content'] ?? null) ? $block['content'] : [];
        $variant = (string) ($block['variant'] ?? '');

        return match ($type) {
            'hero' => $this->mapHero($content, $variant),
            'feature-grid', 'features' => $this->mapFeatureGrid($content),
            'cta' => $this->mapCta($content),
            'paragraph', 'text' => $this->mapParagraph($content),
            'contact-section', 'contact' => $this->mapContact($content),
            'stats' => $this->mapStats($content),
            'gallery' => $this->mapGallery($content),
            'testimonials' => $this->mapTestimonials($content),
            'pricing' => $this->mapPricing($content),
            'faq' => $this->mapFaq($content),
            'logo-cloud', 'logos' => $this->mapLogoCloud($content),
            'team' => $this->mapTeam($content),
            default => $this->mapGenericBlock($type, $content),
        };
    }

    private function section(DocumentNode ...$children): DocumentNode
    {
        return new DocumentNode(
            id: $this->ids->generate('doc'),
            type: 'section',
            name: null,
            children: $children,
            props: [],
            styles: ['padding_top' => '64px', 'padding_bottom' => '64px', 'background_color' => '#ffffff'],
            responsiveStyles: [],
            visibility: ['desktop' => true, 'tablet' => true, 'mobile' => true],
            bindings: [],
            metadata: [],
        );
    }

    private function container(DocumentNode ...$children): DocumentNode
    {
        return new DocumentNode(
            id: $this->ids->generate('doc'),
            type: 'container',
            name: null,
            children: $children,
            props: [],
            styles: ['max_width' => '1120px', 'margin_left' => 'auto', 'margin_right' => 'auto', 'padding_left' => '24px', 'padding_right' => '24px'],
            responsiveStyles: [],
            visibility: ['desktop' => true, 'tablet' => true, 'mobile' => true],
            bindings: [],
            metadata: [],
        );
    }

    private function heading(string $text, int $level = 2): DocumentNode
    {
        return new DocumentNode(
            id: $this->ids->generate('doc'),
            type: 'heading',
            name: null,
            children: [],
            props: ['text' => $text, 'level' => $level],
            styles: [],
            responsiveStyles: [],
            visibility: ['desktop' => true, 'tablet' => true, 'mobile' => true],
            bindings: [],
            metadata: [],
        );
    }

    private function text(string $content): DocumentNode
    {
        return new DocumentNode(
            id: $this->ids->generate('doc'),
            type: 'text',
            name: null,
            children: [],
            props: ['text' => $content],
            styles: [],
            responsiveStyles: [],
            visibility: ['desktop' => true, 'tablet' => true, 'mobile' => true],
            bindings: [],
            metadata: [],
        );
    }

    private function button(string $label, string $url = '#', string $variant = 'primary'): DocumentNode
    {
        return new DocumentNode(
            id: $this->ids->generate('doc'),
            type: 'button',
            name: null,
            children: [],
            props: ['text' => $label, 'url' => $url, 'variant' => $variant],
            styles: [],
            responsiveStyles: [],
            visibility: ['desktop' => true, 'tablet' => true, 'mobile' => true],
            bindings: [],
            metadata: [],
        );
    }

    private function image(string $src = '', string $alt = ''): DocumentNode
    {
        return new DocumentNode(
            id: $this->ids->generate('doc'),
            type: 'image',
            name: null,
            children: [],
            props: ['src' => $src, 'alt' => $alt, 'fit' => 'cover'],
            styles: [],
            responsiveStyles: [],
            visibility: ['desktop' => true, 'tablet' => true, 'mobile' => true],
            bindings: [],
            metadata: [],
        );
    }

    private function stack(array $children, string $direction = 'column', string $gap = '16px'): DocumentNode
    {
        return new DocumentNode(
            id: $this->ids->generate('doc'),
            type: 'stack',
            name: null,
            children: $children,
            props: ['direction' => $direction, 'gap' => $gap, 'align' => 'stretch'],
            styles: ['display' => 'flex'],
            responsiveStyles: [],
            visibility: ['desktop' => true, 'tablet' => true, 'mobile' => true],
            bindings: [],
            metadata: [],
        );
    }

    private function grid(array $children, int $columns = 3, string $gap = '24px'): DocumentNode
    {
        return new DocumentNode(
            id: $this->ids->generate('doc'),
            type: 'grid',
            name: null,
            children: $children,
            props: ['columns' => $columns, 'gap' => $gap],
            styles: ['display' => 'grid'],
            responsiveStyles: [],
            visibility: ['desktop' => true, 'tablet' => true, 'mobile' => true],
            bindings: [],
            metadata: [],
        );
    }

    // ── Block mappers ──────────────────────────────────────────

    private function mapHero(array $content, string $variant): DocumentNode
    {
        $title = (string) ($content['title'] ?? 'Welcome');
        $subtitle = (string) ($content['subtitle'] ?? '');
        $buttonText = (string) ($content['button_text'] ?? '');
        $buttonUrl = (string) ($content['button_url'] ?? '#');

        $children = [];
        $children[] = $this->heading($title, 1);
        if ($subtitle !== '') {
            $children[] = $this->text($subtitle);
        }
        if ($buttonText !== '') {
            $children[] = $this->button($buttonText, $buttonUrl);
        }

        return $this->section(
            $this->container(
                $this->stack($children, 'column', '16px'),
            ),
        );
    }

    private function mapFeatureGrid(array $content): DocumentNode
    {
        $title = (string) ($content['title'] ?? '');
        $columns = (int) ($content['columns'] ?? 3);
        $features = is_array($content['features'] ?? null) ? $content['features'] : [];

        $cards = [];
        foreach ($features as $feature) {
            $featureTitle = (string) ($feature['title'] ?? '');
            $featureDesc = (string) ($feature['description'] ?? '');
            $cardChildren = [];
            if ($featureTitle !== '') {
                $cardChildren[] = $this->heading($featureTitle, 3);
            }
            if ($featureDesc !== '') {
                $cardChildren[] = $this->text($featureDesc);
            }
            $cards[] = new DocumentNode(
                id: $this->ids->generate('doc'),
                type: 'card',
                name: null,
                children: $cardChildren,
                props: [],
                styles: ['background_color' => '#ffffff', 'border_radius' => '12px', 'padding' => '24px'],
                responsiveStyles: [],
                visibility: ['desktop' => true, 'tablet' => true, 'mobile' => true],
                bindings: [],
                metadata: [],
            );
        }

        $innerChildren = [];
        if ($title !== '') {
            $innerChildren[] = $this->heading($title, 2);
        }
        $innerChildren[] = $this->grid($cards, $columns);

        return $this->section(
            $this->container(
                $this->stack($innerChildren, 'column', '32px'),
            ),
        );
    }

    private function mapCta(array $content): DocumentNode
    {
        $heading = (string) ($content['title'] ?? $content['heading'] ?? 'Ready to get started?');
        $subheading = (string) ($content['subtitle'] ?? $content['subheading'] ?? '');
        $buttonText = (string) ($content['button_text'] ?? 'Get started');
        $buttonUrl = (string) ($content['button_url'] ?? '#');

        return new DocumentNode(
            id: $this->ids->generate('doc'),
            type: 'cta',
            name: null,
            children: [],
            props: ['heading' => $heading, 'subheading' => $subheading, 'button_text' => $buttonText, 'button_url' => $buttonUrl],
            styles: ['background_color' => '#2563eb', 'border_radius' => '12px', 'padding' => '48px'],
            responsiveStyles: [],
            visibility: ['desktop' => true, 'tablet' => true, 'mobile' => true],
            bindings: [],
            metadata: [],
        );
    }

    private function mapParagraph(array $content): DocumentNode
    {
        $text = (string) ($content['text'] ?? '');
        return $this->section(
            $this->container(
                $this->text($text),
            ),
        );
    }

    private function mapContact(array $content): DocumentNode
    {
        $title = (string) ($content['title'] ?? 'Contact Us');
        $subtitle = (string) ($content['subtitle'] ?? '');
        $email = (string) ($content['email'] ?? '');
        $phone = (string) ($content['phone'] ?? '');
        $address = (string) ($content['address'] ?? '');

        $children = [];
        $children[] = $this->heading($title, 2);
        if ($subtitle !== '') {
            $children[] = $this->text($subtitle);
        }

        // Contact info lines
        $infoParts = [];
        if ($email !== '') $infoParts[] = 'Email: ' . $email;
        if ($phone !== '') $infoParts[] = 'Phone: ' . $phone;
        if ($address !== '') $infoParts[] = 'Address: ' . $address;
        if ($infoParts !== []) {
            $children[] = $this->text(implode(' | ', $infoParts));
        }

        // An unbound form element: the author picks which managed form it renders.
        // Seeding a specific form here would invent a domain type that may not
        // exist in the workspace.
        $children[] = new DocumentNode(
            id: $this->ids->generate('doc'),
            type: 'element',
            name: 'Form',
            children: [],
            props: ['tag' => 'form', 'text' => '', 'attributes' => [], 'form_id' => ''],
            styles: [],
            responsiveStyles: [],
            visibility: ['desktop' => true, 'tablet' => true, 'mobile' => true],
            bindings: [],
            metadata: [],
        );

        return $this->section(
            $this->container(
                $this->stack($children, 'column', '24px'),
            ),
        );
    }

    private function mapStats(array $content): DocumentNode
    {
        $items = is_array($content['items'] ?? null) ? $content['items'] : [];
        $cleanItems = [];
        foreach ($items as $item) {
            $cleanItems[] = [
                'value' => (string) ($item['value'] ?? ''),
                'label' => (string) ($item['label'] ?? ''),
            ];
        }

        return new DocumentNode(
            id: $this->ids->generate('doc'),
            type: 'stats',
            name: null,
            children: [],
            props: ['items' => $cleanItems],
            styles: ['display' => 'grid', 'text_align' => 'center', 'padding' => '48px 24px'],
            responsiveStyles: [],
            visibility: ['desktop' => true, 'tablet' => true, 'mobile' => true],
            bindings: [],
            metadata: [],
        );
    }

    private function mapGallery(array $content): DocumentNode
    {
        $columns = (int) ($content['columns'] ?? 3);
        $images = is_array($content['images'] ?? null) ? $content['images'] : [];

        $imageNodes = [];
        foreach ($images as $img) {
            $src = is_array($img) ? (string) ($img['src'] ?? '') : (string) $img;
            $alt = is_array($img) ? (string) ($img['alt'] ?? '') : '';
            $imageNodes[] = $this->image($src, $alt);
        }

        // If no images, create placeholders
        if ($imageNodes === []) {
            for ($i = 0; $i < $columns; $i++) {
                $imageNodes[] = $this->image('', 'Gallery image ' . ($i + 1));
            }
        }

        return $this->section(
            $this->container(
                $this->grid($imageNodes, $columns),
            ),
        );
    }

    private function mapTestimonials(array $content): DocumentNode
    {
        $items = is_array($content['testimonials'] ?? null)
            ? $content['testimonials']
            : (is_array($content['items'] ?? null) ? $content['items'] : []);
        $testimonialNodes = [];
        foreach ($items as $item) {
            $testimonialNodes[] = new DocumentNode(
                id: $this->ids->generate('doc'),
                type: 'testimonial',
                name: null,
                children: [],
                props: [
                    'quote' => (string) ($item['quote'] ?? $item['text'] ?? ''),
                    'author' => (string) ($item['author'] ?? $item['name'] ?? ''),
                    'role' => (string) ($item['role'] ?? $item['title'] ?? ''),
                    'avatar' => (string) ($item['avatar'] ?? ''),
                ],
                styles: ['background_color' => '#f9fafb', 'border_radius' => '12px', 'padding' => '32px'],
                responsiveStyles: [],
                visibility: ['desktop' => true, 'tablet' => true, 'mobile' => true],
                bindings: [],
                metadata: [],
            );
        }

        if ($testimonialNodes === []) {
            $testimonialNodes[] = new DocumentNode(
                id: $this->ids->generate('doc'),
                type: 'testimonial',
                name: null,
                children: [],
                props: ['quote' => 'Great product!', 'author' => 'Jane Doe', 'role' => 'CEO', 'avatar' => ''],
                styles: ['background_color' => '#f9fafb', 'border_radius' => '12px', 'padding' => '32px'],
                responsiveStyles: [],
                visibility: ['desktop' => true, 'tablet' => true, 'mobile' => true],
                bindings: [],
                metadata: [],
            );
        }

        $columns = min(count($testimonialNodes), 3);
        return $this->section(
            $this->container(
                $this->grid($testimonialNodes, $columns),
            ),
        );
    }

    private function mapPricing(array $content): DocumentNode
    {
        $plans = is_array($content['plans'] ?? null) ? $content['plans'] : [$content];
        $pricingNodes = [];
        foreach ($plans as $plan) {
            $features = is_array($plan['features'] ?? null) ? $plan['features'] : [];
            $cleanFeatures = array_map(static function (mixed $f): string {
                if (is_array($f)) {
                    return (string) ($f['text'] ?? $f['label'] ?? $f['description'] ?? implode(', ', array_values($f)));
                }
                return (string) $f;
            }, $features);
            $pricingNodes[] = new DocumentNode(
                id: $this->ids->generate('doc'),
                type: 'pricing',
                name: null,
                children: [],
                props: [
                    'plan' => (string) ($plan['plan'] ?? $plan['name'] ?? 'Pro'),
                    'price' => (string) ($plan['price'] ?? '$49'),
                    'period' => (string) ($plan['period'] ?? '/month'),
                    'features' => $cleanFeatures,
                    'highlighted' => (bool) ($plan['highlighted'] ?? false),
                    'button_text' => (string) ($plan['button_text'] ?? 'Get started'),
                    'button_url' => (string) ($plan['button_url'] ?? '#'),
                ],
                styles: ['background_color' => '#ffffff', 'border_radius' => '12px', 'padding' => '32px', 'border' => '1px solid #e5e7eb'],
                responsiveStyles: [],
                visibility: ['desktop' => true, 'tablet' => true, 'mobile' => true],
                bindings: [],
                metadata: [],
            );
        }

        $columns = min(count($pricingNodes), 3);
        return $this->section(
            $this->container(
                $this->grid($pricingNodes, $columns),
            ),
        );
    }

    private function mapFaq(array $content): DocumentNode
    {
        $items = is_array($content['items'] ?? null) ? $content['items'] : [];
        $faqNodes = [];
        foreach ($items as $item) {
            $question = (string) ($item['question'] ?? '');
            $answer = (string) ($item['answer'] ?? '');
            $children = $answer !== '' ? [$this->text($answer)] : [];
            $faqNodes[] = new DocumentNode(
                id: $this->ids->generate('doc'),
                type: 'faq',
                name: null,
                children: $children,
                props: ['question' => $question, 'open' => false],
                styles: [],
                responsiveStyles: [],
                visibility: ['desktop' => true, 'tablet' => true, 'mobile' => true],
                bindings: [],
                metadata: [],
            );
        }

        if ($faqNodes === []) {
            $faqNodes[] = new DocumentNode(
                id: $this->ids->generate('doc'),
                type: 'faq',
                name: null,
                children: [$this->text('Answer to this question.')],
                props: ['question' => 'Frequently asked question?', 'open' => false],
                styles: [],
                responsiveStyles: [],
                visibility: ['desktop' => true, 'tablet' => true, 'mobile' => true],
                bindings: [],
                metadata: [],
            );
        }

        return $this->section(
            $this->container(
                $this->stack($faqNodes, 'column', '8px'),
            ),
        );
    }

    private function mapLogoCloud(array $content): DocumentNode
    {
        $heading = (string) ($content['heading'] ?? $content['title'] ?? '');
        $logos = is_array($content['logos'] ?? null) ? $content['logos'] : [];
        $cleanLogos = [];
        foreach ($logos as $logo) {
            $cleanLogos[] = [
                'src' => is_array($logo) ? (string) ($logo['src'] ?? '') : '',
                'alt' => is_array($logo) ? (string) ($logo['alt'] ?? '') : (string) $logo,
            ];
        }

        return new DocumentNode(
            id: $this->ids->generate('doc'),
            type: 'logo-cloud',
            name: null,
            children: [],
            props: ['logos' => $cleanLogos, 'heading' => $heading],
            styles: ['display' => 'flex', 'flex_wrap' => 'wrap', 'align_items' => 'center', 'justify_content' => 'center', 'gap' => '32px', 'padding' => '48px 24px'],
            responsiveStyles: [],
            visibility: ['desktop' => true, 'tablet' => true, 'mobile' => true],
            bindings: [],
            metadata: [],
        );
    }

    private function mapTeam(array $content): DocumentNode
    {
        $members = is_array($content['members'] ?? null) ? $content['members'] : [];
        $memberNodes = [];
        foreach ($members as $member) {
            $memberChildren = [];
            $avatar = (string) ($member['avatar'] ?? '');
            $memberChildren[] = $this->image($avatar, (string) ($member['name'] ?? ''));
            $memberChildren[] = $this->heading((string) ($member['name'] ?? ''), 3);
            $role = (string) ($member['role'] ?? $member['title'] ?? '');
            if ($role !== '') {
                $memberChildren[] = $this->text($role);
            }
            $memberNodes[] = new DocumentNode(
                id: $this->ids->generate('doc'),
                type: 'card',
                name: null,
                children: $memberChildren,
                props: [],
                styles: ['background_color' => '#ffffff', 'border_radius' => '12px', 'padding' => '24px'],
                responsiveStyles: [],
                visibility: ['desktop' => true, 'tablet' => true, 'mobile' => true],
                bindings: [],
                metadata: [],
            );
        }

        $columns = min(max(count($memberNodes), 1), 4);
        return $this->section(
            $this->container(
                $this->grid($memberNodes, $columns),
            ),
        );
    }

    private function mapGenericBlock(string $type, array $content): DocumentNode
    {
        $children = [];
        $title = (string) ($content['title'] ?? $content['heading'] ?? '');
        if ($title !== '') {
            $children[] = $this->heading($title);
        }
        $text = (string) ($content['text'] ?? $content['description'] ?? '');
        if ($text !== '') {
            $children[] = $this->text($text);
        }

        return $this->section(
            $this->container(
                $this->stack($children, 'column', '16px'),
            ),
        );
    }
}
