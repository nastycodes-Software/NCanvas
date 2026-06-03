<?php

declare(strict_types=1);

namespace NCanvas;

final class Installer
{
    private const SCHEMA = 1;

    public static function activate(bool $networkWide = false): void
    {
        if (!$networkWide) {
            self::install();

            return;
        }
        foreach (get_sites(['fields' => 'ids', 'number' => 0]) as $site) {
            switch_to_blog((int) $site);
            self::install();
            restore_current_blog();
        }
    }

    public static function deactivate(): void
    {
        wp_clear_scheduled_hook('ncanvas_daily');
        flush_rewrite_rules();
    }

    /** Also runs on boot, so an update or a new site of a network installs itself. */
    public static function install(): void
    {
        if ((int) get_option('ncanvas_schema') >= self::SCHEMA) {
            return;
        }
        global $wpdb;
        $sql = strtr((string) file_get_contents(dirname(__DIR__) . '/app/schema.sql'), [
            '{prefix}web_' => $wpdb->prefix . 'ncanvas_',
            '{collate}' => $wpdb->has_cap('utf8mb4') ? 'DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci' : $wpdb->get_charset_collate(),
        ]);
        foreach (array_filter(array_map('trim', explode(";\n", $sql))) as $statement) {
            // phpcs:ignore WordPress.DB, PluginCheck.Security.DirectDB -- the plugin's own schema file.
            if ($wpdb->query($statement) === false) {
                update_option('ncanvas_install_error', $wpdb->last_error, false);

                return;
            }
        }
        $language = strtolower(substr(get_locale(), 0, 2));
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- NCanvas' own tables have no WordPress API.
        $wpdb->query($wpdb->prepare(
            "INSERT IGNORE INTO {$wpdb->prefix}ncanvas_websites (id, workspace_id, name, slug, status, default_language, supported_languages_json, runtime_key, created_at) VALUES (%s, %s, %s, 'site', 'active', %s, %s, %s, %s)",
            WEBSITE,
            WORKSPACE,
            get_option('blogname'),
            $language,
            wp_json_encode([$language]),
            wp_generate_password(24, false),
            gmdate(DATE_ATOM),
        ));
        delete_option('ncanvas_install_error');
        update_option('ncanvas_schema', self::SCHEMA);
    }
}
