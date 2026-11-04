<?php

declare(strict_types=1);

namespace NCanvas\Engine\Blueprints\Signature;

use NCanvas\Engine\Blueprints\Design\ColorMath;
use NCanvas\Engine\Blueprints\Creation\FontDirectory;
use NCanvas\Engine\Blueprints\Design\PaletteGenerator;
use NCanvas\Engine\Domain\WebThemeDefinition;

/**
 * A look with a palette and a typeface, written down as an ordinary theme.
 *
 * Everything lands in tokens and text styles, so Theme Studio can retune the
 * whole website later without opening a single section.
 */
final class SignatureTheme
{
    private const SHAPES = [
        'sharp' => ['card' => '0px', 'media' => '0px', 'button' => '0px', 'field' => '0px'],
        'soft' => ['card' => '14px', 'media' => '18px', 'button' => '10px', 'field' => '10px'],
        'round' => ['card' => '32px', 'media' => '40px', 'button' => '18px', 'field' => '16px'],
    ];

    /** Faces that run wide or narrow: how much room a letter takes against an ordinary grotesque. */
    private const WIDE = ['Unbounded' => 1.32, 'Syne' => 1.14, 'Cormorant Garamond' => 0.84, 'Instrument Serif' => 0.82, 'Newsreader' => 0.92];

    public function __construct(
        private readonly FontDirectory $fonts,
        private readonly PaletteGenerator $palettes = new PaletteGenerator(),
    ) {
    }

    /**
     * @param array<string, mixed> $look
     * @param array{palette: string, brand: list<string>, scheme: string, font: string, shape: ?string, headline: string, name: string} $choice
     * @return array{definition: array<string, mixed>, fonts: list<array<string, mixed>>, palette: array{light: array<string, string>, dark: array<string, string>}}
     */
    public function compose(array $look, array $choice): array
    {
        $spec = $choice['palette'] === 'brand' && $choice['brand'] !== []
            ? $this->palettes->specFromBrand($choice['brand'])
            : (Looks::palettes()[$choice['palette']] ?? Looks::palettes()['tinte'])['spec'];
        $palette = $this->palettes->derive($spec);
        // A dark website is dark everywhere: its colours are the page's own, not a mode a visitor could leave.
        $page = $choice['scheme'] === 'dark' ? self::night($palette, (string) ($spec['primary'] ?? $palette['light']['primary'])) : self::day($palette['light'], Looks::palettes()[$choice['palette']] ?? []);
        $glow = self::glow($palette, (string) ($spec['primary'] ?? $palette['light']['primary']));
        // The second colour: the palette's own, or a light tint of the first one.
        $second = Looks::palettes()[$choice['palette']]['second'] ?? self::mix($page['background'], $glow, $choice['scheme'] === 'dark' ? 0.24 : 0.3);
        $page += ['second' => $second, 'second-ink' => self::luminance($second) > 0.3 ? (self::luminance($page['foreground']) < 0.2 ? $page['foreground'] : $page['background']) : '#ffffff'];
        if ($choice['scheme'] !== 'dark' && ColorMath::contrast($page['primary'], $page['slab']) >= 4.5) {
            // A colour that reads on the dark ground as it is needs no paler sister.
            $page['slab-accent'] = $page['primary'];
        }
        $page += self::light($glow, $page[$choice['scheme'] === 'dark' ? 'background' : 'slab']);

        $pair = Looks::fonts()[$choice['font']] ?? Looks::fonts()['geist'];
        $display = $this->fonts->describe($pair[0]) ?? ['family' => $pair[0], 'fallback' => 'system-ui, sans-serif', 'weights' => [400, 600], 'source' => 'system', 'category' => 'sans-serif'];
        $body = $this->fonts->describe($pair[1]) ?? ['family' => $pair[1], 'fallback' => 'system-ui, sans-serif', 'weights' => [400, 500, 600], 'source' => 'system', 'category' => 'sans-serif'];

        $tokens = [];
        foreach ($page as $role => $value) {
            $tokens['color.' . $role] = ['type' => 'color', 'value' => $value];
        }
        $tokens['color.input'] = ['type' => 'color', 'value' => $choice['scheme'] === 'dark' ? self::mix($page['line-strong'], $page['foreground'], 0.18) : $page['line-strong']];
        $tokens['color.surface-foreground'] = ['type' => 'color', 'value' => $page['foreground']];
        $tokens['font.display'] = ['type' => 'font_family', 'value' => self::stack($display['family'], $display['fallback'])];
        $tokens['font.body'] = ['type' => 'font_family', 'value' => self::stack($body['family'], $body['fallback'])];
        $tokens['font.heading'] = ['type' => 'font_family', 'value' => ['token' => 'font.display']];
        $tokens['font.sans'] = ['type' => 'font_family', 'value' => ['token' => 'font.body']];
        foreach (array_replace($look['radius'], self::SHAPES[$choice['shape'] ?? ''] ?? []) as $name => $value) {
            $tokens['radius.' . $name] = ['type' => 'radius', 'value' => $value];
        }
        // The form's own parts are drawn with the general sizes.
        $tokens['radius.lg'] = $tokens['radius.button'];
        $tokens['radius.md'] = $tokens['radius.field'];
        $tokens['rhythm.section'] = ['type' => 'custom', 'value' => $look['rhythm']];
        $tokens['ease.out-expo'] = ['type' => 'effect', 'value' => 'cubic-bezier(0.16, 1, 0.3, 1)'];
        // Form controls the browser draws itself follow the page (WebDocumentRenderer reads it).
        $tokens['ui.scheme'] = ['type' => 'custom', 'value' => $choice['scheme'] === 'dark' ? 'dark' : 'light'];
        $tokens['sizing.content'] = ['type' => 'sizing', 'value' => $look['content']];

        $faces = ['display' => $display, 'body' => $body];
        foreach (['voice' => $look['voice'][1] ?? null, 'mono' => $look['mono'] ?? null] as $role => $family) {
            $info = is_string($family) ? $this->fonts->describe($family) : null;
            if ($info !== null) {
                $faces[$role] = $info;
                $tokens['font.' . $role] = ['type' => 'font_family', 'value' => self::stack($info['family'], $info['fallback'])];
            }
        }

        // The look's own type sizes belong to its own face; a face the owner chose keeps them,
        // at a weight it is cut in and with the tracking it can take.
        $serif = $display['category'] === 'serif';
        $own = $choice['font'] === $look['fonts'];
        $styles = $look['type'];
        $fit = self::fit($choice['headline'], self::WIDE[$display['family']] ?? 1.0);
        $styles['h1'] = [self::scale($styles['display'][0], 0.8 * $fit), $styles['display'][1], $styles['display'][2], $styles['display'][3], 'display', ...array_slice($styles['display'], 5)];
        // A heading in a third of the page: large, but a long German word still fits its line.
        // The years of a history, and the word that stands faintly behind an opening.
        $styles['year'] ??= [self::scale('clamp(3.25rem, 7.5vw, 7.5rem)', $fit), '1', '-0.03em', $styles['display'][3], 'display'];
        $styles['ghost'] ??= [self::scale('clamp(8rem, 23vw, 24rem)', $fit), '1', '-0.03em', $styles['display'][3], 'display'];
        $styles['title'] ??= ['clamp(1.75rem, 2.9vw, 2.75rem)', ...array_slice($styles['h2'], 1)];
        $styles['title'][0] = self::scale($styles['title'][0], self::WIDE[$display['family']] ?? 1.0);
        $styles['display'][0] = self::scale($styles['display'][0], $fit);
        $styles += [
            'lead' => ['clamp(1.125rem, 1.5vw, 1.375rem)', '1.5', '-0.012em', 400, 'body'],
            'body' => ['clamp(1rem, 1.1vw, 1.0625rem)', '1.62', '0em', 400, 'body'],
            'small' => ['0.9375rem', '1.5', '0em', 400, 'body'],
            'nav' => ['1rem', '1.4', '-0.005em', 500, 'body'],
            'button' => ['1rem', '1.3', '-0.005em', 500, 'body'],
            'brand' => ['1.375rem', '1.15', $styles['h3'][2], $styles['h3'][3], 'display'],
            'wordmark' => [self::wordmark($choice['name'], $look['content']), '1', $styles['display'][2], $styles['display'][3], 'display'],
        ];
        $cuts = ['display' => [], 'body' => [400, 500], 'voice' => [(int) ($look['voice'][2] ?? 400)], 'mono' => []];
        $textStyles = [];
        foreach ($styles as $name => $style) {
            [$size, $leading, $tracking, $weight, $face] = $style;
            $face = isset($faces[$face]) ? $face : 'body';
            if ($face === 'display' && !$own) {
                $weight = $serif ? min($weight, 500) : max($weight, 500);
                $leading = (string) max((float) $leading, $serif ? 1.02 : 1.0);
                $tracking = $serif ? '-0.02em' : '-0.035em';
            }
            $weight = self::nearestWeight($weight, $faces[$face]['weights']);
            $cuts[$face][] = $weight;
            $textStyles[$name] = ['font-family' => ['token' => 'font.' . $face], 'font-size' => $size, 'font-weight' => (string) $weight, 'letter-spacing' => $tracking, 'line-height' => $leading] + (isset($style[5]) ? ['text-transform' => $style[5]] : []);
        }

        $definition = [
            'schema_version' => WebThemeDefinition::SCHEMA_VERSION,
            'tokens' => $tokens,
            'font_sources' => [],
            'text_styles' => $textStyles,
            'global_rules' => [[
                'selector' => ['target' => ['type' => 'semantic_tag', 'tag' => 'body'], 'relation' => 'self', 'position' => 'none', 'state' => 'none'],
                'declarations' => ['background-color' => ['token' => 'color.background'], 'color' => ['token' => 'color.foreground'], 'font-family' => ['token' => 'font.body'], 'line-height' => '1.6'],
            ]],
            'breakpoints' => ['mobile' => 767, 'tablet' => 1023],
        ];
        if ($choice['scheme'] === 'both') {
            $dark = [];
            foreach ($palette['dark'] as $role => $value) {
                $dark['color.' . $role] = ['type' => 'color', 'value' => $value];
            }
            foreach (self::light($glow, $palette['dark']['slab']) as $role => $value) {
                $dark['color.' . $role] = ['type' => 'color', 'value' => $value];
            }
            $dark['color.input'] = ['type' => 'color', 'value' => $palette['dark']['line-strong']];
            $dark['color.surface-foreground'] = ['type' => 'color', 'value' => $palette['dark']['foreground']];
            $definition['modes'] = ['default' => 'system', 'dark' => ['tokens' => $dark]];
        }

        $fonts = [];
        foreach ($faces as $role => $info) {
            $italic = $role === 'voice' && ($look['voice'][0] ?? '') === 'italic' ? array_values(array_intersect($cuts['voice'], $info['italic'])) : [];
            $weights = array_values(array_unique(array_map(static fn (int $w): int => self::nearestWeight($w, $info['weights']), $cuts[$role])));
            sort($weights);
            if (isset($fonts[$info['family']])) {
                $weights = array_values(array_unique([...$fonts[$info['family']]['weights'], ...$weights]));
                sort($weights);
                $fonts[$info['family']]['weights'] = $weights;
                $fonts[$info['family']]['roles'][] = $role;
                $fonts[$info['family']]['italic'] = array_values(array_unique([...$fonts[$info['family']]['italic'], ...$italic]));
                continue;
            }
            $fonts[$info['family']] = ['family' => $info['family'], 'role' => $role, 'roles' => [$role], 'weights' => $weights, 'italic' => $italic, 'fallback' => $info['fallback'], 'source' => $info['source'], 'category' => $info['category'], 'available' => $info['source'] !== 'system'];
        }

        return [
            'definition' => WebThemeDefinition::fromArray($definition)->toArray(),
            'fonts' => array_values($fonts),
            'palette' => ['light' => $page, 'dark' => $palette['dark']],
        ];
    }

    /**
     * The headline as it is set, one voice per line: a long line is set
     * smaller, so it still reads as one thought instead of filling the screen.
     */
    private static function fit(string $headline, float $wide): float
    {
        $lines = array_filter(explode("\n", $headline));
        $line = max([1, ...array_map(mb_strlen(...), $lines)]);
        $total = mb_strlen(implode('', $lines));
        $longest = max([1, ...array_map(mb_strlen(...), preg_split('/[\s\-]+/u', $headline) ?: [])]) * $wide;
        $byLength = $line <= 22 && $total <= 40 ? 1.0 : ($total <= 48 ? 0.88 : ($total <= 70 ? 0.74 : 0.6));

        return min($byLength, $longest > 13 ? 13 / $longest : 1.0);
    }

    /**
     * A dark website is dark in its own colour, not in grey: every surface is
     * mixed from the palette's slab. What a light page uses the slab for — the
     * section that turns the page around — is cream here.
     *
     * @param array{light: array<string, string>, dark: array<string, string>} $palette
     * @return array<string, string>
     */
    private static function night(array $palette, string $brand): array
    {
        [$l, $d] = [$palette['light'], $palette['dark']];
        $ground = self::mix($l['slab'], '#000000', 0.34);
        $ink = self::mix($l['slab-foreground'], '#fff6e8', 0.5);
        $soft = self::mix($l['slab'], $l['primary'], 0.07);
        [$r, , $b] = self::rgb($l['primary']);
        $cream = $r >= $b ? self::mix($l['background'], '#efe3cd', 0.75) : self::mix('#f1f3f5', $l['primary'], 0.05);

        // The brand's own colour where it can carry type on this ground, else the brighter relative the palette found.
        $bright = self::luminance($brand);
        $lit = ($bright + 0.05) / (self::luminance($soft) + 0.05) >= 4.6 ? $brand : $d['primary'];
        $own = $lit === $brand ? ['primary' => $lit, 'primary-hover' => self::mix($lit, '#ffffff', 0.18), 'primary-foreground' => $ground, 'primary-text' => $lit, 'accent' => $lit, 'accent-foreground' => $ground, 'ring' => $lit, 'primary-surface' => $lit, 'primary-muted' => self::mix($ground, $lit, 0.18)] : [];

        return array_replace($d, $own, [
            'background' => $ground, 'foreground' => $ink, 'surface' => $soft, 'surface-2' => self::mix($soft, $ink, 0.06), 'muted' => self::mix($soft, $ink, 0.04),
            'muted-foreground' => self::mix($ink, $soft, 0.27), 'subtle' => self::mix($ink, $soft, 0.38), 'border' => self::mix($ground, $ink, 0.15), 'line' => self::mix($ground, $ink, 0.15), 'line-strong' => self::mix($ground, $ink, 0.32),
            'secondary' => $ink, 'secondary-foreground' => $ground,
            'slab' => $cream, 'slab-foreground' => self::mix($l['slab'], '#000000', 0.15), 'slab-muted' => self::mix($l['slab'], $cream, 0.28), 'slab-line' => self::mix($cream, $l['slab'], 0.18), 'slab-surface' => self::mix($cream, $l['slab'], 0.07), 'slab-accent' => $l['primary-text'],
        ]);
    }

    /** A light page's second surface carries a breath of the brand instead of plain grey. @param array<string, string> $l @param array<string, mixed> $own the palette's own ink and tint, where it has them @return array<string, string> */
    private static function day(array $l, array $own = []): array
    {
        if (isset($own['ink'], $own['tint'])) {
            $paper = $l['background'];
            $tint = static fn (float $share): string => self::mix($paper, $own['tint'], $share);
            $l = array_replace($l, ['foreground' => $own['ink'], 'muted-foreground' => self::mix($own['ink'], $paper, 0.14), 'subtle' => self::mix($own['ink'], $paper, 0.2), 'border' => $tint(0.85), 'line' => $tint(0.85), 'line-strong' => self::mix($own['tint'], $own['ink'], 0.35), 'surface-foreground' => $own['ink']]);

            return array_replace($l, ['surface' => $tint(0.3), 'surface-2' => $tint(0.48)]);
        }

        return array_replace($l, ['surface' => self::mix($l['surface'], $l['primary'], 0.05), 'surface-2' => self::mix($l['surface-2'], $l['primary'], 0.06)]);
    }

    /** The colour of the light: the brand's own, unless that is too dark or too grey to shine. @param array{light: array<string, string>, dark: array<string, string>} $palette */
    private static function glow(array $palette, string $brand): string
    {
        return max(self::rgb($brand)) < 110 ? $palette['dark']['primary'] : $brand;
    }

    /** The brand's light in two strengths, and the shade that keeps type readable on a picture in three. @return array<string, string> */
    private static function light(string $glow, string $ground): array
    {
        $of = static fn (string $hex, float $share): string => vsprintf('rgba(%d, %d, %d, %s)', [...self::rgb($hex), $share]);

        return ['glow' => $glow, 'glow-strong' => $of($glow, 0.62), 'glow-soft' => $of($glow, 0.38), 'shade' => $of($ground, 0.78), 'shade-half' => $of($ground, 0.5), 'shade-soft' => $of($ground, 0.12)];
    }

    private static function luminance(string $hex): float
    {
        $c = array_map(static function (int $v): float {
            $v /= 255;

            return $v <= 0.03928 ? $v / 12.92 : (($v + 0.055) / 1.055) ** 2.4;
        }, self::rgb($hex));

        return 0.2126 * $c[0] + 0.7152 * $c[1] + 0.0722 * $c[2];
    }

    /** @return array{0: int, 1: int, 2: int} */
    private static function rgb(string $hex): array
    {
        return [(int) hexdec(substr($hex, 1, 2)), (int) hexdec(substr($hex, 3, 2)), (int) hexdec(substr($hex, 5, 2))];
    }

    private static function mix(string $a, string $b, float $share): string
    {
        [$x, $y] = [self::rgb($a), self::rgb($b)];

        return vsprintf('#%02x%02x%02x', array_map(static fn (int $i): int => (int) round($x[$i] + ($y[$i] - $x[$i]) * $share), [0, 1, 2]));
    }

    /** Scales every size of a `clamp()`. */
    private static function scale(string $size, float $factor): string
    {
        return $factor >= 0.999 ? $size : (string) preg_replace_callback('/(\d+(?:\.\d+)?)(rem|vw)/', static fn (array $m): string => rtrim(rtrim(number_format((float) $m[1] * $factor, 3, '.', ''), '0'), '.') . $m[2], $size);
    }

    /** The name across the footer: as large as the page is wide, whatever its length. */
    private static function wordmark(string $name, string $content): string
    {
        $length = max(4, mb_strlen($name));
        $vw = min(20.0, 148 / $length);
        $rem = (float) $content * $vw / 100;

        return sprintf('clamp(1.75rem, %svw, %srem)', number_format($vw, 2, '.', ''), number_format($rem, 2, '.', ''));
    }

    /**
     * A font stack the theme contract accepts: unquoted names only, so a
     * family name must not start a word with a digit.
     */
    public static function stack(string $family, string $fallback): string
    {
        $names = array_filter(array_map('trim', explode(',', $family . ', ' . $fallback)), static fn (string $n): bool => $n !== '' && preg_match('/(^|\s)\d/', $n) !== 1);

        return implode(', ', array_values(array_unique($names)));
    }

    /** @param list<int> $available */
    public static function nearestWeight(int $wanted, array $available): int
    {
        if ($available === []) {
            return $wanted;
        }
        usort($available, static fn (int $a, int $b): int => abs($a - $wanted) <=> abs($b - $wanted) ?: $b <=> $a);

        return $available[0];
    }
}
