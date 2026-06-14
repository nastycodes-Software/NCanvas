<?php

declare(strict_types=1);

namespace NCanvas\Engine\Tailwind;

use NCanvas\Engine\Document\DocumentNode;
use NCanvas\Engine\Document\PageDocument;

/**
 * Converts pre-Tailwind node styling into the canonical class string.
 *
 * Two things make this non-trivial and both are handled here:
 *
 * 1. **Cascade direction.** The old model was desktop-first: base styles
 *    applied everywhere and `tablet`/`mobile` were `max-width` overrides.
 *    Tailwind is mobile-first. The conversion recomputes the *effective* value
 *    at each width and re-expresses it as base / `md:` / `lg:`, which is
 *    lossless rather than a rename.
 *
 * 2. **Fidelity.** A declaration that lands exactly on a theme scale becomes
 *    the idiomatic utility (`padding-top: 24px` -> `pt-6`); anything else
 *    becomes an arbitrary-value utility (`pt-[23px]`) so the rendered result is
 *    unchanged. Nothing is silently dropped: a declaration with no utility at
 *    all is reported, not discarded quietly.
 */
final class StyleToTailwindMigrator
{
    /**
     * Legacy theme variables mapped onto the semantic layer, so a migrated
     * document follows the new theme instead of freezing old values.
     *
     * @var array<string, string>
     */
    private const LEGACY_COLOR_TOKENS = [
        '--nc-color-primary' => 'primary',
        '--nc-colors-primary' => 'primary',
        '--nc-primary-color' => 'primary',
        '--nc-color-secondary' => 'secondary',
        '--nc-colors-secondary' => 'secondary',
        '--nc-color-accent' => 'accent',
        '--nc-colors-accent' => 'accent',
        '--nc-color-background' => 'background',
        '--nc-colors-background' => 'background',
        '--nc-color-surface' => 'surface',
        '--nc-colors-surface' => 'surface',
        '--nc-colors-surface-alt' => 'muted',
        '--nc-color-text-primary' => 'foreground',
        '--nc-colors-text-primary' => 'foreground',
        '--nc-color-text-secondary' => 'muted-foreground',
        '--nc-colors-text-secondary' => 'muted-foreground',
        '--nc-color-border' => 'border',
        '--nc-colors-border' => 'border',
        '--nc-colors-danger' => 'danger',
        '--nc-colors-success' => 'success',
        '--nc-colors-warning' => 'warning',
    ];

    /**
     * Families that own a CSS property for migration purposes. Derived
     * families would be ambiguous (`padding-left` is written by both `pl` and
     * `px`), so the single-property owner is named explicitly.
     *
     * @var array<string, string>
     */
    private const PROPERTY_FAMILY = [
        'padding' => 'p', 'padding-top' => 'pt', 'padding-right' => 'pr',
        'padding-bottom' => 'pb', 'padding-left' => 'pl',
        'margin' => 'm', 'margin-top' => 'mt', 'margin-right' => 'mr',
        'margin-bottom' => 'mb', 'margin-left' => 'ml',
        'width' => 'w', 'min-width' => 'min-w', 'max-width' => 'max-w',
        'height' => 'h', 'min-height' => 'min-h', 'max-height' => 'max-h',
        'gap' => 'gap', 'column-gap' => 'gap-x', 'row-gap' => 'gap-y',
        'top' => 'top', 'right' => 'right', 'bottom' => 'bottom', 'left' => 'left',
        'z-index' => 'z', 'opacity' => 'opacity', 'order' => 'order',
        'background-color' => 'bg', 'color' => 'text', 'border-color' => 'border',
        'border-width' => 'border', 'border-radius' => 'rounded',
        'font-size' => 'text', 'font-weight' => 'font', 'font-family' => 'font',
        'line-height' => 'leading', 'letter-spacing' => 'tracking',
        'box-shadow' => 'shadow', 'filter' => 'blur', 'grid-template-columns' => 'grid-cols',
        'grid-template-rows' => 'grid-rows', 'text-indent' => 'indent',
        'transition' => 'transition', 'transform' => 'transform',
        'list-style' => 'list', 'aspect-ratio' => 'aspect',
    ];

    /** Legacy semantic style keys → CSS properties (mirrors the old renderer). */
    private const SEMANTIC_KEYS = [
        'background_color' => 'background-color', 'background_image' => 'background-image',
        'padding_top' => 'padding-top', 'padding_right' => 'padding-right',
        'padding_bottom' => 'padding-bottom', 'padding_left' => 'padding-left',
        'margin_top' => 'margin-top', 'margin_right' => 'margin-right',
        'margin_bottom' => 'margin-bottom', 'margin_left' => 'margin-left',
        'max_width' => 'max-width', 'min_height' => 'min-height',
        'flex_direction' => 'flex-direction', 'justify_content' => 'justify-content',
        'align_items' => 'align-items', 'align_content' => 'align-content', 'flex_wrap' => 'flex-wrap',
        'column_gap' => 'column-gap', 'row_gap' => 'row-gap',
        'text_align' => 'text-align', 'text_transform' => 'text-transform',
        'text_decoration' => 'text-decoration', 'font_size' => 'font-size',
        'font_weight' => 'font-weight', 'font_family' => 'font-family',
        'font_style' => 'font-style',
        'line_height' => 'line-height', 'letter_spacing' => 'letter-spacing',
        'border_radius' => 'border-radius', 'border_color' => 'border-color',
        'border_style' => 'border-style', 'border_width' => 'border-width',
        'box_shadow' => 'box-shadow', 'z_index' => 'z-index',
        'min_width' => 'min-width', 'max_height' => 'max-height',
        'object_fit' => 'object-fit', 'white_space' => 'white-space',
        'grid_template_columns' => 'grid-template-columns',
        'grid_template_rows' => 'grid-template-rows',
        'background_size' => 'background-size', 'background_position' => 'background-position',
        'background_repeat' => 'background-repeat', 'list_style' => 'list-style',
    ];

    /** Largest spacing step still worth expressing on the scale (24rem at the default step). */
    private const MAX_IDIOMATIC_STEP = 96;

    private TailwindTheme $theme;
    private TailwindParser $parser;

    /** @var array<string, string> (property|value) => static utility name */
    private array $staticIndex;

    /** @var list<array{node: string, property: string, value: string}> */
    private array $unconverted = [];

    public function __construct(?TailwindTheme $theme = null, ?TailwindParser $parser = null)
    {
        $this->theme = $theme ?? TailwindTheme::default();
        $this->parser = $parser ?? new TailwindParser($this->theme);
        $this->staticIndex = self::buildStaticIndex();
    }

    /** Declarations no utility could express, for reporting after a migration. */
    public function unconverted(): array
    {
        return $this->unconverted;
    }

    public function migrateDocument(PageDocument $document): PageDocument
    {
        return $document->withRoot($this->migrateNode($document->root));
    }

    public function migrateNode(DocumentNode $node): DocumentNode
    {
        $children = array_map(fn (DocumentNode $child): DocumentNode => $this->migrateNode($child), $node->children);
        $migrated = $node->withChildren($children);

        if ($node->styles === [] && $node->responsiveStyles === []) {
            return $migrated;
        }

        $classes = $this->classesFor($node);

        // Anything already authored as classes keeps priority by staying last.
        $existing = trim($node->classes);
        $merged = $classes === '' ? $existing : ($existing === '' ? $classes : $classes . ' ' . $existing);

        // The legacy maps are cleared once converted: that is what makes this
        // idempotent, and what stops a node carrying both models at once.
        return $migrated->withClasses($merged)->withoutLegacyStyles();
    }

    /**
     * Recompute the effective declarations at each width, then express them
     * mobile-first. `desktop` is the legacy base layer; `tablet`/`mobile` were
     * max-width overrides stacked on top of it.
     */
    public function classesFor(DocumentNode $node): string
    {
        $base = $this->normalize($node->styles);
        $tabletLayer = $this->normalize($node->responsiveStyles['tablet'] ?? []);
        $mobileLayer = $this->normalize($node->responsiveStyles['mobile'] ?? []);

        $atMobile = [...$base, ...$tabletLayer, ...$mobileLayer];
        $atTablet = [...$base, ...$tabletLayer];
        $atDesktop = $base;

        $classes = [];
        foreach ($this->utilitiesFor($atMobile, $node->id) as $class) {
            $classes[] = $class;
        }
        foreach (self::changed($atTablet, $atMobile) as $property => $value) {
            foreach ($this->utilitiesFor([$property => $value], $node->id) as $class) {
                $classes[] = 'md:' . $class;
            }
        }
        foreach (self::changed($atDesktop, $atTablet) as $property => $value) {
            foreach ($this->utilitiesFor([$property => $value], $node->id) as $class) {
                $classes[] = 'lg:' . $class;
            }
        }

        return implode(' ', $classes);
    }

    /**
     * @param array<string, string> $layer
     * @param array<string, string> $inherited
     * @return array<string, string>
     */
    private static function changed(array $layer, array $inherited): array
    {
        $changed = [];
        foreach ($layer as $property => $value) {
            if (($inherited[$property] ?? null) !== $value) {
                $changed[$property] = $value;
            }
        }

        return $changed;
    }

    /**
     * @param array<string, mixed> $styles
     * @return array<string, string> canonical CSS property => value
     */
    private function normalize(array $styles): array
    {
        $normalized = [];
        foreach ($styles as $key => $value) {
            if (!is_string($key) || (!is_string($value) && !is_int($value) && !is_float($value))) {
                continue;
            }
            $property = self::SEMANTIC_KEYS[$key] ?? str_replace('_', '-', strtolower($key));
            $string = trim((string) $value);
            if ($string === '') {
                continue;
            }
            $normalized[$property] = $string;
        }

        return $normalized;
    }

    /**
     * @param array<string, string> $declarations
     * @return list<string>
     */
    private function utilitiesFor(array $declarations, string $nodeId): array
    {
        $classes = [];
        foreach ($declarations as $property => $value) {
            $class = $this->utilityFor($property, $value);
            if ($class === null) {
                $this->unconverted[] = ['node' => $nodeId, 'property' => $property, 'value' => $value];
                continue;
            }
            $classes[] = $class;
        }

        return $classes;
    }

    private function utilityFor(string $property, string $value): ?string
    {
        // 1. An exact keyword match (`display:flex` -> `flex`).
        $static = $this->staticIndex[$property . '|' . strtolower($value)] ?? null;
        if ($static !== null) {
            return $static;
        }

        $family = self::PROPERTY_FAMILY[$property] ?? null;
        if ($family === null) {
            return null;
        }

        // 2. A theme-token reference the semantic layer already covers.
        $token = self::semanticToken($value);
        if ($token !== null && $this->theme->has('--color-' . $token) && self::writesColor($property)) {
            return $family . '-' . $token;
        }

        // 3. A value that lands exactly on the spacing scale.
        $scaled = $this->scaleValueFor($family, $value);
        if ($scaled !== null && $this->parser->parse($family . '-' . $scaled)->known) {
            return $family . '-' . $scaled;
        }

        // 4. Otherwise an arbitrary utility, which is always exact.
        $arbitrary = $family . '-[' . str_replace(' ', '_', $value) . ']';

        return $this->parser->parse($arbitrary)->known ? $arbitrary : null;
    }

    private static function writesColor(string $property): bool
    {
        return in_array($property, ['color', 'background-color', 'border-color'], true);
    }

    /** `var(--nc-colors-primary)` -> `primary`, when the legacy token has a semantic home. */
    private static function semanticToken(string $value): ?string
    {
        if (preg_match('~^var\(\s*(--[a-z0-9-]+)~i', $value, $match) !== 1) {
            return null;
        }

        return self::LEGACY_COLOR_TOKENS[strtolower($match[1])] ?? null;
    }

    /**
     * Express a length on the theme's spacing scale when it lands exactly on a
     * step, so migrated documents read like hand-written Tailwind.
     */
    private function scaleValueFor(string $family, string $value): ?string
    {
        unset($family);
        if (preg_match('~^(\d+(?:\.\d+)?)(px|rem)$~', $value, $match) !== 1) {
            return null;
        }
        $spacing = $this->theme->value('--spacing');
        if ($spacing === null || preg_match('~^(\d+(?:\.\d+)?)rem$~', $spacing, $unit) !== 1) {
            return null;
        }
        $stepPx = (float) $unit[1] * 16;
        if ($stepPx <= 0.0) {
            return null;
        }
        $steps = ((float) $match[1] * ($match[2] === 'rem' ? 16 : 1)) / $stepPx;

        // Whole and half steps within the conventional range read like
        // hand-written Tailwind. Everything else — `max-w-295` for 1180px,
        // `min-h-9.25` for 37px — is technically valid but unreadable, so it
        // stays exact as an arbitrary value instead.
        $halves = $steps * 2;
        if ($steps > self::MAX_IDIOMATIC_STEP || abs($halves - round($halves)) > 0.0001) {
            return null;
        }

        return rtrim(rtrim(number_format($steps, 2, '.', ''), '0'), '.');
    }

    /**
     * Index of `property|value` => static utility, built from the grammar so
     * keyword declarations map to real utilities rather than a hand list.
     *
     * @return array<string, string>
     */
    private static function buildStaticIndex(): array
    {
        $index = [];
        foreach (TailwindRegistry::instance()->statics as $name => $definition) {
            /** @var array<string, string> $css */
            $css = $definition['css'];
            if (count($css) !== 1) {
                continue;
            }
            $property = array_key_first($css);
            $key = $property . '|' . strtolower((string) $css[$property]);
            // First writer wins, so `flex` beats a later alias for `display:flex`.
            $index[$key] ??= $name;
        }

        return $index;
    }
}
