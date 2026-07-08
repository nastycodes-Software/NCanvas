<?php

declare(strict_types=1);

namespace NCanvas\Engine\Runtime;

/**
 * The declarative interaction runtime a published page ships with.
 *
 * Interactivity in a document is expressed as `data-nc-*` hooks on ordinary
 * authored elements — a Component opts into scroll reveals, a scroll-aware
 * header, inertia scrolling, theme-mode buttons or locale links by carrying an
 * attribute, never by shipping code of its own. The runtime is therefore the
 * same for every website, and it is emitted only when the rendered markup
 * actually contains one of the hooks, so a page of plain content stays script
 * free. The Builder canvas never receives it: the editor shows structure, not
 * behaviour.
 *
 * The runtime's visual states (the pending/revealed reveal states, the
 * drawn underline, the theme-switch transition) are the one stylesheet that
 * belongs to behaviour rather than authoring; it travels with the script.
 */
final class InteractionRuntime
{
    /** Attributes whose presence in the rendered HTML means the runtime is needed. */
    public const BEHAVIOUR_ATTRIBUTES = [
        'data-nc-reveal',
        'data-nc-underline',
        'data-nc-counter',
        'data-nc-morph-words',
        'data-nc-scroll-state',
        'data-nc-smooth-scroll',
        'data-nc-theme-mode',
        'data-nc-locale',
        'data-nc-filter',
        'data-nc-search-toggle',
        'data-nc-scrollspy',
        'data-nc-lightbox',
        'data-nc-scroll-step',
    ];

    /** localStorage key the theme-mode bootstrap and the runtime share. */
    public const THEME_MODE_STORAGE_KEY = 'nc-theme-mode';

    /**
     * Which environment a rendered document is running in.
     *
     * A page renders identically everywhere — same Components, same renderer,
     * same theme — but it may not *navigate* identically. Only a real visit to
     * the live site may be sent somewhere else automatically; every authoring
     * surface is a controlled rendering environment that must stay where it is.
     * The document states its environment once, on `<html>`, and the runtime
     * derives its whole navigation policy from that single fact.
     */
    public const CONTEXT_ATTRIBUTE = 'data-nc-runtime';

    /**
     * The origin the website is published under, when it has one.
     *
     * A preview is not served from the site's domain, so a link an author wrote
     * as a full address to their own site would otherwise look external to the
     * runtime. Naming the origin on the document is what lets one rule cover
     * both spellings of an internal link.
     */
    public const SITE_ORIGIN_ATTRIBUTE = 'data-nc-site-origin';

    /** A real visit to the published site: the only context that may redirect. */
    public const CONTEXT_PUBLIC = 'public';

    /** A Page rendered into an authoring preview (draft or published). */
    public const CONTEXT_PREVIEW = 'preview';

    /** The Builder canvas. */
    public const CONTEXT_BUILDER = 'builder';

    /** A Page Template preview. */
    public const CONTEXT_TEMPLATE_PREVIEW = 'template-preview';

    /** A Component preview. */
    public const CONTEXT_COMPONENT_PREVIEW = 'component-preview';

    /** @var list<string> */
    public const CONTEXTS = [
        self::CONTEXT_PUBLIC,
        self::CONTEXT_PREVIEW,
        self::CONTEXT_BUILDER,
        self::CONTEXT_TEMPLATE_PREVIEW,
        self::CONTEXT_COMPONENT_PREVIEW,
    ];

    /** Anything unknown is treated as an authoring surface, never as the live site. */
    public static function context(mixed $value): string
    {
        return is_string($value) && in_array($value, self::CONTEXTS, true) ? $value : self::CONTEXT_PUBLIC;
    }

    public static function isNeededFor(string $html): bool
    {
        foreach (self::BEHAVIOUR_ATTRIBUTES as $attribute) {
            if (str_contains($html, $attribute . '="') || str_contains($html, $attribute . '>') || str_contains($html, $attribute . ' ')) {
                return true;
            }
        }

        return false;
    }

    public static function script(): string
    {
        return self::resource('interactions.js');
    }

    public static function styles(): string
    {
        return self::resource('interactions.css');
    }

    /**
     * The blocking head snippet that applies the visitor's theme mode before
     * the first paint, so a dark visitor never sees a light flash (or the
     * reverse). It knows only the theme's default mode; the choice itself
     * lives in localStorage under {@see THEME_MODE_STORAGE_KEY}.
     */
    public static function themeModeBootstrap(string $defaultMode): string
    {
        $default = in_array($defaultMode, ['light', 'dark', 'system'], true) ? $defaultMode : 'light';

        return '<script data-ncanvas-theme-mode>(function(){try{var k=' . json_encode(self::THEME_MODE_STORAGE_KEY)
            . ',s=localStorage.getItem(k),m=(s==="light"||s==="dark"||s==="system")?s:' . json_encode($default)
            . ',e=m==="system"?(window.matchMedia&&matchMedia("(prefers-color-scheme: dark)").matches?"dark":"light"):m,r=document.documentElement;'
            . 'r.classList.toggle("dark",e==="dark");r.style.colorScheme=e;r.setAttribute("data-nc-theme-mode",m);r.setAttribute("data-nc-theme",e);}catch(err){}})();</script>';
    }

    private static function resource(string $file): string
    {
        static $cache = [];
        if (!isset($cache[$file])) {
            $raw = @file_get_contents(dirname(__DIR__, 2) . '/resources/runtime/' . $file);
            $cache[$file] = $raw === false ? '' : $raw;
        }

        return $cache[$file];
    }
}
