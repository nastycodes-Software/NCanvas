<?php

declare(strict_types=1);

namespace NCanvas\Engine\Document;

/**
 * Canonical authoring policy for native HTML elements and attributes.
 *
 * Document/head metadata, executable content, obsolete elements and elements
 * without useful visual authoring semantics are intentionally absent.
 */
final class HtmlElementCatalog
{
    /** @var array<string, list<string>> */
    private const CATEGORIES = [
        'structure' => ['main', 'section', 'article', 'aside', 'header', 'footer', 'nav', 'search', 'address', 'hgroup', 'div', 'span', 'hr'],
        'typography' => ['h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'p', 'blockquote', 'pre', 'code', 'q', 'cite', 'em', 'strong', 'small', 's', 'mark', 'abbr', 'dfn', 'data', 'time', 'var', 'samp', 'kbd', 'sub', 'sup', 'i', 'b', 'u', 'bdi', 'bdo', 'ruby', 'rt', 'rp', 'ins', 'del', 'br', 'wbr'],
        'lists' => ['ul', 'ol', 'li', 'dl', 'dt', 'dd', 'menu'],
        'media' => ['figure', 'figcaption', 'picture', 'img', 'audio', 'video', 'source', 'track', 'map', 'area', 'canvas'],
        'interactive' => ['a', 'button', 'details', 'summary', 'dialog'],
        'forms' => ['form', 'label', 'input', 'textarea', 'select', 'option', 'optgroup', 'datalist', 'fieldset', 'legend', 'output', 'progress', 'meter'],
        'tables' => ['table', 'caption', 'colgroup', 'col', 'thead', 'tbody', 'tfoot', 'tr', 'th', 'td'],
        'embedded' => ['iframe'],
        // Inline SVG, so a Component can author technical illustrations —
        // diagrams, connectors, gradients — instead of embedding a bitmap.
        // Tag and attribute names are stored lowercase like every other
        // element; the HTML parser restores the mixed-case SVG spellings
        // (`linearGradient`, `viewBox`) on its own.
        'graphics' => ['svg', 'g', 'defs', 'symbol', 'use', 'path', 'circle', 'ellipse', 'rect', 'line', 'polyline', 'polygon', 'text', 'tspan', 'lineargradient', 'radialgradient', 'stop', 'mask', 'clippath', 'pattern', 'marker', 'desc'],
    ];

    /** @var list<string> Presentation and geometry attributes shared by every graphics element. */
    private const GRAPHICS_ATTRIBUTES = [
        'xmlns', 'viewbox', 'preserveaspectratio', 'width', 'height', 'x', 'y', 'x1', 'y1', 'x2', 'y2', 'cx', 'cy', 'r', 'rx', 'ry', 'fx', 'fy',
        'd', 'points', 'pathlength', 'href', 'offset',
        'fill', 'fill-opacity', 'fill-rule', 'stroke', 'stroke-width', 'stroke-linecap', 'stroke-linejoin', 'stroke-dasharray', 'stroke-dashoffset', 'stroke-opacity', 'stroke-miterlimit',
        'opacity', 'transform', 'transform-origin', 'vector-effect', 'shape-rendering', 'paint-order',
        'text-anchor', 'dominant-baseline', 'font-size', 'font-family', 'font-weight', 'letter-spacing', 'dx', 'dy', 'textlength', 'lengthadjust',
        'stop-color', 'stop-opacity', 'gradientunits', 'gradienttransform', 'spreadmethod',
        'maskunits', 'maskcontentunits', 'clippathunits', 'clip-rule', 'patternunits', 'patterncontentunits', 'patterntransform',
        'markerwidth', 'markerheight', 'refx', 'refy', 'orient', 'marker-start', 'marker-mid', 'marker-end',
        'mask', 'clip-path', 'filter', 'focusable',
    ];

    /** @var list<string> */
    private const VOID_TAGS = ['area', 'br', 'col', 'embed', 'hr', 'img', 'input', 'link', 'meta', 'source', 'track', 'wbr'];

    /** @var list<string> */
    private const GLOBAL_ATTRIBUTES = ['id', 'title', 'lang', 'dir', 'hidden', 'tabindex', 'role', 'inert', 'contenteditable', 'spellcheck', 'translate', 'draggable'];

    /** @var array<string, list<string>> */
    private const TAG_ATTRIBUTES = [
        'a' => ['href', 'target', 'rel', 'download', 'hreflang', 'type', 'referrerpolicy'],
        'area' => ['alt', 'coords', 'shape', 'href', 'target', 'rel', 'download', 'referrerpolicy'],
        'audio' => ['src', 'crossorigin', 'preload', 'autoplay', 'loop', 'muted', 'controls'],
        'blockquote' => ['cite'], 'q' => ['cite'], 'del' => ['cite', 'datetime'], 'ins' => ['cite', 'datetime'],
        'button' => ['type', 'name', 'value', 'disabled', 'form', 'formaction', 'formmethod', 'formtarget', 'aria-label'],
        'canvas' => ['width', 'height'], 'col' => ['span'], 'colgroup' => ['span'],
        'data' => ['value'], 'details' => ['open', 'name'], 'dialog' => ['open'], 'fieldset' => ['disabled', 'form', 'name'],
        'form' => ['action', 'method', 'enctype', 'name', 'novalidate', 'target', 'autocomplete'],
        'iframe' => ['src', 'name', 'title', 'width', 'height', 'loading', 'sandbox', 'allow', 'allowfullscreen', 'referrerpolicy'],
        'img' => ['src', 'alt', 'width', 'height', 'srcset', 'sizes', 'crossorigin', 'usemap', 'ismap', 'loading', 'decoding', 'referrerpolicy', 'fetchpriority'],
        'input' => ['type', 'name', 'value', 'placeholder', 'required', 'disabled', 'readonly', 'checked', 'multiple', 'min', 'max', 'step', 'minlength', 'maxlength', 'pattern', 'accept', 'autocomplete', 'autofocus', 'list', 'form', 'inputmode', 'aria-label'],
        'label' => ['for'], 'li' => ['value'], 'map' => ['name'], 'meter' => ['value', 'min', 'max', 'low', 'high', 'optimum'],
        'ol' => ['reversed', 'start', 'type'], 'optgroup' => ['disabled', 'label'], 'option' => ['disabled', 'label', 'selected', 'value'],
        'output' => ['for', 'form', 'name'], 'progress' => ['value', 'max'], 'select' => ['name', 'required', 'disabled', 'multiple', 'size', 'autocomplete', 'autofocus', 'form', 'aria-label'],
        'source' => ['type', 'src', 'srcset', 'sizes', 'media', 'width', 'height'],
        'td' => ['colspan', 'rowspan', 'headers'], 'textarea' => ['name', 'placeholder', 'required', 'disabled', 'readonly', 'rows', 'cols', 'minlength', 'maxlength', 'autocomplete', 'autofocus', 'form', 'wrap', 'aria-label'],
        'th' => ['colspan', 'rowspan', 'headers', 'scope', 'abbr'], 'time' => ['datetime'],
        'track' => ['default', 'kind', 'label', 'src', 'srclang'],
        'video' => ['src', 'crossorigin', 'poster', 'preload', 'autoplay', 'playsinline', 'loop', 'muted', 'controls', 'width', 'height'],
    ];

    /** @var list<string> */
    private const URL_ATTRIBUTES = ['action', 'cite', 'formaction', 'href', 'poster', 'src'];

    /** @var list<string> */
    private const BOOLEAN_ATTRIBUTES = ['allowfullscreen', 'autofocus', 'autoplay', 'checked', 'controls', 'default', 'disabled', 'download', 'hidden', 'inert', 'ismap', 'loop', 'multiple', 'muted', 'novalidate', 'open', 'playsinline', 'readonly', 'required', 'reversed', 'selected'];

    /** @return list<array<string, mixed>> */
    public static function catalog(): array
    {
        $result = [];
        foreach (self::CATEGORIES as $category => $tags) {
            foreach ($tags as $tag) {
                $result[] = [
                    'tag' => $tag,
                    'label' => self::label($tag),
                    'category' => $category,
                    'void' => self::isVoid($tag),
                    'default_props' => self::defaults($tag),
                    'attributes' => self::attributesFor($tag),
                    'boolean_attributes' => array_values(array_intersect(self::attributesFor($tag), self::BOOLEAN_ATTRIBUTES)),
                    'required_parent_tags' => self::requiredParentTags($tag),
                    'default_children' => $tag === 'details'
                        ? [['tag' => 'summary', 'text' => 'Details', 'attributes' => []]]
                        : [],
                    'palette_rank' => self::paletteRank($tag),
                    'suggested_child_tags' => self::suggestedChildTags($tag),
                    'allowed_child_tags' => self::allowedChildTags($tag),
                    'behavior' => self::behavior($tag),
                ];
            }
        }

        return $result;
    }

    /**
     * Native behavioural capability of an element, if it has one.
     *
     * A `form` element can be bound to a managed NCanvas Form through its
     * `form_id` prop: the element stays an ordinary authored element, while the
     * Form owns the fields, steps, validation, logic and submissions. This is how
     * a Component renders a managed form without any parallel content model.
     *
     * A `nav` element works the same way against Navigation through its `menu`
     * prop, which names a website menu by identifier. The element stays
     * authored and styleable; the items, their labels, their order and their
     * destinations stay owned by Navigation, so one menu edit reaches every page
     * that shows it and a renamed page never leaves a dead link behind.
     */
    public static function behavior(string $tag): ?string
    {
        return match (strtolower($tag)) {
            'form' => self::BEHAVIOR_MANAGED_FORM,
            'nav' => self::BEHAVIOR_SITE_MENU,
            default => null,
        };
    }

    public const BEHAVIOR_MANAGED_FORM = 'managed_form';

    public const BEHAVIOR_SITE_MENU = 'site_menu';

    /** The prop that carries a managed form reference on a `form` element. */
    public const MANAGED_FORM_PROP = 'form_id';

    /** The prop that names the website menu a `nav` element renders. */
    public const SITE_MENU_PROP = 'menu';

    public static function supports(string $tag): bool
    {
        $tag = strtolower(trim($tag));
        foreach (self::CATEGORIES as $tags) {
            if (in_array($tag, $tags, true)) {
                return true;
            }
        }
        return false;
    }

    public static function isVoid(string $tag): bool
    {
        return in_array(strtolower($tag), self::VOID_TAGS, true);
    }

    /** @return list<string> */
    public static function attributesFor(string $tag): array
    {
        $tag = strtolower($tag);
        $specific = self::isGraphics($tag) ? self::GRAPHICS_ATTRIBUTES : (self::TAG_ATTRIBUTES[$tag] ?? []);

        return array_values(array_unique([...self::GLOBAL_ATTRIBUTES, ...$specific]));
    }

    /** Whether the tag is an inline SVG element. */
    public static function isGraphics(string $tag): bool
    {
        return in_array(strtolower($tag), self::CATEGORIES['graphics'], true);
    }

    public static function allowsAttribute(string $tag, string $name): bool
    {
        $name = strtolower(trim($name));
        if ($name === '' || $name === 'class' || $name === 'style' || str_starts_with($name, 'on')) {
            return false;
        }
        if (str_starts_with($name, self::BOUND_ATTRIBUTE_PREFIX)) {
            return self::isBindableAttribute(substr($name, strlen(self::BOUND_ATTRIBUTE_PREFIX)));
        }
        if (preg_match('/^(aria|data)-[a-z0-9_.:-]+$/', $name) === 1) {
            return true;
        }
        if (self::isBehaviourAttribute($name)) {
            return true;
        }
        return in_array($name, self::attributesFor($tag), true);
    }

    /** The storefront runtime's attribute binding: `data-nc-attr-<name>="path"` sets `<name>` from data. */
    public const BOUND_ATTRIBUTE_PREFIX = 'data-nc-attr-';

    /**
     * Attributes scripts may set from bound
     * data. The binding writes shop data — product names, URLs — into the
     * page, so it is an allow-list: never an event handler, `style`,
     * `srcdoc` or a form target. The runtime keeps the same list.
     */
    public static function isBindableAttribute(string $name): bool
    {
        $name = strtolower(trim($name));
        if (in_array($name, ['href', 'src', 'alt', 'title', 'value', 'datetime', 'width', 'height', 'disabled', 'checked', 'selected', 'hidden'], true)) {
            return true;
        }

        return preg_match('/^(aria-[a-z0-9_.:-]+|data-nc-shop-[a-z0-9_.:-]+)$/', $name) === 1;
    }

    /**
     * Attributes a component runtime binds behaviour to.
     *
     * Most runtimes hook `data-*`, which is already allowed. This covers the
     * few bare names that are part of a supported runtime's public API — today
     * the datepicker family, which Flowbite initialises from `[datepicker]`
     * rather than a data attribute. The set is explicit rather than open so an
     * arbitrary attribute still cannot be authored onto an element.
     */
    public static function isBehaviourAttribute(string $name): bool
    {
        return preg_match('/^(?:inline-)?datepicker(?:-[a-z0-9-]+)?$/', $name) === 1
            || preg_match('/^date-rangepicker(?:-[a-z0-9-]+)?$/', $name) === 1;
    }

    public static function isUrlAttribute(string $name): bool
    {
        return in_array(strtolower($name), self::URL_ATTRIBUTES, true);
    }

    public static function isBooleanAttribute(string $name): bool
    {
        return in_array(strtolower($name), self::BOOLEAN_ATTRIBUTES, true);
    }

    /** @return list<string>|null null means no tag-specific parent restriction */
    public static function requiredParentTags(string $tag): ?array
    {
        return match (strtolower($tag)) {
            'li' => ['ul', 'ol', 'menu'], 'dt', 'dd' => ['dl', 'div'], 'figcaption' => ['figure'],
            'summary' => ['details'], 'legend' => ['fieldset'], 'caption', 'colgroup', 'thead', 'tbody', 'tfoot' => ['table'],
            'col' => ['colgroup'], 'tr' => ['table', 'thead', 'tbody', 'tfoot'], 'th', 'td' => ['tr'],
            'option' => ['select', 'datalist', 'optgroup'], 'optgroup' => ['select'],
            'source' => ['picture', 'audio', 'video'], 'track' => ['audio', 'video'], 'area' => ['map'],
            'stop' => ['lineargradient', 'radialgradient'], 'tspan' => ['text', 'tspan'],
            default => null,
        };
    }

    /**
     * Elements whose content model is text and inline markup only.
     *
     * A heading, a paragraph or a label that contains a section produces invalid
     * markup and unpredictable rendering, so the editor refuses the nesting
     * rather than letting an author build something a browser will re-parse.
     *
     * @var list<string>
     */
    private const PHRASING_CONTENT = [
        'a', 'abbr', 'b', 'bdi', 'bdo', 'br', 'cite', 'code', 'data', 'del', 'dfn', 'em', 'i',
        'ins', 'kbd', 'mark', 'q', 's', 'samp', 'small', 'span', 'strong', 'sub', 'sup', 'time',
        'u', 'var', 'wbr', 'img', 'picture', 'button', 'input', 'select', 'textarea', 'label',
        'output', 'progress', 'meter', 'ruby', 'canvas', 'svg',
    ];

    /** @var list<string> Elements that may only contain phrasing content. */
    private const PHRASING_ONLY_PARENTS = [
        'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'p', 'label', 'summary', 'legend', 'caption',
        'dt', 'pre', 'em', 'strong', 'small', 's', 'cite', 'q', 'abbr', 'code', 'samp', 'kbd',
        'var', 'sub', 'sup', 'b', 'i', 'u', 'mark', 'time', 'data', 'dfn', 'bdi', 'bdo', 'button',
    ];

    /** @return list<string>|null */
    public static function allowedChildTags(string $tag): ?array
    {
        $tag = strtolower($tag);

        return match ($tag) {
            'ul', 'ol', 'menu' => ['li'], 'dl' => ['dt', 'dd', 'div'],
            'table' => ['caption', 'colgroup', 'thead', 'tbody', 'tfoot', 'tr'],
            'thead', 'tbody', 'tfoot' => ['tr'], 'tr' => ['th', 'td'], 'colgroup' => ['col'],
            'select' => ['option', 'optgroup'], 'optgroup' => ['option'], 'picture' => ['source', 'img'],
            default => in_array($tag, self::PHRASING_ONLY_PARENTS, true) ? self::phrasingChildren($tag) : null,
        };
    }

    /** @return list<string> */
    private static function phrasingChildren(string $tag): array
    {
        // An interactive element must not nest another one.
        $excluded = in_array($tag, ['button', 'label'], true)
            ? ['a', 'button', 'input', 'select', 'textarea', 'label']
            : [];

        return array_values(array_filter(
            self::PHRASING_CONTENT,
            static fn (string $child): bool => $child !== $tag && !in_array($child, $excluded, true),
        ));
    }

    /** @return list<string> */
    private static function suggestedChildTags(string $tag): array
    {
        return match ($tag) {
            'ul', 'ol', 'menu' => ['li'], 'dl' => ['dt', 'dd'],
            'table' => ['caption', 'thead', 'tbody', 'tfoot', 'tr'], 'thead', 'tbody', 'tfoot' => ['tr'], 'tr' => ['th', 'td'],
            'select' => ['option', 'optgroup'], 'optgroup' => ['option'], 'picture' => ['source', 'img'],
            'details' => ['summary'], 'figure' => ['figcaption'], 'fieldset' => ['legend'], 'audio', 'video' => ['source', 'track'],
            'svg' => ['path', 'g', 'circle', 'rect', 'line', 'text', 'defs'], 'g' => ['path', 'circle', 'rect', 'line', 'text'],
            'defs' => ['lineargradient', 'radialgradient', 'mask', 'clippath', 'pattern', 'marker'],
            'lineargradient', 'radialgradient' => ['stop'], 'text' => ['tspan'],
            default => [],
        };
    }

    private static function paletteRank(string $tag): ?int
    {
        $common = ['section', 'article', 'header', 'footer', 'nav', 'main', 'aside', 'div', 'span', 'h1', 'h2', 'h3', 'p', 'blockquote', 'pre', 'code', 'strong', 'em', 'a', 'button', 'img', 'figure', 'ul', 'ol', 'details', 'form', 'label', 'input', 'textarea', 'select', 'table', 'iframe'];
        $rank = array_search($tag, $common, true);
        return $rank === false ? null : $rank + 1;
    }

    /** @return array<string, mixed> */
    private static function defaults(string $tag): array
    {
        $text = match ($tag) {
            'h1' => 'Page heading', 'h2', 'h3', 'h4', 'h5', 'h6' => 'Heading',
            'p' => 'Write your content here.', 'a' => 'Link', 'button' => 'Button',
            'summary' => 'Summary', 'label' => 'Label', 'option' => 'Option',
            'figcaption' => 'Figure caption', 'blockquote' => 'Quotation', 'li' => 'List item',
            default => '',
        };
        $attributes = match ($tag) {
            'a' => ['href' => '/', 'target' => '_self'],
            'button' => ['type' => 'button'],
            'img' => ['src' => '', 'alt' => '', 'loading' => 'lazy', 'decoding' => 'async'],
            'video', 'audio' => ['src' => '', 'controls' => true, 'preload' => 'metadata'],
            'input' => ['type' => 'text', 'name' => '', 'placeholder' => '', 'aria-label' => ''],
            'textarea' => ['name' => '', 'rows' => 4, 'placeholder' => '', 'aria-label' => ''],
            'select' => ['name' => '', 'aria-label' => ''],
            'form' => ['method' => 'post'],
            'iframe' => ['src' => '', 'title' => 'Embedded content', 'loading' => 'lazy', 'sandbox' => 'allow-scripts allow-same-origin', 'referrerpolicy' => 'strict-origin-when-cross-origin'],
            'details' => ['open' => false], 'ol' => ['start' => 1],
            'progress' => ['value' => 0, 'max' => 100], 'meter' => ['value' => 0, 'min' => 0, 'max' => 100],
            'svg' => ['xmlns' => 'http://www.w3.org/2000/svg', 'viewbox' => '0 0 100 100', 'fill' => 'none', 'aria-hidden' => 'true'],
            'path' => ['d' => 'M10 50 L90 50', 'stroke' => 'currentColor', 'stroke-width' => '1.5'],
            'circle' => ['cx' => '50', 'cy' => '50', 'r' => '40', 'stroke' => 'currentColor'],
            'ellipse' => ['cx' => '50', 'cy' => '50', 'rx' => '40', 'ry' => '25', 'stroke' => 'currentColor'],
            'rect' => ['x' => '10', 'y' => '10', 'width' => '80', 'height' => '80', 'rx' => '8', 'stroke' => 'currentColor'],
            'line' => ['x1' => '10', 'y1' => '50', 'x2' => '90', 'y2' => '50', 'stroke' => 'currentColor'],
            'polyline', 'polygon' => ['points' => '10,80 50,20 90,80', 'stroke' => 'currentColor'],
            'text' => ['x' => '50', 'y' => '50', 'fill' => 'currentColor', 'text-anchor' => 'middle'],
            'use' => ['href' => ''], 'stop' => ['offset' => '0%', 'stop-color' => 'currentColor'],
            'lineargradient' => ['x1' => '0', 'y1' => '0', 'x2' => '1', 'y2' => '0'],
            default => [],
        };

        $props = ['tag' => $tag, 'text' => $text, 'attributes' => $attributes];
        if (self::behavior($tag) === self::BEHAVIOR_MANAGED_FORM) {
            $props[self::MANAGED_FORM_PROP] = '';
        }
        if (self::behavior($tag) === self::BEHAVIOR_SITE_MENU) {
            // Empty by default: a nav element only becomes a website menu once
            // an author names one, so a plain <nav> stays a plain <nav>.
            $props[self::SITE_MENU_PROP] = '';
            $props['menu_depth'] = 2;
        }

        return $props;
    }

    private static function label(string $tag): string
    {
        return match ($tag) {
            'a' => 'Link', 'p' => 'Paragraph', 'img' => 'Image', 'ol' => 'Ordered List', 'ul' => 'Unordered List',
            'li' => 'List Item', 'dl' => 'Description List', 'dt' => 'Description Term', 'dd' => 'Description Details',
            'br' => 'Line Break', 'wbr' => 'Word Break', 'hr' => 'Horizontal Rule', 'q' => 'Inline Quote', 'pre' => 'Preformatted',
            'bdi' => 'Bidirectional Isolate', 'bdo' => 'Text Direction Override', 'dfn' => 'Definition',
            'thead' => 'Table Head', 'tbody' => 'Table Body', 'tfoot' => 'Table Footer', 'tr' => 'Table Row', 'th' => 'Header Cell', 'td' => 'Data Cell',
            'hgroup' => 'Heading Group', 'figcaption' => 'Figure Caption', 'optgroup' => 'Option Group',
            'svg' => 'SVG', 'g' => 'SVG Group', 'defs' => 'SVG Definitions', 'use' => 'SVG Reference', 'desc' => 'SVG Description',
            'tspan' => 'Text Span', 'lineargradient' => 'Linear Gradient', 'radialgradient' => 'Radial Gradient',
            'clippath' => 'Clip Path', 'stop' => 'Gradient Stop',
            default => str_starts_with($tag, 'h') && strlen($tag) === 2 ? 'Heading ' . substr($tag, 1) : ucwords(str_replace('-', ' ', $tag)),
        };
    }
}
