<?php

declare(strict_types=1);

namespace NCanvas\Engine\Runtime;

/**
 * The scroll-driven motion runtime a published page can ship with.
 *
 * Where {@see InteractionRuntime} covers the everyday behaviours a page opts
 * into with a `data-nc-*` hook, this runtime covers choreography: scrubbed
 * timelines, sticky stories, staggered typography, drawn SVG paths, parallax
 * and one smooth-scroll instance that every scroll-linked animation shares.
 * The browser's Web Animations API plays the animations. Lenis is vendored
 * under `resources/motion/` (see `VERSION.json` and `LICENSE.md` there) so
 * that a page never depends on npm and a static export stays self-contained.
 *
 * It follows the same rules as every other runtime here:
 *
 * - A Component opts in by carrying a `data-nc-motion*` attribute; nothing
 *   ships code of its own and the runtime knows no website.
 * - It is emitted only when the rendered markup carries one of those hooks,
 *   and never into the Builder canvas.
 * - Reduced-motion preferences turn every animation off. Nothing is hidden
 *   without JavaScript, because the initial states are only ever applied by
 *   the script, so all essential content stays readable without it.
 *
 * The runtime is emitted *before* the interaction runtime: when it owns the
 * page's scrolling (a `[data-nc-motion]` host with Lenis), the interaction
 * runtime's own wheel inertia and eased anchor navigation stand down, so a
 * page has exactly one scroll owner.
 */
final class MotionRuntime
{
    /** Every hook the runtime reads starts with this prefix. */
    public const HOOK_PREFIX = 'data-nc-motion';

    /**
     * Whether rendered markup carries a motion hook.
     *
     * Only attributes count: a Tailwind variant such as
     * `group-data-[nc-motion-active=1]:opacity-100` styles *against* the
     * runtime's state and must not summon the runtime on its own.
     */
    public static function isNeededFor(string $html): bool
    {
        return preg_match('/\s' . self::HOOK_PREFIX . '(?:-[a-z0-9-]+)?(?:[\s>]|=")/', $html) === 1;
    }

    /** Lenis, which has to load before the runtime. */
    public static function libraries(): string
    {
        return self::resource('motion/lenis.min.js');
    }

    /** The declarative runtime itself. */
    public static function script(): string
    {
        return self::resource('runtime/motion.js');
    }

    /** The states the runtime owns (split-text masks, Lenis document rules). */
    public static function styles(): string
    {
        return self::resource('runtime/motion.css');
    }

    /**
     * Versions of the vendored libraries.
     *
     * @return array<string, string> library => version
     */
    public static function versions(): array
    {
        $raw = self::resource('motion/VERSION.json');
        if ($raw === '') {
            return [];
        }
        /** @var array<string, array{version?: string}> $meta */
        $meta = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);

        $versions = [];
        foreach ($meta as $library => $entry) {
            $versions[$library] = (string) ($entry['version'] ?? 'unknown');
        }

        return $versions;
    }

    private static function resource(string $file): string
    {
        static $cache = [];
        if (!isset($cache[$file])) {
            $raw = @file_get_contents(dirname(__DIR__, 2) . '/resources/' . $file);
            $cache[$file] = $raw === false ? '' : $raw;
        }

        return $cache[$file];
    }
}
