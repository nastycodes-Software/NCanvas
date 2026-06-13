<?php

declare(strict_types=1);

namespace NCanvas\Engine\Tailwind;

/**
 * Parses Tailwind class strings into resolved utilities.
 *
 * Resolution is theme-aware because Tailwind itself is: `text-lg` is a font
 * size only because `--text-lg` exists, and `text-primary` is a colour only
 * because `--color-primary` does. Polymorphic families therefore try their
 * candidate specs in order and take the first that the theme can satisfy.
 */
final class TailwindParser
{
    private TailwindRegistry $registry;
    private TailwindTheme $theme;

    /** @var array<string, Utility> */
    private array $cache = [];

    public function __construct(?TailwindTheme $theme = null, ?TailwindRegistry $registry = null)
    {
        $this->registry = $registry ?? TailwindRegistry::instance();
        $this->theme = $theme ?? TailwindTheme::default();
    }

    /**
     * @return list<Utility>
     */
    public function parseList(string $classes): array
    {
        $utilities = [];
        foreach (preg_split('/\s+/', trim($classes)) ?: [] as $token) {
            if ($token === '') {
                continue;
            }
            $utilities[] = $this->parse($token);
        }

        return $utilities;
    }

    public function parse(string $token): Utility
    {
        return $this->cache[$token] ??= $this->parseUncached($token);
    }

    private function parseUncached(string $token): Utility
    {
        $raw = $token;
        $important = false;
        if (str_ends_with($token, '!')) {
            $important = true;
            $token = substr($token, 0, -1);
        } elseif (str_starts_with($token, '!')) {
            $important = true;
            $token = substr($token, 1);
        }

        $segments = self::splitTopLevel($token, ':');
        $base = array_pop($segments);
        $variants = $segments;
        if ($base === null || $base === '') {
            return Utility::unknown($raw, $variants);
        }
        foreach ($variants as $variant) {
            if (!$this->isKnownVariant($variant)) {
                return Utility::unknown($raw, $variants);
            }
        }

        // A top-level slash is ambiguous: it is a fraction in `w-1/2` but an
        // opacity/line-height modifier in `bg-primary/50`. The whole base is
        // tried first so fractions keep winning, and only a base that cannot
        // resolve on its own is re-read as value + modifier.
        $direct = $this->resolveBase($base, null, $raw, $variants, $important);
        if ($direct !== null) {
            return $direct;
        }

        $parts = self::splitTopLevel($base, '/');
        if (count($parts) > 1) {
            $modifier = array_pop($parts);
            $resolved = $this->resolveBase(implode('/', $parts), $modifier, $raw, $variants, $important);
            if ($resolved !== null) {
                return $resolved;
            }
        }

        return Utility::unknown($raw, $variants);
    }

    private function isKnownVariant(string $variant): bool
    {
        if (isset($this->registry->variants[$variant])) {
            return true;
        }
        foreach (array_keys($this->registry->functionalVariants) as $name) {
            if (str_starts_with($variant, $name . '-[') && str_ends_with($variant, ']')) {
                return true;
            }
        }
        // `data-[state=open]` style variants without brackets, e.g. `aria-expanded`.
        foreach (['aria', 'data'] as $name) {
            if (preg_match('/^' . $name . '-[a-z0-9-]+$/', $variant) === 1) {
                return true;
            }
        }

        return false;
    }

    private function resolveBase(string $base, ?string $modifier, string $raw, array $variants, bool $important): ?Utility
    {
        $negative = false;
        if (str_starts_with($base, '-')) {
            $negative = true;
            $base = substr($base, 1);
        }

        if (!$negative && isset($this->registry->statics[$base])) {
            $definition = $this->registry->statics[$base];
            /** @var array<string, string> $css */
            $css = $definition['css'];

            return new Utility($raw, $variants, $important, false, false, null, $base, null, (int) $definition['order'], $css, null, true);
        }

        [$family, $value, $arbitrary] = $this->splitFamily($base);
        if ($family === null) {
            return null;
        }

        foreach ($this->registry->specsFor($family) as $spec) {
            $declarations = $this->declarationsFor($spec, $value, $negative, $arbitrary, $modifier);
            if ($declarations === null) {
                continue;
            }
            if ($important) {
                foreach ($declarations as $property => $declaration) {
                    $declarations[$property] = $declaration . ' !important';
                }
            }

            return new Utility(
                $raw,
                $variants,
                $important,
                $negative,
                $arbitrary,
                $modifier,
                $family,
                $value,
                (int) $spec['order'],
                $declarations,
                $this->selectorSuffixFor($spec),
                true,
            );
        }

        return null;
    }

    /**
     * @return array{0: ?string, 1: ?string, 2: bool} family, value, isArbitrary
     */
    private function splitFamily(string $base): array
    {
        // Arbitrary values (`p-[13px]`) and CSS-variable shorthands (`bg-(--brand)`)
        // are terminal, so the family is everything before the opening bracket.
        foreach ([['[', ']'], ['(', ')']] as [$open, $close]) {
            $position = strpos($base, $open);
            if ($position !== false && str_ends_with($base, $close)) {
                $family = rtrim(substr($base, 0, $position), '-');
                $value = substr($base, $position + 1, -1);
                if ($open === '(') {
                    $value = 'var(' . $value . ')';
                }

                return $this->registry->hasFamily($family) ? [$family, $value, true] : [null, null, false];
            }
        }

        if ($this->registry->hasFamily($base)) {
            return [$base, '', false];
        }

        // Longest family prefix wins, so `border-t-2` resolves against the
        // `border-t` family rather than `border` with the value `t-2`.
        $dashes = [];
        for ($index = 0, $length = strlen($base); $index < $length; $index++) {
            if ($base[$index] === '-') {
                $dashes[] = $index;
            }
        }
        for ($index = count($dashes) - 1; $index >= 0; $index--) {
            $position = $dashes[$index];
            $family = substr($base, 0, $position);
            if ($family !== '' && $this->registry->hasFamily($family)) {
                return [$family, substr($base, $position + 1), false];
            }
        }

        return [null, null, false];
    }

    private function selectorSuffixFor(array $spec): ?string
    {
        if (($spec['childSelector'] ?? false) === true) {
            return '& > * + *';
        }
        $forced = $spec['forceSelector'] ?? null;

        return is_string($forced) ? $forced : null;
    }

    /**
     * @param array<string, mixed> $spec
     * @return array<string, string>|null null when this spec cannot express the value
     */
    private function declarationsFor(array $spec, ?string $value, bool $negative, bool $arbitrary, ?string $modifier): ?array
    {
        if (($spec['special'] ?? null) === 'container') {
            return $value === '' ? ['width' => '100%'] : null;
        }
        if ($negative && ($spec['negative'] ?? false) !== true) {
            return null;
        }

        $resolved = $this->resolveValue($spec, $value ?? '', $negative, $arbitrary, $modifier);
        if ($resolved === null) {
            return null;
        }
        [$css, $extra] = $resolved;

        if (is_string($spec['wrap'] ?? null) && $css !== '') {
            $css = str_replace('{value}', $css, $spec['wrap']);
        }

        $declarations = [];
        $gradientStop = $spec['gradientStop'] ?? null;
        if (is_string($gradientStop)) {
            return $this->gradientStopDeclarations($gradientStop, $css);
        }

        $compose = $spec['compose'] ?? null;
        if (is_string($compose) && isset($this->registry->composeGroups[$compose])) {
            /** @var list<string> $vars */
            $vars = $spec['composeVar'] ?? [];
            foreach ($vars as $variable) {
                $declarations[$variable] = $css;
            }
            $group = $this->registry->composeGroups[$compose];
            $declarations[$group['property']] = $group['template'];

            return [...$declarations, ...$extra];
        }

        /** @var list<string> $properties */
        $properties = $spec['css'] ?? [];
        // An empty main value means the resolved value chose its own property
        // (see backgroundArbitrary) and carries it in the paired declarations.
        if ($css !== '') {
            foreach ($properties as $property) {
                $declarations[$property] = $css;
            }
        }

        return [...$declarations, ...$extra];
    }

    /**
     * An arbitrary `bg-[…]` value.
     *
     * Tailwind's data-type hints decide the property: `bg-[image:…]` and a bare
     * gradient function are background images, `bg-[size:…]` / `bg-[length:…]`
     * is background-size and `bg-[position:…]` is background-position. Anything
     * else is a URL. The hinted declaration travels as a paired declaration
     * with an empty main value, which the caller leaves out.
     *
     * @return array{0: string, 1: array<string, string>}
     */
    private static function backgroundArbitrary(string $literal): array
    {
        if (preg_match('/^(image|size|length|position):(.+)$/s', $literal, $match) === 1) {
            $value = $match[2];
            return match ($match[1]) {
                'image' => [$value, []],
                'position' => ['', ['background-position' => $value]],
                default => ['', ['background-size' => $value]],
            };
        }
        if (preg_match('/^(?:repeating-)?(?:linear|radial|conic)-gradient\(/', $literal) === 1 || str_starts_with($literal, 'url(')) {
            return [$literal, []];
        }

        return ['url("' . $literal . '")', []];
    }

    /** @return array<string, string> */
    private function gradientStopDeclarations(string $stop, string $color): array
    {
        $from = 'var(--nc-gradient-from, transparent)';
        $via = 'var(--nc-gradient-via, transparent)';
        $to = 'var(--nc-gradient-to, transparent)';

        return match ($stop) {
            'from' => ['--nc-gradient-from' => $color, '--nc-gradient-stops' => $from . ', ' . $to],
            'via' => ['--nc-gradient-via' => $color, '--nc-gradient-stops' => $from . ', ' . $via . ', ' . $to],
            default => ['--nc-gradient-to' => $color],
        };
    }

    /**
     * @param array<string, mixed> $spec
     * @return array{0: string, 1: array<string, string>}|null resolved value plus any paired declarations
     */
    private function resolveValue(array $spec, string $value, bool $negative, bool $arbitrary, ?string $modifier): ?array
    {
        if ($arbitrary) {
            $literal = self::normalizeArbitrary($value);
            if ($literal === null || !$this->arbitraryMatches($spec, $literal)) {
                return null;
            }
            $kind = $spec['kind'] ?? 'raw';
            if ($kind === 'color') {
                return [$this->applyOpacity($literal, $modifier), []];
            }
            if ($kind === 'url') {
                return self::backgroundArbitrary($literal);
            }
            if ($kind === 'content') {
                return [str_starts_with($literal, '"') ? $literal : '"' . $literal . '"', []];
            }
            if ($kind === 'ring') {
                return ['0 0 0 ' . $literal . ' var(--nc-ring-color, currentColor)', []];
            }

            return [$negative ? self::negate($literal) : $literal, []];
        }

        /** @var array<string, string> $keywords */
        $keywords = $spec['keywords'] ?? [];
        if ($value !== '' && isset($keywords[$value])) {
            return [$keywords[$value], []];
        }

        if ($value === '') {
            if (is_string($spec['bare'] ?? null)) {
                return [$spec['bare'], []];
            }
            if (($spec['bareTheme'] ?? false) === true) {
                $variable = '--' . ($spec['namespace'] ?? '');
                return $this->theme->has($variable) ? ['var(' . $variable . ')', []] : null;
            }

            return null;
        }

        return match ($spec['kind'] ?? 'raw') {
            'spacing' => $this->resolveSpacing($spec, $value, $negative),
            'color' => $this->resolveColor($value, $modifier),
            'theme' => $this->resolveTheme($spec, $value, $modifier),
            'themeOrSpacing' => $this->resolveTheme($spec, $value, $modifier) ?? $this->resolveSpacing($spec, $value, $negative),
            'px' => self::isInteger($value) ? [($negative ? '-' : '') . $value . 'px', []] : null,
            'percent' => self::isNumeric($value) ? [($negative ? '-' : '') . $value . '%', []] : null,
            'degree' => self::isNumeric($value) ? [($negative ? '-' : '') . $value . 'deg', []] : null,
            'ms' => self::isInteger($value) ? [$value . 'ms', []] : null,
            'number' => self::isNumeric($value) ? [($negative ? '-' : '') . $value, []] : null,
            'integer' => self::isInteger($value) ? [($negative ? '-' : '') . $value, []] : null,
            'span' => self::isInteger($value) ? ['span ' . $value . ' / span ' . $value, []] : null,
            'gridTemplate' => self::isInteger($value) ? ['repeat(' . $value . ', minmax(0, 1fr))', []] : null,
            'ratio' => $this->resolveRatio($spec, $value),
            'ring' => self::isInteger($value) ? ['0 0 0 ' . $value . 'px var(--nc-ring-color, currentColor)', []] : null,
            default => null,
        };
    }

    /**
     * @param array<string, mixed> $spec
     * @return array{0: string, 1: array<string, string>}|null
     */
    private function resolveSpacing(array $spec, string $value, bool $negative): ?array
    {
        if (($spec['fractions'] ?? false) === true && preg_match('~^(\d+)/(\d+)$~', $value, $match) === 1 && (int) $match[2] !== 0) {
            $percentage = ((int) $match[1] / (int) $match[2]) * 100;

            return [($negative ? '-' : '') . rtrim(rtrim(number_format($percentage, 6, '.', ''), '0'), '.') . '%', []];
        }
        if (($spec['containers'] ?? false) === true && $this->theme->has('--container-' . $value)) {
            return ['var(--container-' . $value . ')', []];
        }
        if (!self::isNumeric($value)) {
            return null;
        }
        if ((float) $value === 0.0) {
            return ['0px', []];
        }

        return ['calc(var(--spacing) * ' . ($negative ? '-' : '') . $value . ')', []];
    }

    /** @return array{0: string, 1: array<string, string>}|null */
    private function resolveColor(string $value, ?string $modifier): ?array
    {
        $literal = match ($value) {
            'transparent' => 'transparent',
            'current' => 'currentColor',
            'inherit' => 'inherit',
            default => null,
        };
        if ($literal !== null) {
            return [$literal, []];
        }
        if (!$this->theme->has('--color-' . $value)) {
            return null;
        }

        return [$this->applyOpacity('var(--color-' . $value . ')', $modifier), []];
    }

    /**
     * @param array<string, mixed> $spec
     * @return array{0: string, 1: array<string, string>}|null
     */
    private function resolveTheme(array $spec, string $value, ?string $modifier): ?array
    {
        $namespace = $spec['namespace'] ?? null;
        if (!is_string($namespace)) {
            return null;
        }
        $variable = '--' . $namespace . '-' . $value;
        if (!$this->theme->has($variable)) {
            return null;
        }

        $extra = [];
        if (($spec['lineHeight'] ?? false) === true) {
            if ($modifier !== null) {
                $paired = $this->resolveLineHeightModifier($modifier);
                if ($paired !== null) {
                    $extra['line-height'] = $paired;
                }
            } elseif ($this->theme->has($variable . '--line-height')) {
                $extra['line-height'] = 'var(' . $variable . '--line-height)';
            }
        }

        return ['var(' . $variable . ')', $extra];
    }

    private function resolveLineHeightModifier(string $modifier): ?string
    {
        if ($this->theme->has('--leading-' . $modifier)) {
            return 'var(--leading-' . $modifier . ')';
        }
        if (self::isNumeric($modifier)) {
            return 'calc(var(--spacing) * ' . $modifier . ')';
        }

        return null;
    }

    /**
     * @param array<string, mixed> $spec
     * @return array{0: string, 1: array<string, string>}|null
     */
    private function resolveRatio(array $spec, string $value): ?array
    {
        $namespace = $spec['namespace'] ?? null;
        if (is_string($namespace) && $this->theme->has('--' . $namespace . '-' . $value)) {
            return ['var(--' . $namespace . '-' . $value . ')', []];
        }
        if (preg_match('~^(\d+)/(\d+)$~', $value, $match) === 1) {
            return [$match[1] . ' / ' . $match[2], []];
        }

        return null;
    }

    private function applyOpacity(string $color, ?string $modifier): string
    {
        if ($modifier === null || !self::isNumeric($modifier)) {
            return $color;
        }

        return 'color-mix(in oklab, ' . $color . ' ' . $modifier . '%, transparent)';
    }

    /** @param array<string, mixed> $spec */
    private function arbitraryMatches(array $spec, string $value): bool
    {
        $expected = $spec['arbitrary'] ?? null;
        if ($expected === null) {
            return false;
        }
        if ($expected === 'any' || str_starts_with($value, 'var(')) {
            return true;
        }
        $isColour = self::looksLikeColor($value);

        return match ($expected) {
            'color' => $isColour,
            'length' => !$isColour && preg_match('~^-?(?:\d|\.|calc\(|min\(|max\(|clamp\(|auto$|100%$)~i', $value) === 1,
            'number' => !$isColour && preg_match('~^-?(?:\d+\.?\d*|\.\d+)$~', $value) === 1,
            default => false,
        };
    }

    private static function looksLikeColor(string $value): bool
    {
        return preg_match('~^(#[0-9a-f]{3,8}$|(?:rgb|rgba|hsl|hsla|oklch|oklab|lab|lch|color|color-mix)\()~i', $value) === 1
            || in_array(strtolower($value), ['transparent', 'currentcolor', 'inherit', 'black', 'white'], true);
    }

    /**
     * Arbitrary values use `_` for spaces (Tailwind's convention) and must not
     * be able to break out of the declaration they land in.
     */
    private static function normalizeArbitrary(string $value): ?string
    {
        if ($value === '' || strlen($value) > 300) {
            return null;
        }
        if (preg_match('~[;{}<>"]|@import|javascript:|expression\s*\(~i', $value) === 1) {
            return null;
        }
        // Tailwind spells spaces as `_`, an escaped `\_` stays a literal
        // underscore — and inside `url(…)` every underscore is literal, because
        // a file name is not prose (`asset_1-photo.jpg` must stay itself).
        $parts = preg_split('~(url\([^)]*\))~i', $value, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [$value];
        foreach ($parts as $index => $part) {
            if ($index % 2 === 1) {
                continue;
            }
            $part = str_replace('\\_', "\0", $part);
            $part = str_replace('_', ' ', $part);
            $parts[$index] = str_replace("\0", '_', $part);
        }
        $value = implode('', $parts);
        if (substr_count($value, '(') !== substr_count($value, ')')) {
            return null;
        }

        return trim(self::spaceMath($value));
    }

    /** The CSS math functions, inside which `+` and `-` are operators ({@see spaceMath()}). */
    private const MATH_FUNCTIONS = [
        'calc', 'min', 'max', 'clamp', 'round', 'mod', 'rem', 'abs', 'sign',
        'sin', 'cos', 'tan', 'asin', 'acos', 'atan', 'atan2', 'pow', 'sqrt', 'hypot', 'log', 'exp',
    ];

    /**
     * Spaces around the `+` and `-` of a calculation, the way Tailwind reads
     * an arbitrary value: `calc(100dvh-4.5rem)` becomes
     * `calc(100dvh - 4.5rem)`. A browser takes `+` and `-` in `calc()`,
     * `min()`, `max()`, `clamp()` … only as operators with a space on each
     * side and drops the whole declaration otherwise, so the unspaced form
     * never drew anything.
     *
     * Only an operator is spaced — a `+` or `-` inside a math function (or a
     * bare parenthesis within one) that follows a number, its unit or a
     * closing parenthesis. A sign stays a sign (`calc(-1*x)`, `min(-2px,…)`,
     * `1e-3`), a name stays whole (`min-content`), and the arguments of any
     * other function are left alone (`var(--rhythm-section)`,
     * `env(safe-area-inset-bottom)`, `minmax(0,1fr)`). Every other character
     * is copied as it is — `*`, `/` and commas need no space — so a value
     * that was valid before comes out byte for byte the same.
     */
    private static function spaceMath(string $value): string
    {
        if (!str_contains($value, '(') || strpbrk($value, '+-') === false) {
            return $value;
        }
        $out = '';
        $math = [];
        for ($index = 0, $length = strlen($value); $index < $length; $index++) {
            $character = $value[$index];
            if ($character === '(') {
                // The function this parenthesis opens (a leading `-` is its
                // sign); a bare parenthesis groups within its parent.
                $name = strtolower(ltrim(preg_match('~[a-z0-9-]*$~i', $out, $match) === 1 ? $match[0] : '', '-'));
                $math[] = $name === '' ? end($math) === true : in_array($name, self::MATH_FUNCTIONS, true);
            } elseif ($character === ')') {
                array_pop($math);
            } elseif (($character === '+' || $character === '-') && end($math) === true && self::followsOperand($out)) {
                $out .= (str_ends_with($out, ' ') ? '' : ' ') . $character . (($value[$index + 1] ?? ' ') === ' ' ? '' : ' ');
                continue;
            }
            $out .= $character;
        }

        return $out;
    }

    /**
     * Whether a `+` or `-` after this text is an operator: the text ends in a
     * closing parenthesis or a number (with its unit or percent sign) — not
     * in the start of an argument, another operator, a name, or the `e` of a
     * number's exponent.
     */
    private static function followsOperand(string $before): bool
    {
        $before = rtrim($before);

        return str_ends_with($before, ')')
            || (preg_match('~(?:^|[^a-z0-9_.-])[+-]?(?:\d+\.?\d*|\.\d+)(?:e[+-]?\d+)?(?:%|[a-z]+)?$~i', $before) === 1 && preg_match('~\d[e]$~i', $before) !== 1);
    }

    private static function negate(string $value): string
    {
        return str_starts_with($value, '-') ? substr($value, 1) : 'calc(' . $value . ' * -1)';
    }

    private static function isNumeric(string $value): bool
    {
        return preg_match('~^(?:\d+\.?\d*|\.\d+)$~', $value) === 1;
    }

    private static function isInteger(string $value): bool
    {
        return preg_match('~^\d+$~', $value) === 1;
    }

    /**
     * Split on a delimiter that appears outside `[]` and `()`, so bracketed
     * values such as `data-[state=open]:` or `w-[calc(1px_+_2px)]` stay intact.
     *
     * @return list<string>
     */
    public static function splitTopLevel(string $value, string $delimiter): array
    {
        $segments = [];
        $depth = 0;
        $current = '';
        for ($index = 0, $length = strlen($value); $index < $length; $index++) {
            $character = $value[$index];
            if ($character === '[' || $character === '(') {
                $depth++;
            } elseif ($character === ']' || $character === ')') {
                $depth = max(0, $depth - 1);
            }
            if ($character === $delimiter && $depth === 0) {
                $segments[] = $current;
                $current = '';
                continue;
            }
            $current .= $character;
        }
        $segments[] = $current;

        return $segments;
    }
}
