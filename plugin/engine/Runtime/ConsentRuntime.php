<?php

declare(strict_types=1);

namespace NCanvas\Engine\Runtime;

/**
 * The declarative consent runtime a published page ships with.
 *
 * A website that needs an opt-in authors an ordinary Component: a banner, a
 * settings dialog and the buttons in them, every text a normal localizable
 * element. What makes them behave is a handful of `data-nc-consent*` hooks
 * on those elements; the runtime knows no website, no wording and no
 * layout. Like the interaction runtime it is emitted only when the rendered
 * markup carries the host hook, and never into the Builder canvas.
 *
 * Consent is given per category. The categories are the ones the analytics
 * policy names ({@see \NCanvas\Engine\Analytics\AnalyticsSettings::CATEGORIES}):
 * `analytics` (cookieless measurement, a persistent visitor id), `behavior`
 * (clicks, scrolling, forms), `replay` (session recording) and `marketing`
 * (nothing of NCanvas's; for a website's own tags). `necessary` is always
 * on. NCanvas's own analytics runtime and Google Analytics both read the
 * decision from here, and nothing that needs a category runs without it.
 *
 * The runtime owns exactly one thing besides the UI state: Google Analytics
 * (gtag.js) is loaded, configured and given consent only after the visitor
 * opted in to `analytics`, and is disabled, its cookies removed and the page
 * reloaded when that consent is withdrawn. Before a decision nothing of it
 * exists on the page. The decision is persisted locally under a versioned
 * record, so a later change of purposes can ask again by raising the version.
 *
 * Hooks:
 *
 *   data-nc-consent                 host; carries the configuration
 *     data-nc-consent-ga="G-…"      Google Analytics 4 measurement id (empty: no analytics)
 *     data-nc-consent-version="1"   consent record version; raise it to ask again
 *     data-nc-consent-key="…"       localStorage key (default `nc-consent`)
 *   data-nc-consent-banner          the first-visit layer (hidden once decided)
 *   data-nc-consent-dialog          a <dialog> with the settings
 *   data-nc-consent-toggle="<category>"   a category's checkbox (analytics, behavior, replay, marketing)
 *   data-nc-consent-action="accept-all|necessary|settings|save|close"
 *   data-nc-consent-open            any element that opens the settings
 *
 * The host carries `data-nc-consent-state="pending|decided"` and, once
 * decided, `data-nc-consent-<category>="granted|denied"` for every category;
 * the document receives a `nc:consent` event with the record after every
 * change. The record is `{version, necessary: true, categories: {…},
 * analytics, updatedAt}` — `analytics` mirrors the category for pages
 * written before categories existed.
 */
final class ConsentRuntime
{
    public const HOST_ATTRIBUTE = 'data-nc-consent';

    /** The attribute the renderer marks this runtime's own script block with. */
    public const SCRIPT_MARKER = 'data-ncanvas-consent';

    /**
     * The third-party origins this runtime may load from — and only after
     * the visitor said yes.
     *
     * A deployed release is otherwise required to need nothing but its own
     * server ({@see \NCanvas\Engine\Deployment\StandaloneArtifactValidator}),
     * and analytics is the one thing that cannot honour that: the whole point
     * of the opt-in is to fetch a tag from Google once consent exists. So the
     * exception is named here, next to the code that performs it, rather than
     * left as a hole in the validator: exactly these hosts, from this
     * runtime's own script block, and nothing else.
     *
     * @var list<string>
     */
    public const CONSENTED_ORIGINS = ['www.googletagmanager.com'];

    public static function isNeededFor(string $html): bool
    {
        return str_contains($html, self::HOST_ATTRIBUTE . '="') || str_contains($html, self::HOST_ATTRIBUTE . '>') || str_contains($html, self::HOST_ATTRIBUTE . ' ');
    }

    public static function script(): string
    {
        return self::resource('consent.js');
    }

    public static function styles(): string
    {
        return self::resource('consent.css');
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
