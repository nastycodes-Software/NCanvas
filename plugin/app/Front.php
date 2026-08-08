<?php

declare(strict_types=1);

namespace NCanvas;

use NCanvas\Engine\Repositories\WebPageDocumentRepositoryContract;
use NCanvas\Engine\Repositories\WebPageRepositoryContract;
use NCanvas\Engine\Runtime\InteractionRuntime;
use NCanvas\Engine\Services\WebDocumentService;
use NCanvas\Engine\Services\WebRoutingService;

/** Serves builder pages on the site: the engine renders the document, WordPress and its plugins take part in it. */
final class Front
{
    /** Set while a Versolect page is edited or shown. */
    private static ?string $language = null;

    /** The language prefix the visitor asked for, when the builder itself translates the page. */
    private static ?string $locale = null;

    private static ?string $pageId = null;

    private static bool $draft = false;

    public static function register(): void
    {
        add_action('init', [Templates::class, 'register']);
        Menus::register();
        add_filter('do_parse_request', [self::class, 'takeLocale'], 1);
        add_filter('redirect_canonical', static fn (mixed $url): mixed => self::$locale !== null ? false : $url);
        add_action('template_redirect', [self::class, 'redirect'], 1);
        add_filter('template_include', [self::class, 'template'], PHP_INT_MAX);
    }

    public static function language(): ?string
    {
        return self::$language;
    }

    /** Adopt the language of a post for the rest of the request. */
    public static function speak(?int $postId): void
    {
        if (function_exists('versolect_language_of')) {
            self::$language = ($postId !== null ? versolect_language_of('post', $postId) : null) ?? versolect_current_language();
        }
    }

    /** `/en/about` is the page `/about` in English, when the builder holds the translation. */
    public static function takeLocale(mixed $continue): mixed
    {
        $path = (string) wp_parse_url(self::requestUri(), PHP_URL_PATH);
        if (function_exists('versolect_current_language') || preg_match('~^/([a-z]{2}(?:-[a-z]{2})?)(/.*)?$~i', $path, $m) !== 1) {
            return $continue;
        }
        $site = make(\NCanvas\Engine\Repositories\WebsiteRepositoryContract::class)->findById(WEBSITE);
        $code = strtolower($m[1]);
        if ($site === null || $code === strtolower($site->defaultLanguage) || !in_array($code, array_map(strtolower(...), $site->supportedLanguages), true)) {
            return $continue;
        }
        $rest = rawurldecode(($m[2] ?? '') === '' ? '/' : $m[2]);
        foreach (make(WebPageRepositoryContract::class)->findByWebsite(WEBSITE) as $page) {
            if ($page->status === 'published' && untrailingslashit((string) $page->path) === untrailingslashit($rest)) {
                self::$locale = $code;
                $query = (string) wp_parse_url(self::requestUri(), PHP_URL_QUERY);
                $_SERVER['REQUEST_URI'] = wp_slash((($m[2] ?? '') === '' ? '/' : $m[2]) . ($query !== '' ? '?' . $query : ''));
                foreach (get_available_languages() as $installed) {
                    if (str_starts_with(strtolower($installed), substr($code, 0, 2))) {
                        switch_to_locale($installed);
                        break;
                    }
                }
                break;
            }
        }

        return $continue;
    }

    private static function requestUri(): string
    {
        return sanitize_url(wp_unslash($_SERVER['REQUEST_URI'] ?? '/'));
    }

    public static function redirect(): void
    {
        $path = rawurldecode((string) wp_parse_url(self::requestUri(), PHP_URL_PATH));
        $redirect = is_admin() ? null : make(WebRoutingService::class)->resolveRedirect(WEBSITE, $path === '/' ? '/' : untrailingslashit($path));
        if ($redirect !== null) {
            // The target is an administrator's entry and may lead to another site.
            wp_redirect(str_starts_with($redirect->targetPath, '/') ? Plugin::origin() . $redirect->targetPath : $redirect->targetPath, $redirect->statusCode, 'NCanvas'); // phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect
            exit;
        }
    }

    public static function template(string $template): string
    {
        // Empty: another plugin has already printed the page, e.g. WooCommerce's "coming soon".
        if ($template === '' || is_embed() || is_feed()) {
            return $template;
        }
        $post = is_singular() ? get_queried_object() : null;
        $own = $post instanceof \WP_Post ? Pages::pageId($post->ID) : null;
        if ($own !== null) {
            if (post_password_required($post)) {
                return $template;
            }
            self::$draft = is_preview() && current_user_can('edit_post', $post->ID);
            $document = make(WebPageDocumentRepositoryContract::class)->findByPage($own);
            self::$pageId = self::$draft || !empty($document['published_revision_id']) ? $own : null;
        } else {
            self::$pageId = Templates::forRequest();
        }

        return self::$pageId !== null ? __DIR__ . '/page.php' : $template;
    }

    public static function html(): string
    {
        $pageId = (string) self::$pageId;
        $post = get_queried_object();
        self::speak($post instanceof \WP_Post ? $post->ID : Pages::postId($pageId));
        if (is_singular()) {
            the_post();
        }
        $page = make(WebPageRepositoryContract::class)->findById($pageId);
        $template = $page !== null && Templates::target($page->routingMeta) !== null;
        $instance = $template ? Templates::current() : null;
        $documents = make(WebDocumentService::class);
        $html = self::$draft
            ? $documents->renderDraftPageHtml($pageId, self::$locale, InteractionRuntime::CONTEXT_PUBLIC, $instance)
            : $documents->renderPublishedPageHtml($pageId, self::$locale, InteractionRuntime::CONTEXT_PUBLIC, $instance);
        if (is_singular('product') && $template && function_exists('WC')) {
            WC()->structured_data->generate_product_data(wc_get_product(get_the_ID()));
        }

        return self::compose($html, $template && !is_singular());
    }

    /** Put `wp_head()`, `wp_body_open()` and `wp_footer()` into the engine's document. */
    private static function compose(string $html, bool $listing): string
    {
        [$head, $body] = explode('</head>', $html, 2);
        $seo = self::seoPlugin();
        // One voice for title, description and social cards: the SEO plugin's when there is one, else the builder's.
        if ($seo !== null) {
            $head = (string) preg_replace('~<title>.*?</title>|<meta (?:name="(?:description|robots|twitter:[^"]*)"|property="og:[^"]*")[^>]*>|<link rel="canonical"[^>]*>|<script type="application/ld\+json">.*?</script>~s', '', $head);
            add_theme_support('title-tag');
        } else {
            remove_action('wp_head', '_wp_render_title_tag', 1);
            remove_action('wp_head', '_block_template_render_title_tag', 1);
            remove_action('wp_head', 'rel_canonical');
            if (preg_match('~<meta name="robots" content="([^"]*)">~', $head, $robots) === 1) {
                $head = str_replace($robots[0], '', $head);
                $directives = array_intersect(array_map('trim', explode(',', $robots[1])), ['noindex', 'nofollow']);
                add_filter('wp_robots', static fn (array $rules): array => $rules + array_fill_keys($directives, true));
            }
        }
        if ($listing) {
            $head = (string) preg_replace('~<link rel="canonical"[^>]*>|<meta property="og:url"[^>]*>~', '', $head);
        }
        if (function_exists('versolect_alternates') || $listing) {
            $head = (string) preg_replace('~<link rel="alternate" hreflang[^>]*>~', '', $head);
        }
        if (str_contains($head, '<link rel="icon"')) {
            remove_action('wp_head', 'wp_site_icon', 99);
        }
        add_action('wp_enqueue_scripts', self::dropTheme(...), PHP_INT_MAX);
        add_action('wp_footer', self::dropTheme(...), 1);
        remove_action('wp_head', 'wp_custom_css_cb', 101);

        $capture = static function (callable $print): string {
            ob_start();
            $print();

            return (string) ob_get_clean();
        };
        $wpHead = $capture('wp_head');
        $wpBody = $capture('wp_body_open');
        $wpFooter = $capture('wp_footer');
        // Plugins' styles come first, so the page's own design has the last word.
        if (is_admin_bar_showing()) {
            $wpHead .= '<style>.admin-bar :is(.sticky,.fixed).top-0{top:var(--wp-admin--admin-bar--height,0px)}</style>';
        }
        $style = strpos($head, '<style data-ncanvas-document>');
        $head = substr($head, 0, (int) $style) . $wpHead . substr($head, (int) $style);
        $body = (string) preg_replace_callback('~<body>~', static fn (): string => '<body class="' . esc_attr(implode(' ', get_body_class('ncanvas'))) . '">' . $wpBody, $body, 1);
        $body = (string) preg_replace('~(<a [^>]*?class=")([^>]*? data-nc-cart="([^"]+)")~', '$1$3 $2', $body);
        // The runtimes are the same on every page: as files the browser fetches them once.
        $body = (string) preg_replace_callback('~<script (data-ncanvas-[\w-]+)>(.{2000,}?)</script>~s', static fn (array $m): string => self::scriptFile($m[2], $m[1]) ?? $m[0], $body);
        // The engine writes addresses without the final slash; with one in the permalinks each link would cost a redirect.
        $body = self::slashes($body);
        $head = (string) preg_replace_callback('~(<link rel="(?:canonical|alternate)"[^>]*href="|<meta property="og:url" content=")(/[^"]*)"~', static fn (array $m): string => $m[1] . esc_url(Plugin::origin() . $m[2]) . '"', self::slashes($head));
        $end = (int) strrpos($body, '</body>');

        return $head . '</head>' . substr($body, 0, $end) . $wpFooter . substr($body, $end);
    }

    private static function slashes(string $html): string
    {
        if (user_trailingslashit('/x') === '/x') {
            return $html;
        }

        return (string) preg_replace('~((?:href|action)="|property="og:url" content=")(/[\w%/\-]*[\w%\-])(?=["?#])~u', '$1$2/', $html);
    }

    private static function scriptFile(string $script, string $marker): ?string
    {
        $file = 'ncanvas/runtime/' . md5($script) . '.js';
        $folder = wp_get_upload_dir();
        if (!is_file($folder['basedir'] . '/' . $file) && (!wp_mkdir_p($folder['basedir'] . '/ncanvas/runtime') || file_put_contents($folder['basedir'] . '/' . $file, $script, LOCK_EX) === false)) {
            return null;
        }

        return '<script ' . $marker . ' src="' . esc_url($folder['baseurl'] . '/' . $file) . '"></script>';
    }

    /** The theme's styles and scripts belong to the theme's markup, which this page does not use. */
    public static function dropTheme(): void
    {
        $roots = array_unique([get_template_directory_uri(), get_stylesheet_directory_uri()]);
        foreach ([wp_styles(), wp_scripts()] as $assets) {
            foreach ($assets->queue as $handle) {
                $source = $assets->registered[$handle]->src ?? '';
                foreach ($roots as $root) {
                    if (is_string($source) && str_starts_with(set_url_scheme($source), set_url_scheme($root))) {
                        $assets->dequeue($handle);
                    }
                }
            }
        }
        wp_dequeue_style('global-styles');
        wp_dequeue_style('classic-theme-styles');
    }

    public static function seoPlugin(): ?string
    {
        return match (true) {
            defined('WPSEO_VERSION') => 'Yoast SEO',
            defined('RANK_MATH_VERSION') => 'Rank Math',
            defined('AIOSEO_VERSION') => 'All in One SEO',
            defined('SEOPRESS_VERSION') => 'SEOPress',
            defined('THE_SEO_FRAMEWORK_VERSION') => 'The SEO Framework',
            default => null,
        };
    }
}
