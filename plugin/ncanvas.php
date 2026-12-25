<?php

/**
 * Plugin Name:       NCanvas
 * Plugin URI:        https://github.com/nastycodes-Software/NCanvas
 * Description:       A visual website builder that works with WordPress: its pages, menus, media library, users and WooCommerce products. Website studio, components, templates, themes, forms and cookieless analytics.
 * Version:           0.1.1
 * Requires at least: 6.6
 * Requires PHP:      8.2
 * Author:            nasty.codes Software
 * Author URI:        https://nasty.codes
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       ncanvas
 * Domain Path:       /languages
 * Update URI:        https://github.com/nastycodes-Software/NCanvas
 *
 * @package NCanvas
 */

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

const NCANVAS_VERSION = '0.1.1';
const NCANVAS_FILE = __FILE__;

spl_autoload_register(static function (string $class): void {
    if (!str_starts_with($class, 'NCanvas\\')) {
        return;
    }
    $path = str_replace('\\', '/', substr($class, 8));
    $file = match (true) {
        str_starts_with($path, 'Engine/') => __DIR__ . '/engine/' . substr($path, 7) . '.php',
        str_starts_with($path, 'Framework/Standalone/') => __DIR__ . '/resources/runtime/standalone/src/' . substr($path, 21) . '.php',
        str_starts_with($path, 'Framework/') => __DIR__ . '/framework/' . substr($path, 10) . '.php',
        default => __DIR__ . '/app/' . $path . '.php',
    };
    if (is_file($file)) {
        require $file;
    }
});

require __DIR__ . '/app/functions.php';

register_activation_hook(__FILE__, [NCanvas\Installer::class, 'activate']);
register_deactivation_hook(__FILE__, [NCanvas\Installer::class, 'deactivate']);
add_action('plugins_loaded', [NCanvas\Plugin::class, 'boot']);
