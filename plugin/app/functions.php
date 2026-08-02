<?php

declare(strict_types=1);

namespace NCanvas;

if (!defined('ABSPATH')) {
    exit;
}

/** One WordPress site is one workspace with one website. */
const WORKSPACE = 'wp';
const WEBSITE = 'site';

/**
 * URL path of the uploads folder without a trailing slash, e.g. `/wp-content/uploads`.
 * shortcut: assumes uploads are served from the site's own host; a CDN plugin rewrites them in the output.
 */
define('NCANVAS_UPLOADS', untrailingslashit((string) wp_parse_url(wp_get_upload_dir()['baseurl'], PHP_URL_PATH)));

/** The file on disk behind a root-relative URL in the uploads folder, or null. */
function upload_file(?string $path): ?string
{
    $path = rawurldecode((string) $path);
    if (!is_upload($path)) {
        return null;
    }

    return wp_get_upload_dir()['basedir'] . substr($path, strlen(NCANVAS_UPLOADS));
}

/** Whether a value is a root-relative URL of a file in the uploads folder. */
function is_upload(string $path): bool
{
    return str_starts_with($path, NCANVAS_UPLOADS . '/') && validate_file($path) === 0 && preg_match('/[\x00-\x1f"\'<>\\\\]/', $path) === 0;
}

/** A URL of this site as a root-relative path; any other URL unchanged. */
function site_path(string $url): string
{
    $home = wp_parse_url(home_url());
    $parts = wp_parse_url($url);
    if (!is_array($parts) || !is_array($home) || (isset($parts['host']) && strcasecmp($parts['host'], $home['host'] ?? '') !== 0)) {
        return $url;
    }
    $path = $parts['path'] ?? '/';

    return ($path === '/' ? '/' : untrailingslashit($path)) . (isset($parts['query']) ? '?' . $parts['query'] : '') . (isset($parts['fragment']) ? '#' . $parts['fragment'] : '');
}

/**
 * The engine's own texts (`resources/lang`), addressed by key.
 *
 * @param array<string, string|int|float> $params values for `:name` placeholders
 */
function t(string $key, array $params = [], ?string $locale = null): string
{
    static $texts = [];
    $locale = strtolower(substr($locale ?? determine_locale(), 0, 2)) === 'de' ? 'de' : 'en';
    foreach (array_unique([$locale, 'en']) as $language) {
        $texts[$language] ??= json_decode((string) file_get_contents(dirname(__DIR__) . "/resources/lang/{$language}.json"), true) ?: [];
        if (isset($texts[$language][$key])) {
            $key = $texts[$language][$key];
            break;
        }
    }
    uksort($params, static fn (string $a, string $b): int => strlen($b) <=> strlen($a));
    foreach ($params as $name => $value) {
        $key = str_replace(':' . $name, (string) $value, $key);
    }

    return $key;
}

/** Into the error log of the server: what went wrong where nobody is there to be told. */
function log(string $message): void
{
    error_log('[ncanvas] ' . $message); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- not debugging.
}

/** File operations WordPress has no function for. The files are NCanvas' own, in the uploads folder. */
function files(): \WP_Filesystem_Direct
{
    require_once ABSPATH . 'wp-admin/includes/class-wp-filesystem-base.php';
    require_once ABSPATH . 'wp-admin/includes/class-wp-filesystem-direct.php';

    return new \WP_Filesystem_Direct(null);
}

/**
 * A service of the engine.
 *
 * @template T of object
 * @param class-string<T> $class
 * @return T
 */
function make(string $class): object
{
    return Plugin::container()->make($class);
}
