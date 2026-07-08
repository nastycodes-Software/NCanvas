<?php

declare(strict_types=1);

namespace NCanvas\Engine\Runtime;

/**
 * The live runtime: interface behaviours that keep running while a page is
 * open, rather than playing once on the way in.
 *
 * Where {@see MotionRuntime} choreographs a reveal and {@see InteractionRuntime}
 * covers the everyday switches, this runtime makes a page behave like a piece
 * of software that is currently running: a system graph whose requests keep
 * travelling and that answers the pointer, an assembly pass that draws the
 * layout of a region before its content resolves, an inspect layer that shows
 * the Component tree the page is built from, a stage bar that reports how far
 * along a section the reader is, a form whose summary follows what is typed,
 * a WebGL glyph field behind a region whose lens reveals the region's markup.
 *
 * It follows the module's runtime rules without exception:
 *
 * - **Declarative.** A Component opts in by carrying a `data-nc-live*`
 *   attribute. No Component ships code, and the runtime knows no website:
 *   every name it displays (Component identifiers, hook names, counts) is
 *   read from the rendered document itself.
 * - **Only when used.** {@see isNeededFor()} looks for a hook attribute in
 *   the rendered markup; a Tailwind variant that styles against the runtime's
 *   state (`data-[nc-live-state=active]:…`) never summons it. The Builder
 *   canvas never receives it.
 * - **Nothing is hidden without JavaScript.** Every element the runtime
 *   animates is authored visible; the initial states are only ever applied by
 *   the script. Under `prefers-reduced-motion` nothing moves on its own: the
 *   graph draws its wiring once and stands still, the assembly pass is
 *   skipped, the inspect layer and the stage bar still report state.
 * - **One frame loop.** Every continuous scene shares one `requestAnimationFrame`
 *   loop that is only scheduled while at least one scene is on screen, in a
 *   visible tab, and has something to move. Off-screen scenes cost nothing.
 *
 * The runtime has no dependency on Lenis. It is emitted after the
 * motion runtime and before the interaction runtime.
 */
final class LiveRuntime
{
    /** Every hook the runtime reads starts with this prefix. */
    public const HOOK_PREFIX = 'data-nc-live';

    /** The attribute on `<script>` that names the runtime block. */
    public const SCRIPT_MARKER = 'data-ncanvas-live';

    /**
     * Whether rendered markup carries a live hook.
     *
     * Only attributes count: `group-data-[nc-live-state=active]:opacity-100`
     * styles *against* the runtime's state and must not summon it.
     */
    public static function isNeededFor(string $html): bool
    {
        return preg_match('/\s' . self::HOOK_PREFIX . '(?:-[a-z0-9-]+)?(?:[\s>]|=")/', $html) === 1;
    }

    /** The declarative runtime itself. */
    public static function script(): string
    {
        return self::resource('runtime/live.js');
    }

    /** The states the runtime owns (assembly boxes, inspect layer, stage rails, the glyph canvas). */
    public static function styles(): string
    {
        return self::resource('runtime/live.css');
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
