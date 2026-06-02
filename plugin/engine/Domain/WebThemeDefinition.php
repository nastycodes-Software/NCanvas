<?php

declare(strict_types=1);

// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Messages are sent as JSON and escaped where they are shown.

namespace NCanvas\Engine\Domain;

/** Canonical, validated theme contract shared by authoring and production. */
final class WebThemeDefinition
{
    public const SCHEMA_VERSION = 1;

    private const TOKEN_TYPES = [
        'color', 'font_family', 'font_weight', 'font_size', 'line_height',
        'letter_spacing', 'spacing', 'sizing', 'layout', 'border', 'radius',
        'shadow', 'effect', 'breakpoint', 'custom',
    ];

    private const CSS_PROPERTIES = [
        'display', 'position', 'top', 'right', 'bottom', 'left', 'z-index', 'overflow',
        'flex-direction', 'justify-content', 'align-items', 'align-content', 'flex-wrap',
        'gap', 'row-gap', 'column-gap', 'grid-template-columns', 'grid-template-rows',
        'width', 'min-width', 'max-width', 'height', 'min-height', 'max-height',
        'margin', 'margin-top', 'margin-right', 'margin-bottom', 'margin-left',
        'padding', 'padding-top', 'padding-right', 'padding-bottom', 'padding-left',
        'background', 'background-color', 'background-size', 'background-position', 'background-repeat',
        'border', 'border-radius', 'border-width', 'border-style', 'border-color',
        'box-shadow', 'opacity', 'filter', 'transform', 'transition',
        'color', 'font-size', 'font-weight', 'font-family', 'font-style', 'line-height', 'letter-spacing',
        'text-align', 'text-transform', 'text-decoration', 'white-space', 'list-style',
    ];

    private const TEXT_PROPERTIES = [
        'color', 'font-size', 'font-weight', 'font-family', 'font-style',
        'line-height', 'letter-spacing', 'text-align', 'text-transform', 'text-decoration',
    ];

    private const TOKEN_PROPERTY_TYPES = [
        'color' => ['color'], 'background-color' => ['color'], 'border-color' => ['color'],
        'font-family' => ['font_family'], 'font-weight' => ['font_weight'], 'font-size' => ['font_size'],
        'line-height' => ['line_height'], 'letter-spacing' => ['letter_spacing'],
        'gap' => ['spacing'], 'row-gap' => ['spacing'], 'column-gap' => ['spacing'],
        'margin' => ['spacing'], 'margin-top' => ['spacing'], 'margin-right' => ['spacing'], 'margin-bottom' => ['spacing'], 'margin-left' => ['spacing'],
        'padding' => ['spacing'], 'padding-top' => ['spacing'], 'padding-right' => ['spacing'], 'padding-bottom' => ['spacing'], 'padding-left' => ['spacing'],
        'width' => ['sizing'], 'min-width' => ['sizing'], 'max-width' => ['sizing'], 'height' => ['sizing'], 'min-height' => ['sizing'], 'max-height' => ['sizing'],
        'border' => ['border'], 'border-width' => ['border'], 'border-style' => ['border'], 'border-radius' => ['radius'],
        'box-shadow' => ['shadow'], 'filter' => ['effect'], 'transform' => ['effect'], 'transition' => ['effect'],
        'display' => ['layout'], 'position' => ['layout'], 'flex-direction' => ['layout'], 'justify-content' => ['layout'], 'align-items' => ['layout'],
    ];

    /** The colour-scheme modes a theme may offer. */
    public const MODES = ['light', 'dark', 'system'];

    /**
     * @param array<string, array{type: string, value: mixed}> $tokens
     * @param list<array<string, mixed>> $fontSources
     * @param array<string, array<string, mixed>> $textStyles
     * @param list<array{selector: array<string, mixed>, declarations: array<string, mixed>, breakpoint?: string}> $globalRules
     * @param array<string, int> $breakpoints
     * @param array{default: string, dark: array{tokens: array<string, array{type: string, value: mixed}>}}|null $modes
     */
    private function __construct(
        public readonly int $schemaVersion,
        public readonly array $tokens,
        public readonly array $fontSources,
        public readonly array $textStyles,
        public readonly array $globalRules,
        public readonly array $breakpoints,
        public readonly ?array $modes = null,
    ) {
    }

    /** @param array<string, mixed> $definition */
    public static function fromArray(array $definition): self
    {
        self::assertAllowedKeys($definition, ['schema_version', 'tokens', 'font_sources', 'text_styles', 'global_rules', 'breakpoints', 'modes'], 'Theme definition');
        foreach (['schema_version', 'tokens', 'font_sources', 'text_styles', 'global_rules', 'breakpoints'] as $key) {
            if (!array_key_exists($key, $definition)) throw new \InvalidArgumentException("Theme definition requires [{$key}].");
        }
        if (($definition['schema_version'] ?? null) !== self::SCHEMA_VERSION) {
            throw new \InvalidArgumentException('Theme definition schema_version must be 1.');
        }

        $tokens = self::validateTokens($definition['tokens'] ?? null);
        $breakpoints = self::validateBreakpoints($definition['breakpoints'] ?? null);
        $fontSources = self::validateFontSources($definition['font_sources'] ?? null);
        $textStyles = self::validateTextStyles($definition['text_styles'] ?? null, $tokens);
        $globalRules = self::validateGlobalRules($definition['global_rules'] ?? null, $tokens, $breakpoints);
        self::validateTokenReferences($tokens);
        $modes = self::validateModes($definition['modes'] ?? null, $tokens);

        ksort($tokens, SORT_STRING);
        ksort($textStyles, SORT_STRING);
        ksort($breakpoints, SORT_STRING);

        return new self(self::SCHEMA_VERSION, $tokens, $fontSources, $textStyles, $globalRules, $breakpoints, $modes);
    }

    /**
     * Whether the theme offers a light and a dark appearance.
     *
     * The base tokens are the light appearance; `modes.dark.tokens` re-points
     * some of them inside `.dark`, and `modes.default` names the appearance a
     * visitor starts with (`system` follows the operating system).
     */
    public function hasModes(): bool
    {
        return $this->modes !== null;
    }

    public function defaultMode(): string
    {
        return $this->modes['default'] ?? 'light';
    }

    /**
     * The token values that change in dark mode, resolved to literal CSS.
     *
     * @return array<string, string> token name => value
     */
    public function darkTokenValues(): array
    {
        $values = [];
        foreach ($this->modes['dark']['tokens'] ?? [] as $name => $token) {
            $value = $token['value'];
            if (is_array($value)) {
                $value = $this->resolveTokenValue((string) $value['token']);
            }
            if (is_scalar($value)) {
                $values[$name] = (string) $value;
            }
        }

        return $values;
    }

    /**
     * @param array<string, array{type: string, value: mixed}> $tokens
     * @return array{default: string, dark: array{tokens: array<string, array{type: string, value: mixed}>}}|null
     */
    private static function validateModes(mixed $value, array $tokens): ?array
    {
        if ($value === null || $value === []) {
            return null;
        }
        if (!is_array($value) || array_is_list($value)) {
            throw new \InvalidArgumentException('Theme modes must be an object.');
        }
        self::assertAllowedKeys($value, ['default', 'dark'], 'Theme modes');
        $default = $value['default'] ?? 'light';
        if (!is_string($default) || !in_array($default, self::MODES, true)) {
            throw new \InvalidArgumentException('Theme modes default must be light, dark or system.');
        }
        $dark = $value['dark'] ?? ['tokens' => []];
        if (!is_array($dark) || array_is_list($dark)) {
            throw new \InvalidArgumentException('Theme dark mode must be an object.');
        }
        self::assertAllowedKeys($dark, ['tokens'], 'Theme dark mode');
        $overrides = self::validateTokens($dark['tokens'] ?? []);
        foreach ($overrides as $name => $token) {
            if (!isset($tokens[$name])) {
                throw new \InvalidArgumentException("Dark mode overrides unknown token [{$name}].");
            }
            if ($tokens[$name]['type'] !== $token['type']) {
                throw new \InvalidArgumentException("Dark mode token [{$name}] must keep its type [{$tokens[$name]['type']}].");
            }
            if (is_array($token['value']) && !isset($tokens[$token['value']['token']])) {
                throw new \InvalidArgumentException("Dark mode token [{$name}] references unknown token [{$token['value']['token']}].");
            }
        }
        ksort($overrides, SORT_STRING);

        return ['default' => $default, 'dark' => ['tokens' => $overrides]];
    }

    /**
     * Merge a validated partial override onto a canonical definition.
     *
     * @param array<string, mixed> $override
     */
    public function withOverride(array $override): self
    {
        self::assertAllowedKeys($override, ['schema_version', 'tokens', 'font_sources', 'text_styles', 'global_rules', 'breakpoints', 'modes'], 'Theme override');
        if (isset($override['schema_version']) && $override['schema_version'] !== self::SCHEMA_VERSION) {
            throw new \InvalidArgumentException('Theme override schema_version must be 1.');
        }

        $merged = $this->toArray();
        foreach (['tokens', 'text_styles', 'breakpoints'] as $field) {
            if (array_key_exists($field, $override)) {
                if (!is_array($override[$field]) || ($override[$field] !== [] && array_is_list($override[$field]))) {
                    throw new \InvalidArgumentException("Theme override {$field} must be an object.");
                }
                $merged[$field] = array_replace($merged[$field], $override[$field]);
            }
        }
        foreach (['font_sources', 'global_rules', 'modes'] as $field) {
            if (array_key_exists($field, $override)) {
                $merged[$field] = $override[$field];
            }
        }

        return self::fromArray($merged);
    }

    public static function empty(): self
    {
        return self::fromArray([
            'schema_version' => self::SCHEMA_VERSION,
            'tokens' => [],
            'font_sources' => [],
            'text_styles' => [],
            'global_rules' => [],
            'breakpoints' => ['mobile' => 640, 'tablet' => 1024],
        ]);
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        $array = [
            'schema_version' => $this->schemaVersion,
            'tokens' => $this->tokens,
            'font_sources' => $this->fontSources,
            'text_styles' => $this->textStyles,
            'global_rules' => $this->globalRules,
            'breakpoints' => $this->breakpoints,
        ];
        if ($this->modes !== null) {
            $array['modes'] = $this->modes;
        }

        return $array;
    }

    /**
     * Project this theme onto the Tailwind `@theme` variable namespaces.
     *
     * A token is emitted twice: once under its Tailwind namespace so utilities
     * such as `bg-primary` / `rounded-lg` / `text-xl` resolve it, and once under
     * its legacy `--nc-*` name so documents that still reference the old
     * variable keep rendering. Breakpoints feed the `md:` / `lg:` variants, so
     * the device model and the theme stay one system.
     */
    public function toTailwindTheme(): \NCanvas\Engine\Tailwind\TailwindTheme
    {
        $overrides = [];

        foreach ($this->tokens as $name => $token) {
            $value = $this->resolveTokenValue($name);
            if ($value === null) {
                continue;
            }
            $overrides['--nc-' . self::variableSuffix($name)] = $value;

            $namespaced = self::tailwindVariable($token['type'], $name);
            if ($namespaced !== null) {
                $overrides[$namespaced] = $value;
            }
        }

        // Dark-mode values are the same variables re-pointed inside `.dark`, so
        // `bg-primary` and a theme rule reading `--nc-color-primary` both flip.
        $dark = [];
        foreach ($this->darkTokenValues() as $name => $value) {
            $dark['--nc-' . self::variableSuffix($name)] = $value;
            $namespaced = self::tailwindVariable($this->tokens[$name]['type'], $name);
            if ($namespaced !== null) {
                $dark[$namespaced] = $value;
            }
        }

        // NCanvas's authoring devices are Tailwind breakpoints, so a theme's
        // breakpoints drive the variants directly rather than a parallel model.
        if (isset($this->breakpoints['mobile'])) {
            $overrides['--breakpoint-md'] = ($this->breakpoints['mobile'] + 1) . 'px';
        }
        if (isset($this->breakpoints['tablet'])) {
            $overrides['--breakpoint-lg'] = ($this->breakpoints['tablet'] + 1) . 'px';
        }
        foreach ($this->breakpoints as $name => $width) {
            if (!in_array($name, ['mobile', 'tablet'], true)) {
                $overrides['--breakpoint-' . self::variableSuffix($name)] = $width . 'px';
            }
        }

        return \NCanvas\Engine\Tailwind\TailwindTheme::fromOverrides($overrides, $dark);
    }

    /** Follow token references to a literal CSS value. */
    private function resolveTokenValue(string $name, int $depth = 0): ?string
    {
        $token = $this->tokens[$name] ?? null;
        if ($token === null || $depth > 10) {
            return null;
        }
        $value = $token['value'];
        if (is_array($value)) {
            return $this->resolveTokenValue((string) $value['token'], $depth + 1);
        }

        return is_scalar($value) ? (string) $value : null;
    }

    /**
     * Map a token type + name onto the Tailwind namespace that owns it.
     *
     * The name's leading segment is dropped when it merely repeats the type
     * (`color.primary` -> `--color-primary`, not `--color-color-primary`).
     */
    private static function tailwindVariable(string $type, string $name): ?string
    {
        // `effect` tokens are only namespaced when their name says which
        // Tailwind namespace they belong to, e.g. `ease.out` -> `--ease-out`.
        if ($type === 'effect') {
            return str_starts_with($name, 'ease.') || str_starts_with($name, 'ease-')
                ? '--ease-' . substr(self::variableSuffix($name), 5)
                : null;
        }

        $namespace = match ($type) {
            'color' => 'color',
            'spacing' => 'spacing',
            'sizing' => 'container',
            'font_family' => 'font',
            'font_weight' => 'font-weight',
            'font_size' => 'text',
            'line_height' => 'leading',
            'letter_spacing' => 'tracking',
            'radius' => 'radius',
            'shadow' => 'shadow',
            default => null,
        };
        if ($namespace === null) {
            return null;
        }

        $suffix = self::variableSuffix($name);
        foreach ([$namespace . '-', 'color-', 'font-', 'radii-', 'shadow-', 'spacing-', 'sizing-'] as $prefix) {
            if (str_starts_with($suffix, $prefix)) {
                $suffix = substr($suffix, strlen($prefix));
                break;
            }
        }
        if ($suffix === '') {
            return null;
        }

        // The single-value spacing namespace cannot take a name.
        return $namespace === 'spacing' ? null : '--' . $namespace . '-' . $suffix;
    }

    private static function variableSuffix(string $name): string
    {
        return strtolower(str_replace(['.', '_'], '-', $name));
    }

    /** @return array<string, array{type: string, value: mixed}> */
    private static function validateTokens(mixed $value): array
    {
        if (!is_array($value) || ($value !== [] && array_is_list($value))) {
            throw new \InvalidArgumentException('Theme tokens must be an object.');
        }
        $result = [];
        foreach ($value as $name => $token) {
            self::assertSafeName($name, 'Token');
            if (!is_array($token) || array_is_list($token)) {
                throw new \InvalidArgumentException("Token [{$name}] must be an object.");
            }
            self::assertExactKeys($token, ['type', 'value'], "Token [{$name}]");
            $type = $token['type'] ?? null;
            if (!is_string($type) || !in_array($type, self::TOKEN_TYPES, true)) {
                throw new \InvalidArgumentException("Token [{$name}] has an unsupported type.");
            }
            $tokenValue = $token['value'] ?? null;
            self::validateCssInput($tokenValue, "Token [{$name}]");
            self::validateTypedValue($type, $tokenValue, $name);
            $result[$name] = ['type' => $type, 'value' => $tokenValue];
        }
        return $result;
    }

    /** @return array<string, int> */
    private static function validateBreakpoints(mixed $value): array
    {
        if (!is_array($value) || ($value !== [] && array_is_list($value))) {
            throw new \InvalidArgumentException('Theme breakpoints must be an object.');
        }
        $result = [];
        foreach ($value as $name => $width) {
            self::assertSafeName($name, 'Breakpoint');
            if (!is_int($width) || $width < 240 || $width > 10000) {
                throw new \InvalidArgumentException("Breakpoint [{$name}] must be an integer between 240 and 10000 pixels.");
            }
            $result[$name] = $width;
        }
        if (!isset($result['mobile'], $result['tablet']) || $result['mobile'] >= $result['tablet']) {
            throw new \InvalidArgumentException('Theme breakpoints require mobile < tablet.');
        }
        return $result;
    }

    /** @return list<array<string, mixed>> */
    private static function validateFontSources(mixed $value): array
    {
        if (!is_array($value) || !array_is_list($value)) {
            throw new \InvalidArgumentException('Theme font_sources must be a list.');
        }
        $result = [];
        foreach ($value as $index => $source) {
            if (!is_array($source) || array_is_list($source)) {
                throw new \InvalidArgumentException("Font source #{$index} must be an object.");
            }
            self::assertAllowedKeys($source, ['family', 'source', 'url', 'format', 'weight', 'style', 'display', 'face_id', 'unicode_range'], "Font source #{$index}");
            $kind = $source['source'] ?? null;
            if (!in_array($kind, ['system', 'url', 'managed'], true)) {
                throw new \InvalidArgumentException("Font source #{$index} source must be system, url, or managed.");
            }
            $display = $source['display'] ?? 'swap';
            if (!in_array($display, ['auto', 'block', 'swap', 'fallback', 'optional'], true)) {
                throw new \InvalidArgumentException("Font source #{$index} has an unsupported display mode.");
            }
            if ($kind === 'managed') {
                $faceId = $source['face_id'] ?? null;
                if (!is_string($faceId) || preg_match('/^fontface_[a-f0-9]{32}$/', $faceId) !== 1) {
                    throw new \InvalidArgumentException("Font source #{$index} requires a managed face_id.");
                }
                foreach (['family', 'url', 'format', 'weight', 'style', 'unicode_range'] as $field) {
                    if (array_key_exists($field, $source)) throw new \InvalidArgumentException("Managed font source #{$index} cannot contain {$field}.");
                }
                $result[] = ['source' => 'managed', 'face_id' => $faceId, 'display' => $display];
                continue;
            }
            $family = $source['family'] ?? null;
            if (!is_string($family) || trim($family) === '' || self::safeCssScalar($family) === null) {
                throw new \InvalidArgumentException("Font source #{$index} requires a safe family.");
            }
            if ($kind === 'url') {
                $url = $source['url'] ?? null;
                if (!is_string($url) || preg_match('~^(https://|/)~', $url) !== 1 || preg_match('~[\s<>"\'()]~', $url) === 1) {
                    throw new \InvalidArgumentException("Font source #{$index} requires a safe HTTPS or root-relative URL.");
                }
                $host = strtolower((string) wp_parse_url($url, PHP_URL_HOST));
                if (in_array($host, ['fonts.googleapis.com', 'fonts.gstatic.com'], true)) {
                    throw new \InvalidArgumentException("Font source #{$index} must self-host Google Fonts through a managed face.");
                }
                if (!in_array($source['format'] ?? null, ['woff2', 'woff', 'opentype', 'truetype'], true)) {
                    throw new \InvalidArgumentException("Font source #{$index} requires a supported format.");
                }
                if (array_key_exists('unicode_range', $source)) {
                    $range = $source['unicode_range'];
                    if (!is_string($range) || strlen($range) > 500 || preg_match('/^U\+[0-9A-F?]{1,6}(?:-[0-9A-F]{1,6})?(?:\s*,\s*U\+[0-9A-F?]{1,6}(?:-[0-9A-F]{1,6})?)*$/i', $range) !== 1) {
                        throw new \InvalidArgumentException("Font source #{$index} has an invalid unicode_range.");
                    }
                }
            } elseif (array_key_exists('url', $source) || array_key_exists('format', $source) || array_key_exists('unicode_range', $source) || array_key_exists('face_id', $source)) {
                throw new \InvalidArgumentException("System font source #{$index} cannot contain url, format, face_id, or unicode_range.");
            }
            $weight = $source['weight'] ?? '400';
            if (!is_string($weight) && !is_int($weight)) {
                throw new \InvalidArgumentException("Font source #{$index} weight must be a string or integer.");
            }
            self::validateTypedValue('font_weight', $weight, "font-source-{$index}");
            $style = $source['style'] ?? 'normal';
            if (!in_array($style, ['normal', 'italic', 'oblique'], true)) {
                throw new \InvalidArgumentException("Font source #{$index} has an unsupported style or display.");
            }
            $normalized = ['family' => trim($family), 'source' => $kind, 'weight' => (string) $weight, 'style' => $style, 'display' => $display];
            if ($kind === 'url') {
                $normalized['url'] = $source['url'];
                $normalized['format'] = $source['format'];
                if (isset($source['unicode_range'])) $normalized['unicode_range'] = strtoupper($source['unicode_range']);
            }
            $result[] = $normalized;
        }
        return $result;
    }

    /** @param array<string, array{type: string, value: mixed}> $tokens @return array<string, array<string, mixed>> */
    private static function validateTextStyles(mixed $value, array $tokens): array
    {
        if (!is_array($value) || ($value !== [] && array_is_list($value))) {
            throw new \InvalidArgumentException('Theme text_styles must be an object.');
        }
        $result = [];
        foreach ($value as $name => $declarations) {
            self::assertSafeName($name, 'Text style');
            $result[$name] = self::validateDeclarations($declarations, $tokens, self::TEXT_PROPERTIES, "Text style [{$name}]");
        }
        return $result;
    }

    /** @param array<string, array{type: string, value: mixed}> $tokens @param array<string, int> $breakpoints @return list<array{selector: array<string, mixed>, declarations: array<string, mixed>, breakpoint?: string}> */
    private static function validateGlobalRules(mixed $value, array $tokens, array $breakpoints): array
    {
        if (!is_array($value) || !array_is_list($value)) {
            throw new \InvalidArgumentException('Theme global_rules must be a list.');
        }
        $result = [];
        foreach ($value as $index => $rule) {
            if (!is_array($rule) || array_is_list($rule)) {
                throw new \InvalidArgumentException("Global rule #{$index} must be an object.");
            }
            self::assertAllowedKeys($rule, ['selector', 'declarations', 'breakpoint'], "Global rule #{$index}");
            $normalized = [
                'selector' => self::validateSelector($rule['selector'] ?? null, "Global rule #{$index}"),
                'declarations' => self::validateDeclarations($rule['declarations'] ?? null, $tokens, self::CSS_PROPERTIES, "Global rule #{$index}"),
            ];
            if (array_key_exists('breakpoint', $rule)) {
                $breakpoint = $rule['breakpoint'];
                if (!is_string($breakpoint) || !isset($breakpoints[$breakpoint])) {
                    throw new \InvalidArgumentException("Global rule #{$index} references an unknown breakpoint.");
                }
                $normalized['breakpoint'] = $breakpoint;
            }
            $result[] = $normalized;
        }
        return $result;
    }

    /** @return array<string, mixed> */
    private static function validateSelector(mixed $value, string $subject): array
    {
        if (!is_array($value) || array_is_list($value)) {
            throw new \InvalidArgumentException("{$subject} selector must be a structured object.");
        }
        self::assertAllowedKeys($value, ['target', 'relation', 'semantic_tag', 'position', 'nth', 'part', 'role', 'attribute', 'state'], "{$subject} selector");

        $target = $value['target'] ?? null;
        if (!is_array($target) || array_is_list($target)) {
            throw new \InvalidArgumentException("{$subject} selector target must be an object.");
        }
        self::assertAllowedKeys($target, ['type', 'component', 'tag'], "{$subject} selector target");
        $targetType = $target['type'] ?? null;
        if (!in_array($targetType, ['all_components', 'component', 'semantic_tag'], true)) {
            throw new \InvalidArgumentException("{$subject} selector has an unsupported target type.");
        }
        $normalizedTarget = ['type' => $targetType];
        if ($targetType === 'component') {
            self::assertSafeName($target['component'] ?? null, 'Component target');
            $normalizedTarget['component'] = $target['component'];
        } elseif ($targetType === 'semantic_tag') {
            $normalizedTarget['tag'] = self::validateTag($target['tag'] ?? null, $subject);
        }

        $relation = $value['relation'] ?? 'self';
        if (!in_array($relation, ['self', 'direct', 'descendant'], true)) {
            throw new \InvalidArgumentException("{$subject} selector relation must be self, direct, or descendant.");
        }
        $position = $value['position'] ?? 'none';
        if (!in_array($position, ['none', 'first', 'last', 'nth'], true)) {
            throw new \InvalidArgumentException("{$subject} selector has an unsupported position.");
        }
        $state = $value['state'] ?? 'none';
        if (!in_array($state, ['none', 'hover', 'focus', 'focus-visible', 'active', 'disabled', 'checked'], true)) {
            throw new \InvalidArgumentException("{$subject} selector has an unsupported interaction state.");
        }

        $normalized = ['target' => $normalizedTarget, 'relation' => $relation, 'position' => $position, 'state' => $state];
        if (isset($value['semantic_tag']) && $value['semantic_tag'] !== '') {
            $normalized['semantic_tag'] = self::validateTag($value['semantic_tag'], $subject);
        }
        if ($position === 'nth') {
            $nth = $value['nth'] ?? null;
            if (!is_string($nth) || preg_match('/^[0-9n+\- ]{1,20}$/i', $nth) !== 1) {
                throw new \InvalidArgumentException("{$subject} selector requires a safe nth expression.");
            }
            $normalized['nth'] = trim($nth);
        }
        foreach (['part', 'role'] as $field) {
            if (!isset($value[$field]) || $value[$field] === '') continue;
            self::assertSafeName($value[$field], ucfirst($field));
            $normalized[$field] = $value[$field];
        }
        if (isset($value['attribute'])) {
            $attribute = $value['attribute'];
            if (!is_array($attribute) || array_is_list($attribute)) {
                throw new \InvalidArgumentException("{$subject} selector attribute must be an object.");
            }
            self::assertAllowedKeys($attribute, ['name', 'value'], "{$subject} selector attribute");
            $name = $attribute['name'] ?? null;
            if (!is_string($name) || preg_match('/^(?:aria|data)-[a-z0-9_.:-]+$/', $name) !== 1) {
                throw new \InvalidArgumentException("{$subject} selector attributes must use data-* or aria-* names.");
            }
            $normalized['attribute'] = ['name' => $name];
            if (array_key_exists('value', $attribute) && $attribute['value'] !== '') {
                $attributeValue = $attribute['value'];
                if (!is_string($attributeValue) || preg_match('/^[a-zA-Z0-9 _.-]{1,100}$/', $attributeValue) !== 1) {
                    throw new \InvalidArgumentException("{$subject} selector has an unsafe attribute value.");
                }
                $normalized['attribute']['value'] = $attributeValue;
            }
        }
        return $normalized;
    }

    private static function validateTag(mixed $tag, string $subject): string
    {
        if (!is_string($tag) || preg_match('/^[a-z][a-z0-9-]{0,30}$/', $tag) !== 1) {
            throw new \InvalidArgumentException("{$subject} selector has an unsafe semantic tag.");
        }
        return $tag;
    }

    /** @param array<string, array{type: string, value: mixed}> $tokens @param list<string> $allowed @return array<string, mixed> */
    private static function validateDeclarations(mixed $value, array $tokens, array $allowed, string $subject): array
    {
        if (!is_array($value) || array_is_list($value) || $value === []) {
            throw new \InvalidArgumentException("{$subject} declarations must be a non-empty object.");
        }
        $result = [];
        foreach ($value as $property => $declaration) {
            if (!is_string($property) || !in_array($property, $allowed, true)) {
                throw new \InvalidArgumentException("{$subject} contains unsupported declaration [" . (is_string($property) ? $property : get_debug_type($property)) . '].');
            }
            self::validateCssInput($declaration, "{$subject} declaration [{$property}]");
            if (is_array($declaration) && !isset($tokens[$declaration['token']])) {
                throw new \InvalidArgumentException("{$subject} references unknown token [{$declaration['token']}].");
            }
            if (is_array($declaration)) {
                $tokenType = $tokens[$declaration['token']]['type'];
                $expected = self::TOKEN_PROPERTY_TYPES[$property] ?? null;
                if ($expected !== null && $tokenType !== 'custom' && !in_array($tokenType, $expected, true)) {
                    throw new \InvalidArgumentException("{$subject} declaration [{$property}] cannot reference {$tokenType} token [{$declaration['token']}].");
                }
            }
            $result[$property] = $declaration;
        }
        ksort($result, SORT_STRING);
        return $result;
    }

    /** @param array<string, array{type: string, value: mixed}> $tokens */
    private static function validateTokenReferences(array $tokens): void
    {
        $visit = function (string $name, array $path) use (&$visit, $tokens): void {
            if (in_array($name, $path, true)) {
                throw new \InvalidArgumentException('Theme token reference cycle: ' . implode(' -> ', [...$path, $name]));
            }
            $value = $tokens[$name]['value'];
            if (!is_array($value)) return;
            $target = $value['token'];
            if (!isset($tokens[$target])) {
                throw new \InvalidArgumentException("Token [{$name}] references unknown token [{$target}].");
            }
            if ($tokens[$target]['type'] !== $tokens[$name]['type'] && $tokens[$target]['type'] !== 'custom') {
                throw new \InvalidArgumentException("Token [{$name}] cannot reference token [{$target}] of a different type.");
            }
            $visit($target, [...$path, $name]);
        };
        foreach (array_keys($tokens) as $name) $visit($name, []);
    }

    private static function validateCssInput(mixed $value, string $subject): void
    {
        if (is_array($value)) {
            self::assertExactKeys($value, ['token'], $subject);
            self::assertSafeName($value['token'] ?? null, 'Token reference');
            return;
        }
        if ((!is_string($value) && !is_int($value) && !is_float($value)) || self::safeCssScalar((string) $value) === null) {
            throw new \InvalidArgumentException("{$subject} must be a safe CSS scalar or token reference.");
        }
    }

    private static function validateTypedValue(string $type, mixed $value, string $name): void
    {
        if (is_array($value)) return;
        $string = trim((string) $value);
        $valid = match ($type) {
            'color' => preg_match('/^(#[0-9a-f]{3,8}|(?:rgb|rgba|hsl|hsla)\([0-9.,%\s-]+\)|transparent|currentColor)$/i', $string) === 1,
            'font_weight' => preg_match('/^(?:[1-9]00|normal|bold|bolder|lighter)$/', $string) === 1,
            'font_size', 'letter_spacing', 'spacing', 'sizing', 'radius', 'breakpoint' => preg_match('/^-?(?:\d+\.?\d*|\.\d+)(?:px|rem|em|%|vw|vh|ch|ex)$/', $string) === 1 || in_array($string, ['0', 'auto', 'none'], true),
            'line_height' => preg_match('/^(?:\d+\.?\d*|\.\d+)(?:px|rem|em|%)?$/', $string) === 1 || $string === 'normal',
            default => true,
        };
        if (!$valid) throw new \InvalidArgumentException("Token [{$name}] has an invalid {$type} value.");
    }

    private static function safeCssScalar(string $value): ?string
    {
        $value = trim($value);
        if ($value === '' || strlen($value) > 300) return null;
        if (preg_match('~(?:url\s*\(|var\s*\(|expression\s*\(|javascript:|@import|[;{}<>\\\\"\'])~i', $value) === 1) return null;
        return preg_match('~^[a-zA-Z0-9\s#%,\-_.()/+]+$~', $value) === 1 ? $value : null;
    }

    private static function assertSafeName(mixed $name, string $subject): void
    {
        if (!is_string($name) || preg_match('/^[a-z][a-z0-9]*(?:[._-][a-z0-9]+)*$/', $name) !== 1) {
            throw new \InvalidArgumentException("{$subject} name must be a safe identifier.");
        }
    }

    /** @param array<string, mixed> $value @param list<string> $keys */
    private static function assertExactKeys(array $value, array $keys, string $subject): void
    {
        self::assertAllowedKeys($value, $keys, $subject);
        foreach ($keys as $key) {
            if (!array_key_exists($key, $value)) throw new \InvalidArgumentException("{$subject} requires [{$key}].");
        }
    }

    /** @param array<string, mixed> $value @param list<string> $keys */
    private static function assertAllowedKeys(array $value, array $keys, string $subject): void
    {
        foreach (array_keys($value) as $key) {
            if (!is_string($key) || !in_array($key, $keys, true)) {
                throw new \InvalidArgumentException("{$subject} contains unknown field [" . (is_string($key) ? $key : get_debug_type($key)) . '].');
            }
        }
    }
}
