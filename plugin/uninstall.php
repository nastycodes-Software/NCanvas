<?php

/** Deletes what only NCanvas can read. Pages, menus and media stay, with the readable content each page was published with. */

declare(strict_types=1);

if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

function ncanvas_uninstall_site(): void
{
    global $wpdb;
    // phpcs:disable WordPress.DB.DirectDatabaseQuery -- WordPress has no API to drop tables or delete by prefix; the cache is flushed below.
    foreach ($wpdb->get_col("SELECT ID FROM {$wpdb->posts} WHERE post_type = 'ncanvas_template'") as $template) {
        wp_delete_post((int) $template, true);
    }
    foreach ($wpdb->get_col($wpdb->prepare('SHOW TABLES LIKE %s', $wpdb->esc_like($wpdb->prefix . 'ncanvas_') . '%')) as $table) {
        $wpdb->query($wpdb->prepare('DROP TABLE IF EXISTS %i', $table));
    }
    require_once ABSPATH . 'wp-admin/includes/file.php';
    WP_Filesystem();
    global $wp_filesystem;
    $uploads = wp_get_upload_dir()['basedir'];
    $private = (string) get_option('ncanvas_private_folder');
    foreach ($private !== '' ? ['ncanvas', 'ncanvas-private-' . $private] : ['ncanvas'] as $folder) {
        $wp_filesystem?->delete($uploads . '/' . $folder, true);
    }
    foreach (['ncanvas_schema', 'ncanvas_install_error', 'ncanvas_private_folder'] as $option) {
        delete_option($option);
    }
    foreach (['_transient_ncanvas_', '_transient_timeout_ncanvas_'] as $prefix) {
        $wpdb->query($wpdb->prepare('DELETE FROM %i WHERE option_name LIKE %s', $wpdb->options, $wpdb->esc_like($prefix) . '%'));
    }
    foreach ([$wpdb->postmeta, $wpdb->termmeta] as $table) {
        // What a page contained before NCanvas stays: nobody else has a copy of it.
        $wpdb->query($wpdb->prepare("DELETE FROM %i WHERE meta_key LIKE %s AND meta_key <> '_ncanvas_original'", $table, $wpdb->esc_like('_ncanvas_') . '%'));
    }
    // phpcs:enable
    wp_cache_flush();
    wp_clear_scheduled_hook('ncanvas_daily');
}

if (is_multisite()) {
    foreach (get_sites(['fields' => 'ids', 'number' => 0]) as $ncanvas_site) {
        switch_to_blog((int) $ncanvas_site);
        ncanvas_uninstall_site();
        restore_current_blog();
    }
} else {
    ncanvas_uninstall_site();
}
