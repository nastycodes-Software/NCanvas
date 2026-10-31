<?php

declare(strict_types=1);

namespace NCanvas\Engine\Blueprints\Design;

/**
 * Derives a complete, contrast-checked colour system from a few decisions.
 *
 * A website needs some thirty colours — surfaces, text on each of them, lines,
 * a signal colour with its hover and soft tint, a contrast band ("slab"),
 * status colours — and a person choosing colours should only have to decide
 * the few that carry meaning. A prepared palette and the owner's brand colours
 * end in the same {@see derive()} call, so the result is always complete and always legible:
 * text colours are pushed until they reach WCAG AA against every surface they
 * are drawn on, whatever colour went in.
 *
 * What a look may rely on, in both appearances (small text, 4.5:1
 * unless noted):
 * - `foreground` (7:1), `muted-foreground`, `subtle` and `primary-text` on
 *   `background`, `surface`, `surface-2` and `primary-soft`; `primary-text`
 *   also on an {@see ACCENT_TINT} tint of the signal colour over the page or
 *   the surface. `primary` itself is a fill (3:1), never small text.
 * - `primary-foreground` and `primary-muted` on `primary` and on
 *   `primary-surface`, the card surface of the signal band. Text on the
 *   signal colour is never translucent: the colour may have no contrast to
 *   spare.
 * - `slab-foreground` (7:1 on the band), `slab-muted` and `slab-accent` on
 *   `slab`, on `slab-surface`, on a {@see BAND_TINT} tint of the band's text
 *   colour or an {@see ACCENT_TINT} tint of its accent over either, and on
 *   the band laid over the page at {@see BAND_ALPHA} (a see-through sticky
 *   header).
 *
 * The same roles are derived for the dark appearance, so a theme can offer
 * light and dark without anyone picking a second palette.
 */
final class PaletteGenerator
{
    /**
     * The strongest see-through tint of an accent colour that text in that
     * colour is set on: a tag (`bg-primary/15`, `bg-slab-accent/10`), maybe
     * over a faint glow of the same colour.
     */
    public const ACCENT_TINT = 0.2;

    /** The strongest tint of the band's text colour laid under band text (a tag: `bg-slab-foreground/10`). */
    public const BAND_TINT = 0.1;

    /** How see-through the band may be where it carries text (a sticky header: `bg-slab/80`). */
    public const BAND_ALPHA = 0.8;

    private const INK = '#0b0f19';

    /**
     * The canonical derivation.
     *
     * @param array{
     *   primary: string,
     *   accent?: ?string,
     *   neutral_hue?: ?float,
     *   neutral_chroma?: ?float,
     *   paper?: ?float,
     *   slab?: ?string,
     *   contrast?: ?string,
     *   vividness?: ?string,
     *   overrides?: array<string, string>
     * } $spec
     * @return array{light: array<string, string>, dark: array<string, string>}
     */
    public function derive(array $spec): array
    {
        $primary = ColorMath::normalizeHex($spec['primary']);
        $accentInput = isset($spec['accent']) && ColorMath::isHex($spec['accent']) ? ColorMath::normalizeHex($spec['accent']) : null;
        [$pl, $pc, $ph] = ColorMath::hexToOklch($primary);

        $contrast = in_array($spec['contrast'] ?? null, ['soft', 'normal', 'high'], true) ? $spec['contrast'] : 'normal';
        $vividness = in_array($spec['vividness'] ?? null, ['muted', 'normal', 'vivid'], true) ? $spec['vividness'] : 'normal';

        // Neutrals lean slightly towards the brand hue unless a temperature was
        // chosen: greys that share the signal colour's undertone read as
        // designed, pure greys next to a saturated colour read as unfinished.
        $neutralHue = isset($spec['neutral_hue']) ? (float) $spec['neutral_hue'] : $ph;
        $neutralChroma = isset($spec['neutral_chroma']) ? max(0.0, (float) $spec['neutral_chroma']) : min(0.018, $pc * 0.09);
        $paper = isset($spec['paper']) ? max(0.9, min(1.0, (float) $spec['paper'])) : 1.0;

        if ($vividness === 'vivid') {
            $primary = ColorMath::oklchToHex($pl, min(0.32, $pc * 1.15 + 0.02), $ph);
        } elseif ($vividness === 'muted') {
            $primary = ColorMath::oklchToHex($pl, $pc * 0.7, $ph);
        }
        $chosenPrimary = $primary;

        $n = static fn (float $l, float $chromaFactor = 1.0): string => ColorMath::oklchToHex($l, $neutralChroma * $chromaFactor, $neutralHue);

        $inkL = match ($contrast) { 'high' => 0.14, 'soft' => 0.3, default => 0.2 };
        $background = $paper >= 0.999 ? '#ffffff' : $n($paper, 0.6);
        $neutrals = self::neutrals($paper, true, $n, $contrast);

        // The signal colour must carry white (or ink) text as a button and be
        // a visible fill on the page.
        $signal = self::signal($primary, $background, true);
        [, $pc] = ColorMath::hexToOklch($signal['primary']);

        $accent = ColorMath::ensureContrast($accentInput ?? $signal['primary'], $background, 3.0);

        $light = [
            'background' => $background,
            'foreground' => $n($inkL, 1.4),
            'surface' => $neutrals['surface'],
            'surface-2' => $neutrals['surface-2'],
            'muted' => $neutrals['muted'],
            'muted-foreground' => $n($contrast === 'high' ? 0.36 : 0.45, 1.2),
            'subtle' => $n(0.55, 1.1),
            'border' => $neutrals['border'],
            'line' => $neutrals['line'],
            'line-strong' => $neutrals['line-strong'],
            ...$signal,
            'primary-text' => $signal['primary'],
            'accent' => $accent,
            'accent-foreground' => ColorMath::onColor($accent),
            'secondary' => '',
            'secondary-foreground' => '',
            'success' => '#15803d',
            'success-foreground' => '#ffffff',
            'warning' => '#b45309',
            'warning-foreground' => '#ffffff',
            'danger' => '#b91c1c',
            'danger-foreground' => '#ffffff',
            // The slab is the contrast band (figures, the footer, a feature
            // card): a deep shade unless a band colour was chosen.
            ...self::band(
                isset($spec['slab']) && ColorMath::isHex($spec['slab'])
                    ? ColorMath::normalizeHex($spec['slab'])
                    : ColorMath::oklchToHex($contrast === 'high' ? 0.12 : 0.2, max($neutralChroma * 1.6, min(0.05, $pc * 0.22)), $neutralHue),
                $signal['primary'],
            ),
        ];

        // Explicit roles are laid over the derivation, and whatever depends
        // on them follows.
        $set = [];
        foreach ($spec['overrides'] ?? [] as $role => $value) {
            if (isset($light[$role]) && ColorMath::isHex($value)) {
                $set[$role] = $light[$role] = ColorMath::normalizeHex($value);
            }
        }
        if (isset($set['background'])) {
            // A page colour of its own carries its own surfaces and lines, on
            // whichever side of the lightness range the page is.
            $page = ColorMath::lightness($light['background']);
            foreach (self::neutrals($page, $page > 0.6, $n, $contrast) as $role => $value) {
                if (!isset($set[$role])) {
                    $light[$role] = $value;
                }
            }
            if (!isset($set['primary'])) {
                foreach (self::signal($chosenPrimary, $light['background'], true) as $role => $value) {
                    if (!isset($set[$role])) {
                        $light[$role] = $value;
                    }
                }
            }
        }
        if (isset($set['surface']) && (ColorMath::lightness($light['surface']) > 0.6) !== (ColorMath::lightness($light['background']) > 0.6)) {
            // No text colour reads on a dark surface and a light page alike:
            // the surface keeps its hue on the page's side of the range.
            $page = ColorMath::lightness($light['background']);
            $light['surface'] = ColorMath::withLightness($light['surface'], $page > 0.6 ? max(0.9, $page - 0.03) : min(0.35, $page + 0.04));
        }
        if (isset($set['primary'])) {
            // A signal colour chosen explicitly is kept as it is.
            foreach (self::signal($light['primary'], $light['background'], false) as $role => $value) {
                if (!isset($set[$role])) {
                    $light[$role] = $value;
                }
            }
        }
        if (isset($set['slab'])) {
            foreach (self::band($light['slab'], $light['primary']) as $role => $value) {
                if ($role === 'slab' || !isset($set[$role])) {
                    $light[$role] = $value;
                }
            }
        }
        if (!isset($set['accent'])) {
            $light['accent'] = ColorMath::ensureContrast($light['accent'], $light['background'], 3.0);
        }
        $light['accent-foreground'] = ColorMath::onColor($light['accent']);
        if (!isset($set['primary-text'])) {
            $light['primary-text'] = $light['primary'];
        }

        return ['light' => self::legible($light), 'dark' => $this->darkFrom($light, $neutralHue, $neutralChroma, $contrast)];
    }

    /**
     * The dark appearance of a light palette: the same hues, surfaces turned
     * down, the signal colour lifted until it reads on the dark page.
     *
     * @param array<string, string> $light
     * @return array<string, string>
     */
    public function darkFrom(array $light, float $neutralHue, float $neutralChroma, string $contrast = 'normal'): array
    {
        $n = static fn (float $l, float $f = 1.0): string => ColorMath::oklchToHex($l, max(0.006, $neutralChroma) * $f, $neutralHue);
        $background = $n($contrast === 'high' ? 0.13 : 0.17, 1.4);
        $foreground = $n(0.965, 0.5);
        $surface = $n($contrast === 'high' ? 0.18 : 0.21, 1.5);
        $surface2 = $n(0.25, 1.5);
        $border = $n(0.3, 1.3);

        [$pl, $pc, $ph] = ColorMath::hexToOklch($light['primary']);
        $primary = ColorMath::oklchToHex(max($pl, 0.68), min($pc, 0.2), $ph);
        $primary = ColorMath::ensureContrast($primary, $background, 4.5);
        $primaryForeground = ColorMath::onColor($primary);
        [$dl, $dc, $dh] = ColorMath::hexToOklch($primary);

        [, $ac, $ah] = ColorMath::hexToOklch($light['accent']);
        $accent = ColorMath::ensureContrast(ColorMath::oklchToHex(0.72, min($ac, 0.18), $ah), $background, 4.5);
        $slab = $n(0.24, 1.8);

        return self::legible([
            'background' => $background,
            'foreground' => $foreground,
            'surface' => $surface,
            'surface-2' => $surface2,
            'muted' => $n(0.23, 1.4),
            'muted-foreground' => $n(0.76, 0.8),
            'subtle' => $n(0.66, 0.8),
            'border' => $border,
            'line' => $border,
            'line-strong' => $n(0.42, 1.2),
            'primary' => $primary,
            'primary-foreground' => $primaryForeground,
            'primary-hover' => ColorMath::oklchToHex($primaryForeground === '#ffffff' ? $dl - 0.06 : $dl + 0.06, $dc, $dh),
            'primary-soft' => ColorMath::oklchToHex(0.28, min(0.06, $dc * 0.4), $dh),
            'primary-text' => $primary,
            'accent' => $accent,
            'accent-foreground' => ColorMath::onColor($accent),
            'secondary' => $foreground,
            'secondary-foreground' => $background,
            'ring' => $primary,
            'success' => '#4ade80',
            'success-foreground' => '#052e16',
            'warning' => '#fbbf24',
            'warning-foreground' => '#1c1302',
            'danger' => '#f87171',
            'danger-foreground' => '#1f0707',
            // In the dark the band is not darker than the page — it is lifted.
            'slab' => $slab,
            'slab-foreground' => $foreground,
            'slab-muted' => ColorMath::rgba($foreground, 0.7),
            'slab-line' => ColorMath::rgba($foreground, 0.14),
            'slab-surface' => $n(0.3, 1.8),
            'slab-accent' => $primary,
        ]);
    }

    /**
     * Surfaces and lines stepped from the page towards its text: darker on a
     * light page, lighter on a dark one.
     *
     * @param \Closure(float, float=): string $n a neutral at a lightness
     * @return array{surface: string, surface-2: string, muted: string, border: string, line: string, line-strong: string}
     */
    private static function neutrals(float $page, bool $lightPage, \Closure $n, string $contrast): array
    {
        if ($lightPage) {
            $roles = [
                'surface' => $n(min(0.975, $page - 0.022), 1.0),
                'surface-2' => $n(min(0.95, $page - 0.05), 1.1),
                'muted' => $n(min(0.96, $page - 0.035), 1.0),
                'border' => $n(min(0.93, $page - 0.075), 1.0),
                'line-strong' => $n(min(0.86, $page - 0.14), 1.0),
            ];
            if ($contrast === 'high') {
                $roles['border'] = $n(0.82, 1.0);
                $roles['line-strong'] = $n(0.62, 1.0);
            }
        } else {
            $roles = [
                'surface' => $n($page + 0.04, 1.5),
                'surface-2' => $n($page + 0.08, 1.5),
                'muted' => $n($page + 0.06, 1.4),
                'border' => $n($page + 0.13, 1.3),
                'line-strong' => $n($page + 0.25, 1.2),
            ];
        }
        $roles['line'] = $roles['border'];

        return $roles;
    }

    /**
     * The signal colour and what follows from it: the text it carries, its
     * hover and its soft tint for the page. With `$fit` it is pushed until it
     * is a visible fill on the page (3:1) that carries its text (4.5:1); a
     * colour chosen explicitly is kept as it is.
     *
     * @return array{primary: string, primary-foreground: string, primary-hover: string, primary-soft: string, ring: string}
     */
    private static function signal(string $primary, string $page, bool $fit): array
    {
        if ($fit) {
            $primary = ColorMath::ensureContrast($primary, $page, 3.0);
        }
        $foreground = ColorMath::onColor($primary);
        if ($fit && ColorMath::contrast($foreground, $primary) < 4.5) {
            $primary = ColorMath::ensureContrast($primary, $foreground, 4.5);
        }
        [$l, $c, $h] = ColorMath::hexToOklch($primary);
        $pageL = ColorMath::lightness($page);

        return [
            'primary' => $primary,
            'primary-foreground' => $foreground,
            'primary-hover' => ColorMath::oklchToHex($foreground === '#ffffff' ? $l - 0.07 : $l + 0.06, $c, $h),
            'primary-soft' => $pageL > 0.6
                ? ColorMath::oklchToHex(0.955, min(0.045, $c * 0.3), $h)
                : ColorMath::oklchToHex($pageL + 0.11, min(0.06, $c * 0.4), $h),
            'ring' => $primary,
        ];
    }

    /**
     * The contrast band and the colours on it.
     *
     * A band colour is kept, light or dark, as long as light or dark text
     * reaches 7:1 on it; a middle tone that neither reaches is moved the
     * shorter way until one does. A dark band carries near-white text and a
     * lifted accent, a light band ink and the signal colour.
     *
     * @return array{slab: string, slab-foreground: string, slab-muted: string, slab-line: string, slab-surface: string, slab-accent: string}
     */
    private static function band(string $slab, string $primary): array
    {
        [$sl, $sc, $sh] = ColorMath::hexToOklch($slab);
        $light = static fn (float $chroma, float $hue): string => ColorMath::oklchToHex(0.975, min(0.01, $chroma), $hue);
        $reads = static fn (string $band): bool => max(ColorMath::contrast(self::INK, $band), ColorMath::contrast($light($sc, $sh), $band)) >= 7.0;
        if (!$reads($slab)) {
            for ($step = 1; $step <= 100; $step++) {
                foreach ([$sl - $step * 0.01, $sl + $step * 0.01] as $candidate) {
                    $moved = ColorMath::oklchToHex($candidate, $sc, $sh);
                    if ($reads($moved)) {
                        $slab = $moved;
                        break 2;
                    }
                }
            }
            [$sl, $sc, $sh] = ColorMath::hexToOklch($slab);
        }
        $lightBand = ColorMath::contrast(self::INK, $slab) > ColorMath::contrast($light($sc, $sh), $slab);
        $foreground = $lightBand ? self::INK : $light($sc, $sh);
        // A card on the band is a step towards its text; on a band with little
        // contrast to spare (a middle tone) it is a step away instead.
        $surface = ColorMath::oklchToHex($lightBand ? $sl - 0.06 : max($sl + 0.02, min(0.4, $sl + 0.08)), $sc, $sh);
        if (ColorMath::contrast($foreground, $surface) < 7.0) {
            $surface = ColorMath::oklchToHex($lightBand ? $sl + 0.04 : $sl - 0.06, $sc, $sh);
        }
        [, $pc, $ph] = ColorMath::hexToOklch($primary);

        return [
            'slab' => $slab,
            'slab-foreground' => $foreground,
            'slab-muted' => ColorMath::rgba($foreground, 0.7),
            'slab-line' => ColorMath::rgba($foreground, 0.14),
            'slab-surface' => $surface,
            'slab-accent' => $lightBand ? $primary : ColorMath::oklchToHex(0.78, min(0.14, $pc * 0.8), $ph),
        ];
    }

    /**
     * Makes every text role read on every surface it is drawn on (see the
     * class notes), in the direction of the page's text: darker on a light
     * page, lighter on a dark one. Each step only ever moves a colour further
     * that way, so a later surface never undoes an earlier one, and a colour
     * that already reads stays exactly as it was.
     *
     * @param array<string, string> $p
     * @return array<string, string>
     */
    private static function legible(array $p): array
    {
        $darker = ColorMath::lightness($p['background']) > 0.6;
        $surfaces = [$p['background'], $p['surface'], $p['surface-2'], $p['primary-soft']];
        $tints = [
            ColorMath::over($p['primary'], self::ACCENT_TINT, $p['background']),
            ColorMath::over($p['primary'], self::ACCENT_TINT, $p['surface']),
        ];
        $p['foreground'] = self::readable($p['foreground'], $surfaces, 7.0, $darker);
        $p['muted-foreground'] = self::readable($p['muted-foreground'], $surfaces, 4.6, $darker);
        $p['subtle'] = self::readable($p['subtle'], $surfaces, 4.5, $darker);
        $p['primary-text'] = self::readable($p['primary-text'], [...$surfaces, ...$tints], 4.5, $darker);
        $p['secondary'] = $p['foreground'];
        $p['secondary-foreground'] = $p['background'];
        foreach (['success', 'warning', 'danger'] as $status) {
            $p[$status] = ColorMath::ensureContrast($p[$status], $p['background'], 4.5);
        }

        // On the signal colour: its text is white or ink, whichever reads, so
        // a card on the band is a step of the signal colour itself — towards
        // its text while the text still reads (the look of a light wash),
        // away from it where the colour has no contrast to spare — and
        // quieter text is mixed from the text colour but kept readable.
        $lightText = ColorMath::lightness($p['primary-foreground']) > 0.6;
        [$l, $c, $h] = ColorMath::hexToOklch($p['primary']);
        $surface = ColorMath::oklchToHex($lightText ? $l + 0.05 : $l - 0.05, $c, $h);
        if (ColorMath::contrast($p['primary-foreground'], $surface) < 4.5) {
            $surface = ColorMath::oklchToHex($lightText ? $l - 0.05 : $l + 0.05, $c, $h);
        }
        $p['primary-surface'] = $surface;
        $p['primary-muted'] = self::readable(ColorMath::mix($p['primary-foreground'], $p['primary'], 0.22), [$p['primary'], $surface], 4.5, !$lightText);

        // On the band: its accent and quieter text read on the band, on a
        // card on it, on a tint of its text colour and where it is laid
        // see-through over the page.
        $grounds = [
            $p['slab'],
            $p['slab-surface'],
            ColorMath::over($p['slab-foreground'], self::BAND_TINT, $p['slab']),
            ColorMath::over($p['slab-foreground'], self::BAND_TINT, $p['slab-surface']),
            ColorMath::over($p['slab'], self::BAND_ALPHA, $p['background']),
        ];
        $lightText = ColorMath::lightness($p['slab-foreground']) > 0.6;
        // Its own tint moves with it, so it is pushed until it also reads on that.
        $accent = $p['slab-accent'];
        for ($pass = 0; $pass < 20; $pass++) {
            $next = self::readable($accent, [
                ...$grounds,
                ColorMath::over($accent, self::ACCENT_TINT, $p['slab']),
                ColorMath::over($accent, self::ACCENT_TINT, $p['slab-surface']),
            ], 4.5, !$lightText);
            if ($next === $accent) {
                break;
            }
            $accent = $next;
        }
        $p['slab-accent'] = $accent;
        $grounds[] = ColorMath::over($accent, self::ACCENT_TINT, $p['slab-surface']);
        $alpha = 0.7;
        while ($alpha < 1.0 && array_filter($grounds, static fn (string $g): bool => ColorMath::contrast(ColorMath::over($p['slab-foreground'], $alpha, $g), $g) < 4.5) !== []) {
            $alpha = round($alpha + 0.05, 2);
        }
        $p['slab-muted'] = ColorMath::rgba($p['slab-foreground'], $alpha);

        return $p;
    }

    /**
     * @param list<string> $surfaces
     */
    private static function readable(string $color, array $surfaces, float $ratio, bool $darker): string
    {
        foreach ($surfaces as $surface) {
            $color = ColorMath::ensureContrast($color, $surface, $ratio, $darker);
        }

        return $color;
    }

    /**
     * A palette spec from one to three brand colours.
     *
     * The most saturated colour that can carry text becomes the signal colour;
     * a very dark brand colour becomes the slab (a navy corporate colour is a
     * band, not a button); a second chromatic colour becomes the accent.
     *
     * @param list<string> $colors
     * @return array<string, mixed>
     */
    public function specFromBrand(array $colors): array
    {
        $colors = array_values(array_unique(array_map(ColorMath::normalizeHex(...), array_filter($colors, ColorMath::isHex(...)))));
        if ($colors === []) {
            throw new \InvalidArgumentException('At least one brand colour is required.');
        }

        $dark = null;
        $chromatic = [];
        foreach ($colors as $color) {
            [$l, $c] = ColorMath::hexToOklch($color);
            if ($l < 0.32 && $dark === null) {
                $dark = $color;
                continue;
            }
            if ($c >= 0.04) {
                $chromatic[] = $color;
            }
        }
        usort($chromatic, static fn (string $a, string $b): int => ColorMath::chroma($b) <=> ColorMath::chroma($a));

        $primary = $chromatic[0] ?? $dark ?? $colors[0];
        $accent = $chromatic[1] ?? null;

        return ['primary' => $primary, 'accent' => $accent, 'slab' => $dark];
    }
}
