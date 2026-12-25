<?php

declare(strict_types=1);

namespace NCanvas;

/** NCanvas in the WordPress administration: its screen, and the ways into it from pages and posts. */
final class Admin
{
    public static function register(): void
    {
        add_action('admin_menu', [self::class, 'menu']);
        add_action('admin_enqueue_scripts', [self::class, 'enqueue']);
        add_filter('page_row_actions', [self::class, 'rowActions'], 10, 2);
        add_filter('post_row_actions', [self::class, 'rowActions'], 10, 2);
        add_filter('display_post_states', [self::class, 'postStates'], 10, 2);
        add_action('admin_bar_menu', [self::class, 'adminBar'], 81);
        add_action('admin_post_ncanvas_app', [self::class, 'app']);
        add_action('admin_post_ncanvas_edit', [self::class, 'edit']);
        add_action('admin_post_ncanvas_release', [self::class, 'release']);
        add_action('enqueue_block_editor_assets', [self::class, 'blockEditor']);
        add_action('edit_form_after_title', [self::class, 'classicEditor']);
        add_filter('plugin_action_links_' . plugin_basename(NCANVAS_FILE), static fn (array $links): array => ['<a href="' . esc_url(self::url('/web')) . '">' . esc_html__('Open', 'ncanvas') . '</a>', ...$links]);
        add_action('admin_notices', static function (): void {
            if (current_user_can('manage_options') && get_option('permalink_structure') === '') {
                wp_admin_notice(wp_kses_post(sprintf(
                    /* translators: %s: address of the permalink settings */
                    __('NCanvas needs readable addresses. Choose any structure except “Plain” in the <a href="%s">permalink settings</a>.', 'ncanvas'),
                    esc_url(admin_url('options-permalink.php')),
                )), ['type' => 'warning']);
            }
        });
    }

    /** The address of a builder screen, e.g. `/web/forms/form_x`. */
    public static function url(string $route): string
    {
        return admin_url('admin.php?page=ncanvas#' . $route);
    }

    /** The document editor of a page. */
    public static function editUrl(string $pageId): string
    {
        return self::url('/web/' . WEBSITE . '/builder/' . rawurlencode($pageId));
    }

    public static function menu(): void
    {
        $icon = 'data:image/svg+xml;base64,' . base64_encode('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64" fill="black"><path d="M20 6H58V26H42A16 16 0 0 0 26 42V58H6V20A14 14 0 0 1 20 6ZM58 29.5L29.5 58V42A12.5 12.5 0 0 1 42 29.5Z"/></svg>');
        $screen = static function (): void {
            echo self::entry() === null
                ? '<div class="wrap"><p>' . esc_html__('The interface of NCanvas has not been built. Run bin/build.sh.', 'ncanvas') . '</p></div>'
                : '<iframe id="ncanvas-frame" title="NCanvas" class="hide-if-no-js" data-src="' . esc_url(admin_url('admin-post.php?action=ncanvas_app')) . '"></iframe><noscript><div class="wrap"><p>' . esc_html__('NCanvas needs JavaScript.', 'ncanvas') . '</p></div></noscript>';
        };
        add_menu_page('NCanvas', 'NCanvas', 'edit_pages', 'ncanvas', $screen, $icon, 21);
        foreach ([
            '/web' => [__('Overview', 'ncanvas'), 'edit_pages'],
            '/web/websites/new' => [__('Website studio', 'ncanvas'), 'edit_theme_options'],
            '/web/' . WEBSITE . '/pages' => [__('Pages', 'ncanvas'), 'edit_pages'],
            '/web/templates' => [__('Page templates', 'ncanvas'), 'edit_pages'],
            '/web/components' => [__('Components', 'ncanvas'), 'edit_pages'],
            '/web/themes' => [__('Designs', 'ncanvas'), 'edit_pages'],
            '/web/' . WEBSITE . '/forms' => [__('Forms', 'ncanvas'), 'edit_pages'],
            '/web/' . WEBSITE . '/analytics' => [__('Analytics', 'ncanvas'), 'edit_others_pages'],
            '/web/' . WEBSITE . '/settings' => [__('Settings', 'ncanvas'), 'manage_options'],
        ] as $route => [$label, $capability]) {
            add_submenu_page('ncanvas', $label, $label, $capability, $route === '/web' ? 'ncanvas' : 'admin.php?page=ncanvas#' . $route, $route === '/web' ? $screen : '');
        }
    }

    public static function enqueue(string $hook): void
    {
        if ($hook !== 'toplevel_page_ncanvas' || self::entry() === null) {
            return;
        }
        wp_enqueue_media();
        wp_enqueue_style('ncanvas-admin', plugins_url('resources/admin.css', NCANVAS_FILE), [], NCANVAS_VERSION);
        wp_enqueue_style('ncanvas-media', plugins_url('resources/media.css', NCANVAS_FILE), ['media-views'], NCANVAS_VERSION);
        wp_enqueue_script('ncanvas-admin', plugins_url('resources/admin.js', NCANVAS_FILE), ['media-views'], NCANVAS_VERSION, true);
        // Notices of other plugins would push the builder down.
        remove_all_actions('admin_notices');
        remove_all_actions('all_admin_notices');
    }

    /** @return ?array{file: string, css?: list<string>} what Vite built, or null before the first build */
    private static function entry(): ?array
    {
        $manifest = json_decode((string) @file_get_contents(dirname(__DIR__) . '/dist/.vite/manifest.json'), true);

        return $manifest['src/main.tsx'] ?? null;
    }

    /** The interface: a document of its own, so its styles and those of wp-admin and other plugins never meet. */
    public static function app(): void
    {
        $entry = self::entry();
        if ($entry === null || !current_user_can('edit_pages')) {
            wp_die(esc_html__('You are not allowed to open NCanvas.', 'ncanvas'), '', ['response' => 403]);
        }
        nocache_headers();
        header('Content-Type: text/html; charset=utf-8');
        header('X-Frame-Options: SAMEORIGIN');
        $base = plugins_url('dist/', NCANVAS_FILE);
        echo '<!doctype html><html lang="' . esc_attr(get_bloginfo('language')) . '" data-ncanvas-theme="light"><head>';
        // Before the first paint, so a dark screen never flashes.
        wp_print_inline_script_tag('document.documentElement.dataset.ncanvasTheme=parent.document.documentElement.dataset.ncanvasTheme||"light"');
        echo '<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>NCanvas</title>';
        foreach ($entry['css'] ?? [] as $css) {
            wp_enqueue_style($css, $base . $css, [], NCANVAS_VERSION);
        }
        wp_print_styles($entry['css'] ?? []);
        echo '</head><body><div id="ncanvas"></div>';
        // The React of WordPress, which dist/ is built against (web/vite.config.ts).
        wp_print_scripts(['react', 'react-dom', 'react-jsx-runtime']);
        wp_print_inline_script_tag('window.ncanvas=' . wp_json_encode(self::config(), JSON_HEX_TAG | JSON_HEX_AMP) . ';');
        wp_print_script_tag(['type' => 'module', 'src' => $base . $entry['file']]);
        echo '</body></html>';
        exit;
    }

    /** @return array<string, mixed> */
    private static function config(): array
    {
        $user = wp_get_current_user();

        return [
            'rest' => esc_url_raw(rest_url('ncanvas/v1')),
            'nonce' => wp_create_nonce('wp_rest'),
            'locale' => str_starts_with(get_user_locale(), 'de') ? 'de' : 'en',
            'user' => ['id' => $user->ID, 'name' => $user->display_name, 'email' => $user->user_email],
            'permissions' => Permissions::granted(),
            'website' => WEBSITE,
            'uploads' => NCANVAS_UPLOADS . '/',
            'home' => home_url('/'),
            'admin' => admin_url(),
            'templates' => Templates::targets(),
            'shop' => Scopes::hasShop(),
            'seoPlugin' => Front::seoPlugin(),
            'versolect' => function_exists('versolect_languages'),
            'ai' => Ai::available(),
            'wordpressCss' => (string) file_get_contents(dirname(__DIR__) . '/resources/wordpress.css'),
            'version' => NCANVAS_VERSION,
            ...(current_user_can('manage_options') ? ['system' => ['wordpress' => get_bloginfo('version'), 'php' => PHP_VERSION]] : []),
            'update' => Updater::config(),
        ];
    }

    // ── From WordPress into the builder and back ────────────────

    private static function canBuild(\WP_Post $post): bool
    {
        // The shop's own pages and its products keep WooCommerce's editor; their look comes from templates.
        return is_post_type_viewable($post->post_type) && !in_array($post->post_type, ['attachment', 'product'], true)
            && !in_array($post->post_status, ['trash', 'auto-draft'], true)
            && (int) get_option('page_for_posts') !== $post->ID
            && current_user_can('edit_post', $post->ID) && current_user_can('edit_pages');
    }

    private static function actionUrl(string $action, int $postId): string
    {
        return wp_nonce_url(admin_url("admin-post.php?action=ncanvas_{$action}&post={$postId}"), "ncanvas_{$action}_{$postId}");
    }

    public static function rowActions(array $actions, \WP_Post $post): array
    {
        if (self::canBuild($post)) {
            $actions['ncanvas'] = '<a href="' . esc_url(self::actionUrl('edit', $post->ID)) . '">' . esc_html__('Edit with NCanvas', 'ncanvas') . '</a>';
        }

        return $actions;
    }

    public static function postStates(array $states, \WP_Post $post): array
    {
        if (Pages::pageId($post->ID) !== null) {
            $states['ncanvas'] = 'NCanvas';
        }

        return $states;
    }

    public static function adminBar(\WP_Admin_Bar $bar): void
    {
        $post = is_admin() ? null : get_queried_object();
        if ($post instanceof \WP_Post && self::canBuild($post)) {
            $bar->add_node(['id' => 'ncanvas', 'title' => esc_html__('Edit with NCanvas', 'ncanvas'), 'href' => self::actionUrl('edit', $post->ID)]);
        } elseif (!is_admin() && current_user_can('edit_pages') && !is_singular() && ($template = Templates::forRequest()) !== null) {
            $bar->add_node(['id' => 'ncanvas', 'title' => esc_html__('Edit template with NCanvas', 'ncanvas'), 'href' => self::editUrl($template)]);
        }
    }

    public static function edit(): void
    {
        $post = self::requested('edit');
        $pageId = PageSync::adopt($post);
        wp_safe_redirect(self::editUrl($pageId));
        exit;
    }

    public static function release(): void
    {
        $post = self::requested('release');
        PageSync::release($post);
        wp_safe_redirect((string) get_edit_post_link($post->ID, 'raw'));
        exit;
    }

    private static function requested(string $action): \WP_Post
    {
        $id = absint($_GET['post'] ?? 0);
        check_admin_referer("ncanvas_{$action}_{$id}");
        $post = get_post($id);
        if ($post === null || !self::canBuild($post)) {
            wp_die(esc_html__('You are not allowed to edit this page.', 'ncanvas'), '', ['response' => 403]);
        }

        return $post;
    }

    private static function hint(\WP_Post $post): string
    {
        return Pages::pageId($post->ID) !== null
            ? __('This page is designed with NCanvas. Its title, address and publication are the same here and there; its content is edited in the builder.', 'ncanvas')
            : __('This page can be designed with NCanvas. Its present content is taken along.', 'ncanvas');
    }

    public static function blockEditor(): void
    {
        $post = get_post();
        if (!$post instanceof \WP_Post || !self::canBuild($post)) {
            return;
        }
        $actions = [['label' => __('Edit with NCanvas', 'ncanvas'), 'url' => html_entity_decode(self::actionUrl('edit', $post->ID))]];
        if (Pages::pageId($post->ID) !== null) {
            $actions[] = ['label' => __('Return to the WordPress editor', 'ncanvas'), 'url' => html_entity_decode(self::actionUrl('release', $post->ID))];
        }
        wp_add_inline_script('wp-edit-post', sprintf(
            'wp.domReady(function(){wp.data.dispatch("core/notices").createInfoNotice(%s,{id:"ncanvas",isDismissible:true,actions:%s})});',
            wp_json_encode(self::hint($post), JSON_HEX_TAG),
            wp_json_encode($actions, JSON_HEX_TAG),
        ));
    }

    public static function classicEditor(\WP_Post $post): void
    {
        if (!self::canBuild($post)) {
            return;
        }
        echo '<div class="notice notice-info inline"><p>' . esc_html(self::hint($post)) . '</p><p><a class="button button-primary" href="' . esc_url(self::actionUrl('edit', $post->ID)) . '">' . esc_html__('Edit with NCanvas', 'ncanvas') . '</a>';
        if (Pages::pageId($post->ID) !== null) {
            echo ' <a class="button" href="' . esc_url(self::actionUrl('release', $post->ID)) . '">' . esc_html__('Return to the WordPress editor', 'ncanvas') . '</a>';
        }
        echo '</p></div>';
    }
}
