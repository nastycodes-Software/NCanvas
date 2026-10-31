<?php

declare(strict_types=1);

// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Messages are sent as JSON and escaped where they are shown.

namespace NCanvas\Engine\Blueprints\Design;

/**
 * Colour arithmetic for deriving a theme from a few chosen colours.
 *
 * Palettes are derived in OKLCH because it is perceptually even: raising the
 * lightness of a blue and of a yellow by the same amount looks like the same
 * step, which HSL does not manage. Contrast is checked with the WCAG 2 formula
 * on sRGB, because that is what the accessibility rules are written against.
 *
 * Everything here is pure and deterministic: the same inputs always give the
 * same hex strings, which is what makes a creation plan reproducible.
 */
final class ColorMath
{
    /** @return array{0: float, 1: float, 2: float} sRGB channels 0..1 */
    public static function hexToRgb(string $hex): array
    {
        $hex = self::normalizeHex($hex);

        return [
            hexdec(substr($hex, 1, 2)) / 255,
            hexdec(substr($hex, 3, 2)) / 255,
            hexdec(substr($hex, 5, 2)) / 255,
        ];
    }

    /** @param array{0: float, 1: float, 2: float} $rgb */
    public static function rgbToHex(array $rgb): string
    {
        $out = '#';
        foreach ($rgb as $channel) {
            $out .= str_pad(dechex((int) round(max(0.0, min(1.0, $channel)) * 255)), 2, '0', STR_PAD_LEFT);
        }

        return $out;
    }

    public static function isHex(mixed $value): bool
    {
        return is_string($value) && preg_match('/^#?([0-9a-f]{3}|[0-9a-f]{6})$/i', trim($value)) === 1;
    }

    /** `#abc`, `abc`, `#AABBCC` → `#aabbcc`. */
    public static function normalizeHex(string $hex): string
    {
        $hex = strtolower(ltrim(trim($hex), '#'));
        if (preg_match('/^[0-9a-f]{3}$/', $hex) === 1) {
            $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
        }
        if (preg_match('/^[0-9a-f]{6}$/', $hex) !== 1) {
            throw new \InvalidArgumentException("Not a hex colour: [{$hex}].");
        }

        return '#' . $hex;
    }

    /** @return array{0: float, 1: float, 2: float} lightness 0..1, chroma ≥ 0, hue 0..360 */
    public static function hexToOklch(string $hex): array
    {
        [$l, $a, $b] = self::rgbToOklab(self::hexToRgb($hex));
        $c = sqrt($a * $a + $b * $b);
        $h = rad2deg(atan2($b, $a));
        if ($h < 0) {
            $h += 360;
        }

        return [$l, $c, $c < 0.0001 ? 0.0 : $h];
    }

    /**
     * An OKLCH colour as hex, reducing chroma until it fits into sRGB so a
     * requested lightness is kept rather than clipped into another hue.
     */
    public static function oklchToHex(float $l, float $c, float $h): string
    {
        $l = max(0.0, min(1.0, $l));
        $c = max(0.0, $c);
        for ($i = 0; $i < 40; $i++) {
            $rgb = self::oklabToRgb([$l, $c * cos(deg2rad($h)), $c * sin(deg2rad($h))]);
            if (self::inGamut($rgb)) {
                return self::rgbToHex($rgb);
            }
            $c *= 0.9;
        }

        return self::rgbToHex(self::oklabToRgb([$l, 0.0, 0.0]));
    }

    public static function lightness(string $hex): float
    {
        return self::hexToOklch($hex)[0];
    }

    public static function chroma(string $hex): float
    {
        return self::hexToOklch($hex)[1];
    }

    public static function hue(string $hex): float
    {
        return self::hexToOklch($hex)[2];
    }

    /** The same hue and chroma at another OKLCH lightness. */
    public static function withLightness(string $hex, float $lightness): string
    {
        [, $c, $h] = self::hexToOklch($hex);

        return self::oklchToHex($lightness, $c, $h);
    }

    /** Linear mix in OKLab; `$amount` 0 keeps `$a`, 1 gives `$b`. */
    public static function mix(string $a, string $b, float $amount): string
    {
        $la = self::rgbToOklab(self::hexToRgb($a));
        $lb = self::rgbToOklab(self::hexToRgb($b));
        $t = max(0.0, min(1.0, $amount));

        return self::rgbToHex(self::oklabToRgb([
            $la[0] + ($lb[0] - $la[0]) * $t,
            $la[1] + ($lb[1] - $la[1]) * $t,
            $la[2] + ($lb[2] - $la[2]) * $t,
        ]));
    }

    /** WCAG 2 relative luminance. */
    public static function luminance(string $hex): float
    {
        $channels = array_map(
            static fn (float $v): float => $v <= 0.04045 ? $v / 12.92 : (($v + 0.055) / 1.055) ** 2.4,
            self::hexToRgb($hex),
        );

        return 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];
    }

    /** WCAG 2 contrast ratio, 1..21. */
    public static function contrast(string $a, string $b): float
    {
        $la = self::luminance($a);
        $lb = self::luminance($b);
        [$hi, $lo] = $la >= $lb ? [$la, $lb] : [$lb, $la];

        return ($hi + 0.05) / ($lo + 0.05);
    }

    /**
     * Move `$color` in lightness, away from `$against`, until it reaches the
     * contrast ratio — the smallest change that makes a colour legible.
     *
     * `$darker` fixes the direction instead of reading it from `$against`:
     * text that has to read on several surfaces moves one way for all of
     * them, so a later surface never undoes an earlier one.
     */
    public static function ensureContrast(string $color, string $against, float $ratio, ?bool $darker = null): string
    {
        if (self::contrast($color, $against) >= $ratio) {
            return self::normalizeHex($color);
        }
        [$l, $c, $h] = self::hexToOklch($color);
        $darker ??= self::lightness($against) > 0.6;
        for ($step = 1; $step <= 100; $step++) {
            $candidate = self::oklchToHex($darker ? $l - $step * 0.01 : $l + $step * 0.01, $c, $h);
            if (self::contrast($candidate, $against) >= $ratio) {
                return $candidate;
            }
        }

        return $darker ? '#000000' : '#ffffff';
    }

    /** White or near-black, whichever reads better on `$background`. */
    public static function onColor(string $background, string $dark = '#0b0f19', string $light = '#ffffff'): string
    {
        return self::contrast($light, $background) >= self::contrast($dark, $background) ? $light : $dark;
    }

    /**
     * `$color` at `$alpha` laid over `$backdrop`, as the browser paints it
     * (blended in sRGB): what a translucent surface or text really shows.
     */
    public static function over(string $color, float $alpha, string $backdrop): string
    {
        $a = max(0.0, min(1.0, $alpha));
        $fg = self::hexToRgb($color);
        $bg = self::hexToRgb($backdrop);

        return self::rgbToHex([
            $fg[0] * $a + $bg[0] * (1 - $a),
            $fg[1] * $a + $bg[1] * (1 - $a),
            $fg[2] * $a + $bg[2] * (1 - $a),
        ]);
    }

    /** `rgba(r, g, b, a)` of a hex colour, for translucent lines and overlays. */
    public static function rgba(string $hex, float $alpha): string
    {
        [$r, $g, $b] = self::hexToRgb($hex);

        return sprintf('rgba(%d, %d, %d, %s)', (int) round($r * 255), (int) round($g * 255), (int) round($b * 255), rtrim(rtrim(number_format($alpha, 3, '.', ''), '0'), '.'));
    }

    /**
     * @param array{0: float, 1: float, 2: float} $rgb
     * @return array{0: float, 1: float, 2: float}
     */
    private static function rgbToOklab(array $rgb): array
    {
        [$r, $g, $b] = array_map(
            static fn (float $v): float => $v <= 0.04045 ? $v / 12.92 : (($v + 0.055) / 1.055) ** 2.4,
            $rgb,
        );
        $l = 0.4122214708 * $r + 0.5363325363 * $g + 0.0514459929 * $b;
        $m = 0.2119034982 * $r + 0.6806995451 * $g + 0.1073969566 * $b;
        $s = 0.0883024619 * $r + 0.2817188376 * $g + 0.6299787005 * $b;
        $l = self::cbrt($l);
        $m = self::cbrt($m);
        $s = self::cbrt($s);

        return [
            0.2104542553 * $l + 0.7936177850 * $m - 0.0040720468 * $s,
            1.9779984951 * $l - 2.4285922050 * $m + 0.4505937099 * $s,
            0.0259040371 * $l + 0.7827717662 * $m - 0.8086757660 * $s,
        ];
    }

    /**
     * @param array{0: float, 1: float, 2: float} $lab
     * @return array{0: float, 1: float, 2: float} sRGB, possibly out of gamut
     */
    private static function oklabToRgb(array $lab): array
    {
        [$L, $a, $b] = $lab;
        $l = ($L + 0.3963377774 * $a + 0.2158037573 * $b) ** 3;
        $m = ($L - 0.1055613458 * $a - 0.0638541728 * $b) ** 3;
        $s = ($L - 0.0894841775 * $a - 1.2914855480 * $b) ** 3;
        $linear = [
            4.0767416621 * $l - 3.3077115913 * $m + 0.2309699292 * $s,
            -1.2684380046 * $l + 2.6097574011 * $m - 0.3413193965 * $s,
            -0.0041960863 * $l - 0.7034186147 * $m + 1.7076147010 * $s,
        ];

        return array_map(
            static fn (float $v): float => $v <= 0.0031308 ? 12.92 * $v : 1.055 * (($v < 0 ? 0 : $v) ** (1 / 2.4)) - 0.055,
            $linear,
        );
    }

    /** @param array{0: float, 1: float, 2: float} $rgb */
    private static function inGamut(array $rgb): bool
    {
        foreach ($rgb as $channel) {
            if ($channel < -0.0005 || $channel > 1.0005) {
                return false;
            }
        }

        return true;
    }

    private static function cbrt(float $value): float
    {
        return $value < 0 ? -((-$value) ** (1 / 3)) : $value ** (1 / 3);
    }
}
