<?php

declare(strict_types=1);

// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Messages are sent as JSON and escaped where they are shown.

namespace NCanvas\Engine\Tailwind;

/**
 * A resolved Tailwind v4 theme: the `@theme` variable set that utilities read.
 *
 * Layers, lowest to highest precedence:
 *   1. Tailwind's own default `@theme` (verbatim, from the installed release)
 *   2. the NCanvas semantic layer (primary/surface/foreground/muted/…)
 *   3. the website's authored overrides
 *
 * `dark` holds the subset re-pointed inside `.dark`, which is what makes the
 * `dark:` variant work without a second token system.
 */
final class TailwindTheme
{
    /** @var array<string, string> */
    public readonly array $variables;

    /** @var array<string, string> */
    public readonly array $dark;

    /** @var array<string, array<string, mixed>> */
    public readonly array $namespaces;

    /** @var list<string> */
    public readonly array $semanticOrder;

    /**
     * Tailwind's own `@keyframes` (name => minified body), in its order. Not
     * authorable: an override only re-points `--animate-*` at one of them.
     *
     * @var array<string, string>
     */
    public readonly array $keyframes;

    /**
     * @param array<string, string> $variables
     * @param array<string, string> $dark
     * @param array<string, array<string, mixed>> $namespaces
     * @param list<string> $semanticOrder
     * @param array<string, string> $keyframes
     */
    private function __construct(array $variables, array $dark, array $namespaces, array $semanticOrder, array $keyframes)
    {
        $this->variables = $variables;
        $this->dark = $dark;
        $this->namespaces = $namespaces;
        $this->semanticOrder = $semanticOrder;
        $this->keyframes = $keyframes;
    }

    /** @var array<string, mixed>|null */
    private static ?array $base = null;

    /** @return array<string, mixed> */
    private static function base(): array
    {
        if (self::$base === null) {
            $path = dirname(__DIR__, 2) . '/resources/tailwind/theme.json';
            $raw = @file_get_contents($path);
            if ($raw === false) {
                throw new \RuntimeException(sprintf('Tailwind theme file missing: %s', $path));
            }
            /** @var array<string, mixed> $decoded */
            $decoded = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
            self::$base = $decoded;
        }

        return self::$base;
    }

    /** The NCanvas base theme with no website overrides applied. */
    public static function default(): self
    {
        return self::fromOverrides([], []);
    }

    /**
     * @param array<string, string> $overrides authored `--*` variables
     * @param array<string, string> $darkOverrides authored `--*` variables inside `.dark`
     */
    public static function fromOverrides(array $overrides, array $darkOverrides = []): self
    {
        $base = self::base();
        /** @var array<string, string> $defaults */
        $defaults = $base['defaults'] ?? [];
        /** @var array<string, string> $semantic */
        $semantic = $base['semantic'] ?? [];
        /** @var array<string, string> $semanticDark */
        $semanticDark = $base['semanticDark'] ?? [];
        /** @var array<string, array<string, mixed>> $namespaces */
        $namespaces = $base['namespaces'] ?? [];
        /** @var list<string> $semanticOrder */
        $semanticOrder = $base['semanticOrder'] ?? [];
        /** @var array<string, string> $keyframes */
        $keyframes = $base['keyframes'] ?? [];

        return new self(
            [...$defaults, ...$semantic, ...self::sanitize($overrides)],
            [...$semanticDark, ...self::sanitize($darkOverrides)],
            $namespaces,
            $semanticOrder,
            $keyframes,
        );
    }

    /**
     * Theme values are authored data that ends up inside a stylesheet, so every
     * name must be a plain custom property and every value must be free of
     * anything that could terminate a declaration or start a new rule.
     *
     * @param array<string, string> $values
     * @return array<string, string>
     */
    private static function sanitize(array $values): array
    {
        $safe = [];
        foreach ($values as $name => $value) {
            if (!is_string($name) || preg_match('/^--[a-z0-9]+(?:-[a-z0-9]+)*$/i', $name) !== 1) {
                continue;
            }
            if (!is_string($value) && !is_int($value) && !is_float($value)) {
                continue;
            }
            $string = trim((string) $value);
            if ($string === '' || strlen($string) > 500) {
                continue;
            }
            if (preg_match('~[;{}<>\\\\]|@import|javascript:|expression\s*\(|url\s*\(~i', $string) === 1) {
                continue;
            }
            $safe[$name] = $string;
        }

        return $safe;
    }

    public function has(string $variable): bool
    {
        return isset($this->variables[$variable]);
    }

    public function value(string $variable): ?string
    {
        return $this->variables[$variable] ?? null;
    }

    /** Resolved pixel width of a breakpoint, used to order and emit media queries. */
    public function breakpointPx(string $name): ?float
    {
        $raw = $this->variables['--breakpoint-' . $name] ?? null;
        if ($raw === null) {
            return null;
        }
        if (preg_match('/^(-?\d+(?:\.\d+)?)(rem|px|em)?$/', trim($raw), $match) !== 1) {
            return null;
        }
        $number = (float) $match[1];

        return ($match[2] ?? 'px') === 'px' ? $number : $number * 16;
    }

    /** Names available in a theme namespace, e.g. `color` => ['red-500', 'primary', …]. */
    public function namesIn(string $namespace): array
    {
        $prefix = '--' . $namespace . '-';
        $names = [];
        foreach (array_keys($this->variables) as $variable) {
            if (!str_starts_with($variable, $prefix) || str_contains(substr($variable, strlen($prefix)), '--')) {
                continue;
            }
            $names[] = substr($variable, strlen($prefix));
        }
        sort($names, SORT_NATURAL);

        return $names;
    }

    /**
     * The `:root` (and `.dark`) custom-property block every rendering surface
     * prepends to the compiled utilities.
     */
    public function toCss(): string
    {
        $root = [];
        foreach ($this->variables as $name => $value) {
            $root[] = $name . ':' . $value;
        }
        $css = ':root,:host{' . implode(';', $root) . '}';

        if ($this->dark !== []) {
            $dark = [];
            foreach ($this->dark as $name => $value) {
                $dark[] = $name . ':' . $value;
            }
            $css .= '.dark{' . implode(';', $dark) . '}';
        }

        return $css;
    }
}
