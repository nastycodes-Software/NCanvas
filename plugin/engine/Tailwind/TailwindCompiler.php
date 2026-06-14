<?php

declare(strict_types=1);

namespace NCanvas\Engine\Tailwind;

/**
 * Compiles a set of authored Tailwind classes into CSS.
 *
 * Tailwind's own build step discovers classes by scanning source files, which
 * cannot work for documents that live in a database. NCanvas inverts it: the
 * document *is* the class source, every rendering surface collects the classes
 * it is about to render, and this compiler emits exactly their CSS. No build
 * step, no npm, no scanning — and no way for a published page to reference a
 * class whose CSS was never generated.
 */
final class TailwindCompiler
{
    private TailwindRegistry $registry;
    private TailwindTheme $theme;
    private TailwindParser $parser;

    public function __construct(?TailwindTheme $theme = null, ?TailwindParser $parser = null, ?TailwindRegistry $registry = null)
    {
        $this->registry = $registry ?? TailwindRegistry::instance();
        $this->theme = $theme ?? TailwindTheme::default();
        $this->parser = $parser ?? new TailwindParser($this->theme, $this->registry);
    }

    public function theme(): TailwindTheme
    {
        return $this->theme;
    }

    public function parser(): TailwindParser
    {
        return $this->parser;
    }

    /**
     * Full stylesheet for a rendering surface: theme variables, the base layer,
     * then the utilities used by the collected classes.
     *
     * @param iterable<string> $classNames
     */
    public function compileStylesheet(iterable $classNames, bool $includeBase = true): string
    {
        $css = $this->theme->toCss();
        if ($includeBase) {
            $css .= self::baseLayer();
        }

        return $css . $this->compileUtilities($classNames);
    }

    /**
     * @param iterable<string> $classNames individual class tokens or whole class strings
     */
    public function compileUtilities(iterable $classNames): string
    {
        $seen = [];
        $rules = [];
        $sequence = 0;
        $hasContainer = false;
        $keyframes = [];
        $slots = [];

        foreach ($classNames as $classString) {
            foreach ($this->parser->parseList((string) $classString) as $utility) {
                if (!$utility->known || isset($seen[$utility->raw])) {
                    continue;
                }
                $seen[$utility->raw] = true;
                if ($utility->family === 'container' && $utility->variants === []) {
                    $hasContainer = true;
                }
                $rule = $this->ruleFor($utility, $sequence++);
                if ($rule !== null) {
                    $rules[] = $rule;
                    $slots += array_intersect_key($this->registry->composeSlots, $utility->declarations);
                    foreach ($this->keyframesUsedBy($utility) as $name) {
                        $keyframes[$name] = true;
                    }
                }
            }
        }

        usort($rules, static fn (array $a, array $b): int =>
            $a['order'] <=> $b['order']
            ?: $a['variantWeight'] <=> $b['variantWeight']
            ?: $a['sequence'] <=> $b['sequence']);

        $css = '';
        $openCondition = null;
        foreach ($rules as $rule) {
            if ($rule['condition'] !== $openCondition) {
                if ($openCondition !== null) {
                    $css .= str_repeat('}', substr_count($openCondition, '{'));
                }
                $openCondition = $rule['condition'];
                $css .= $openCondition ?? '';
            }
            $css .= $rule['selector'] . '{' . $rule['declarations'] . '}';
        }
        if ($openCondition !== null) {
            $css .= str_repeat('}', substr_count($openCondition, '{'));
        }

        return $css . ($hasContainer ? $this->containerRules() : '') . $this->keyframeRules($keyframes) . self::slotRules($slots);
    }

    /**
     * Registers the compose slots a stylesheet sets as not inherited.
     *
     * Custom properties inherit by default, so a parent's `translate-x-4`
     * would also move every child that has a `translate-y-*` of its own.
     *
     * @param array<string, true> $slots
     */
    private static function slotRules(array $slots): string
    {
        $css = '';
        foreach (array_keys($slots) as $slot) {
            $css .= '@property ' . $slot . '{syntax:"*";inherits:false}';
        }

        return $css;
    }

    /**
     * Theme keyframes an `animation` declaration names, through `var(--animate-*)`.
     *
     * `animate-pulse` compiles to `animation:var(--animate-pulse)`, and the
     * theme's `pulse 2s …` names a `@keyframes pulse` that a page has to carry
     * itself — without it the declaration is valid and nothing moves. Reading
     * the resolved value rather than the class name also covers a re-pointed
     * `--animate-*` and `animate-[spin_2s_linear_infinite]`.
     *
     * @return list<string>
     */
    private function keyframesUsedBy(Utility $utility): array
    {
        $names = [];
        foreach ($utility->declarations as $property => $value) {
            if ($property === 'animation' || $property === 'animation-name') {
                $names = [...$names, ...$this->keyframeNames($value)];
            }
        }

        return $names;
    }

    /** @return list<string> */
    private function keyframeNames(string $value, int $depth = 0): array
    {
        $names = [];
        foreach (preg_split('/[^A-Za-z0-9_-]+/', $value) ?: [] as $token) {
            if (isset($this->theme->keyframes[$token])) {
                $names[] = $token;
            } elseif ($depth < 3 && str_starts_with($token, '--')) {
                $names = [...$names, ...$this->keyframeNames($this->theme->value($token) ?? '', $depth + 1)];
            }
        }

        return $names;
    }

    /** @param array<string, true> $used */
    private function keyframeRules(array $used): string
    {
        $css = '';
        foreach ($this->theme->keyframes as $name => $body) {
            if (isset($used[$name])) {
                $css .= '@keyframes ' . $name . '{' . $body . '}';
            }
        }

        return $css;
    }

    /**
     * @return array{order:int, variantWeight:int, sequence:int, condition:?string, selector:string, declarations:string}|null
     */
    private function ruleFor(Utility $utility, int $sequence): ?array
    {
        if ($utility->declarations === []) {
            return null;
        }

        $selector = '.' . self::escapeClassName($utility->raw);
        $conditions = [];
        $weight = 0;

        foreach ($utility->variants as $variant) {
            $definition = $this->variantDefinition($variant);
            if ($definition === null) {
                return null;
            }
            $weight = max($weight, (int) $definition['order']);
            if ($definition['type'] === 'media') {
                $condition = $this->mediaCondition($definition);
                if ($condition === null) {
                    return null;
                }
                $conditions[] = '@media ' . $condition . '{';
            } elseif ($definition['type'] === 'supports') {
                $conditions[] = '@supports ' . $definition['selector'] . '{';
            } else {
                $selector = str_replace('&', $selector, (string) $definition['selector']);
            }
        }

        if ($utility->selectorSuffix !== null) {
            $selector = str_replace('&', $selector, $utility->selectorSuffix);
        }

        $declarations = [];
        foreach ($utility->declarations as $property => $value) {
            $declarations[] = $property . ':' . $value;
        }

        return [
            'order' => $utility->order,
            'variantWeight' => $weight,
            'sequence' => $sequence,
            'condition' => $conditions === [] ? null : implode('', $conditions),
            'selector' => $selector,
            'declarations' => implode(';', $declarations),
        ];
    }

    /**
     * @return array{order:int, type:string, selector?:string, min?:string, max?:string, raw?:string}|null
     */
    private function variantDefinition(string $variant): ?array
    {
        $known = $this->registry->variants[$variant] ?? null;
        if ($known !== null) {
            /** @var array{order:int, type:string, selector?:string, min?:string, max?:string, raw?:string} $known */
            return $known;
        }

        foreach ($this->registry->functionalVariants as $name => $definition) {
            if (!str_starts_with($variant, $name . '-[') || !str_ends_with($variant, ']')) {
                continue;
            }
            $value = substr($variant, strlen($name) + 2, -1);
            $value = str_replace('_', ' ', $value);
            if (preg_match('~[;{}<>"\']~', $value) === 1) {
                return null;
            }
            if (str_contains((string) $definition['template'], '-{value}]')) {
                $value = self::quoteAttributeValue($value);
            }
            $rendered = str_replace('{value}', $value, (string) $definition['template']);

            return $definition['type'] === 'media'
                ? ['order' => (int) $definition['order'], 'type' => 'media', 'raw' => $rendered]
                : ['order' => (int) $definition['order'], 'type' => (string) $definition['type'], 'selector' => $rendered];
        }

        // Bracket-free attribute variants such as `aria-expanded` / `data-open`.
        foreach (['aria' => 850, 'data' => 860] as $name => $order) {
            if (preg_match('~^' . $name . '-([a-z0-9-]+)$~', $variant, $match) === 1) {
                return ['order' => $order, 'type' => 'selector', 'selector' => '&[' . $name . '-' . $match[1] . ']'];
            }
        }

        return null;
    }

    /**
     * `name=value` as a valid attribute selector body.
     *
     * An unquoted attribute value must be a CSS identifier. `data-[nc-motion-stage=2]`
     * is what an author writes (a class name cannot carry quotes), but
     * `[data-nc-motion-stage=2]` is invalid CSS and a browser drops the whole
     * selector — silently, inside `:is()`. Anything that is not an identifier
     * is therefore quoted on the way out; a `~=`/`^=`/`$=`/`*=`/`|=` operator
     * is kept.
     */
    public static function quoteAttributeValue(string $value): string
    {
        if (preg_match('/^([^=~^$*|]+)([~^$*|]?=)(.*)$/', $value, $match) !== 1) {
            return $value;
        }
        $operand = $match[3];
        if (preg_match('/^-?[A-Za-z_][A-Za-z0-9_-]*$/', $operand) === 1) {
            return $value;
        }

        return $match[1] . $match[2] . '"' . $operand . '"';
    }

    /** @param array{min?:string, max?:string, raw?:string} $definition */
    private function mediaCondition(array $definition): ?string
    {
        if (isset($definition['raw'])) {
            return $definition['raw'];
        }
        foreach (['min' => '>=', 'max' => '<'] as $key => $operator) {
            if (!isset($definition[$key])) {
                continue;
            }
            $value = $this->theme->value($definition[$key]);

            return $value === null ? null : '(width ' . $operator . ' ' . $value . ')';
        }

        return null;
    }

    private function containerRules(): string
    {
        $css = '';
        foreach ($this->registry->breakpointOrder as $name) {
            $value = $this->theme->value('--breakpoint-' . $name);
            if ($value !== null) {
                $css .= '@media (width >= ' . $value . '){.container{max-width:' . $value . '}}';
            }
        }

        return $css;
    }

    /**
     * Tailwind's Preflight, shipped as a resource so the published runtime never
     * needs node_modules. Refreshed by resources/tailwind/build-theme.php.
     */
    public static function baseLayer(): string
    {
        static $cached = null;
        if ($cached === null) {
            $path = dirname(__DIR__, 2) . '/resources/tailwind/preflight.css';
            $raw = @file_get_contents($path);
            $cached = ($raw === false ? '' : self::minify($raw)) . self::PAGE_GROUND;
        }

        return $cached;
    }

    /**
     * The page's own ground.
     *
     * Preflight deliberately leaves `body` transparent, which is right for an
     * app embedded in a host page but wrong for a published website: the
     * browser's canvas shows through, so a site rendered in a dark-mode browser
     * came out with a black background. A published page paints its own
     * surface from the theme, and an authored `bg-*` utility still wins because
     * utilities are emitted after the base layer.
     */
    private const PAGE_GROUND = 'body{background-color:var(--color-background);color:var(--color-foreground);font-family:var(--font-sans)}';

    private static function minify(string $css): string
    {
        $css = (string) preg_replace('~/\*.*?\*/~s', '', $css);
        $css = (string) preg_replace('~\s+~', ' ', $css);
        $css = (string) preg_replace('~\s*([{}:;,>])\s*~', '$1', $css);

        return trim(str_replace(';}', '}', $css));
    }

    /**
     * CSS.escape for the characters Tailwind class names actually contain
     * (`:`, `/`, `[`, `]`, `(`, `)`, `.`, `%`, `#`, `,`, `!`, `<`, `>`, `=`, `+`, `*`, `@`, spaces).
     */
    public static function escapeClassName(string $name): string
    {
        $escaped = '';
        foreach (str_split($name) as $index => $character) {
            // A leading digit cannot be backslash-escaped; it needs the hex form,
            // which is what makes `2xl:p-4` a usable selector.
            if ($index === 0 && $character >= '0' && $character <= '9') {
                $escaped .= '\\3' . $character . ' ';
                continue;
            }
            if (ord($character) > 127 || preg_match('~[a-zA-Z0-9_-]~', $character) === 1) {
                $escaped .= $character;
                continue;
            }
            $escaped .= '\\' . $character;
        }

        return $escaped;
    }
}
