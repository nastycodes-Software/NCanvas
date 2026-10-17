<?php

declare(strict_types=1);

namespace NCanvas\Engine\Runtime;

/**
 * The analytics runtime a published page ships with.
 *
 * Unlike the interaction runtime it is not keyed on a hook in the markup:
 * a website that has analytics switched on gets it on every page, and one
 * that has not gets nothing. What it may record — pageviews without asking,
 * behaviour after consent, replay after consent — is the website's policy,
 * written into the page as the runtime's configuration and enforced again
 * by the ingest endpoint.
 *
 * The runtime names this installation's collect endpoint, which is the one
 * thing in a deployed page that points away from the site. The standalone
 * validator accepts exactly that origin, inside exactly this script block
 * and the configuration it reads.
 */
final class AnalyticsRuntime
{
    /** The attribute the renderer marks this runtime's own script block with. */
    public const SCRIPT_MARKER = 'data-ncanvas-analytics';

    /** The element that carries the runtime's configuration. */
    public const CONFIG_ATTRIBUTE = 'data-nc-analytics';

    /** The node identity behaviour events refer to; emitted on the elements that matter. */
    public const NODE_ATTRIBUTE = 'data-nc-n';

    /** Where the collect endpoint lives, relative to the installation's public URL. */
    public const COLLECT_PATH = '/api/v1/web/collect/';

    /**
     * @param array<string, mixed> $config the collect `endpoint`, the `replay_src`, the `page` and
     *        what {@see \NCanvas\Engine\Analytics\AnalyticsSettings::runtimeConfig()} says.
     *        No environment: the same artifact goes to production and to staging, and the
     *        ingest endpoint tells them apart by the origin the events arrive from.
     */
    public static function script(array $config): string
    {
        $json = json_encode($config, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?: '{}';

        return '<script type="application/json" ' . self::CONFIG_ATTRIBUTE . '>' . $json . '</script>'
            . '<script ' . self::SCRIPT_MARKER . '>' . self::resource('analytics.js') . '</script>';
    }

    /**
     * The replay recorder. It is not part of a release: the runtime loads it
     * from the installation's collect endpoint (`<endpoint>/replay.js`), and
     * only once the visitor consented and the session was sampled.
     */
    public static function replayScript(): string
    {
        return self::resource('replay.js');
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
