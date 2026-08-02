<?php

declare(strict_types=1);

namespace NCanvas;

/** The engine's permissions as WordPress capabilities. */
final class Permissions
{
    private const CAPABILITIES = [
        'web.pages.design' => 'edit_theme_options',
        'web.pages.publish' => 'publish_pages',
        'web.websites.publish' => 'publish_pages',
        'web.assets.create' => 'upload_files',
        'web.assets.update' => 'upload_files',
        'web.assets.delete' => 'delete_others_posts',
        'web.analytics.view' => 'edit_others_pages',
        'web.analytics.manage' => 'manage_options',
        'web.settings.manage' => 'manage_options',
    ];

    /** Areas in which looking needs `edit_pages` and changing needs more. */
    private const CHANGES = [
        'websites' => 'edit_theme_options',
        'components' => 'edit_theme_options',
        'templates' => 'edit_theme_options',
        'themes' => 'edit_theme_options',
        'fonts' => 'edit_theme_options',
        'navigation' => 'edit_theme_options',
        'data' => 'edit_others_pages',
        'forms' => 'edit_others_pages',
        'redirects' => 'manage_options',
    ];

    public static function capability(string $permission): string
    {
        [, $area, $action] = explode('.', $permission) + [1 => '', 2 => ''];
        $capability = self::CAPABILITIES[$permission] ?? match (true) {
            $area === 'submissions' => 'edit_others_pages',
            $action !== 'view' && isset(self::CHANGES[$area]) => self::CHANGES[$area],
            default => 'edit_pages',
        };

        return (string) apply_filters('ncanvas_capability', $capability, $permission);
    }

    public static function allows(string $permission): bool
    {
        return current_user_can(self::capability($permission));
    }

    /** @return list<string> every permission the interface asks about that the current user has */
    public static function granted(): array
    {
        $all = [];
        foreach (['websites', 'pages', 'components', 'templates', 'themes', 'fonts', 'navigation', 'data', 'forms', 'redirects', 'assets', 'submissions'] as $area) {
            foreach (['view', 'create', 'update', 'delete'] as $action) {
                $all[] = "web.{$area}.{$action}";
            }
        }
        array_push($all, 'web.dashboard.view', 'web.pages.design', 'web.pages.publish', 'web.studio.create', 'web.websites.publish', 'web.fonts.import', 'web.rendering.preview', 'web.analytics.view', 'web.analytics.manage', 'web.settings.manage');

        return array_values(array_filter($all, [self::class, 'allows']));
    }
}
