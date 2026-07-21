<?php

declare(strict_types=1);

namespace NCanvas;

/**
 * Where visitors' uploads are kept.
 *
 * WordPress has no folder outside the webroot, so the name is secret, listing
 * is off and Apache is told to refuse; downloads go through a permission check.
 */
final class PrivateFolder
{
    public static function path(): string
    {
        // Lets a host with a folder outside the webroot use it.
        if (defined('NCANVAS_PRIVATE_DIR')) {
            return (string) NCANVAS_PRIVATE_DIR;
        }
        $secret = (string) get_option('ncanvas_private_folder');
        if ($secret === '') {
            $secret = wp_generate_password(32, false);
            update_option('ncanvas_private_folder', $secret, false);
        }
        $path = wp_get_upload_dir()['basedir'] . '/ncanvas-private-' . $secret;
        if (!is_dir($path) && wp_mkdir_p($path)) {
            file_put_contents($path . '/.htaccess', "Require all denied\n");
            file_put_contents($path . '/index.php', "<?php\n");
        }

        return $path;
    }
}
