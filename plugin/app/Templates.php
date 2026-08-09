<?php

declare(strict_types=1);

namespace NCanvas;

use NCanvas\Engine\Domain\WebPage;
use NCanvas\Engine\Domain\Website;
use NCanvas\Engine\Rendering\DynamicPageInstance;
use NCanvas\Engine\Rendering\DynamicPageProviderContract;

/**
 * Pages that stand for many: a design for single posts, archives, the search
 * and the "not found" page. `routing_meta.wp_template` names what it is for:
 * `single:post`, `archive:product`, `tax:category`, `search` or `404`.
 */
final class Templates implements DynamicPageProviderContract
{
    public const POST_TYPE = 'ncanvas_template';

    public static function register(): void
    {
        register_post_type(self::POST_TYPE, ['public' => false, 'show_ui' => false, 'label' => 'NCanvas', 'supports' => ['title'], 'map_meta_cap' => true, 'capability_type' => 'page']);
    }

    public static function isTemplate(\WP_Post $post): bool
    {
        return $post->post_type === self::POST_TYPE;
    }

    /** What the page is a template for, or null. */
    public static function target(array $routingMeta): ?string
    {
        $target = $routingMeta['wp_template'] ?? null;

        return is_string($target) && preg_match('/^(?:(?:single|archive|tax):[a-z0-9_-]+|search|404)$/', $target) === 1 ? $target : null;
    }

    /** @return array<string, mixed> post columns that follow from the routing settings */
    public static function postFields(array $routingMeta, \WP_Post $post): array
    {
        $type = self::target($routingMeta) !== null ? self::POST_TYPE : (self::isTemplate($post) ? 'page' : $post->post_type);

        return $type === $post->post_type ? [] : ['post_type' => $type, 'post_parent' => 0];
    }

    /** @return array<string, string> what a page can be a template for => label */
    public static function targets(): array
    {
        $targets = [];
        foreach (get_post_types(['public' => true], 'objects') as $type) {
            if (in_array($type->name, ['page', 'attachment'], true)) {
                continue;
            }
            /* translators: %s: name of a content type, e.g. "Post" */
            $targets['single:' . $type->name] = sprintf(__('Single: %s', 'ncanvas'), $type->labels->singular_name);
            if ($type->has_archive || $type->name === 'post') {
                /* translators: %s: name of a content type, e.g. "Posts" */
                $targets['archive:' . $type->name] = sprintf(__('Archive: %s', 'ncanvas'), $type->labels->name);
            }
        }
        foreach (get_taxonomies(['public' => true], 'objects') as $taxonomy) {
            if ($taxonomy->name !== 'post_format') {
                /* translators: %s: name of a taxonomy, e.g. "Categories" */
                $targets['tax:' . $taxonomy->name] = sprintf(__('Archive: %s', 'ncanvas'), $taxonomy->labels->name);
            }
        }

        return $targets + ['search' => __('Search results', 'ncanvas'), '404' => __('Page not found (404)', 'ncanvas')];
    }

    /** The published template for the request WordPress has just resolved. */
    public static function forRequest(): ?string
    {
        $object = get_queried_object();
        $wanted = match (true) {
            is_404() => ['404'],
            is_search() => ['search'],
            is_singular() && $object instanceof \WP_Post => ['single:' . $object->post_type],
            is_home(), is_author(), is_date() => ['archive:post'],
            is_post_type_archive() => array_map(static fn (string $type): string => 'archive:' . $type, (array) get_query_var('post_type')),
            (is_category() || is_tag() || is_tax()) && $object instanceof \WP_Term => ['tax:' . $object->taxonomy, ...array_map(static fn (string $type): string => 'archive:' . $type, (array) (get_taxonomy($object->taxonomy)->object_type ?? []))],
            default => [],
        };
        if ($wanted === []) {
            return null;
        }
        global $wpdb;
        $found = [];
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- NCanvas' own tables have no WordPress API.
        foreach ($wpdb->get_results("SELECT p.id, p.post_id, p.routing_meta_json FROM {$wpdb->prefix}ncanvas_pages p JOIN {$wpdb->prefix}ncanvas_page_documents d ON d.page_id = p.id WHERE p.deleted_at IS NULL AND p.status = 'published' AND d.published_revision_id IS NOT NULL AND p.routing_meta_json LIKE '%wp_template%' ORDER BY p.updated_at") as $row) {
            $target = self::target((array) json_decode($row->routing_meta_json, true));
            if ($target !== null && self::speaks((int) $row->post_id)) {
                $found[$target] = $row->id;
            }
        }
        foreach ($wanted as $target) {
            if (isset($found[$target])) {
                return $found[$target];
            }
        }

        return null;
    }

    /** With Versolect each language can have its own template; one without a language serves them all. */
    private static function speaks(int $postId): bool
    {
        $language = function_exists('versolect_language_of') ? versolect_language_of('post', $postId) : null;

        return $language === null || $language === versolect_current_language();
    }

    /** What WordPress is showing right now, as the scope of a template. */
    public static function current(): DynamicPageInstance
    {
        $object = get_queried_object();
        if (is_singular() && $object instanceof \WP_Post) {
            return self::single($object);
        }

        return self::archive($GLOBALS['wp_query'], match (true) {
            is_404() => __('Page not found', 'ncanvas'),
            /* translators: %s: search words */
            is_search() => sprintf(__('Search results for “%s”', 'ncanvas'), get_search_query(false)),
            is_home() => $object instanceof \WP_Post ? get_the_title($object) : get_option('blogname'),
            default => (string) preg_replace('/^[^:]*:\s*(?=<span>)/', '', get_the_archive_title()),
        }, get_the_archive_description());
    }

    private static function single(\WP_Post $post): DynamicPageInstance
    {
        $data = Scopes::post($post) + Scopes::neighbours($post);
        $product = $post->post_type === 'product' && Scopes::hasShop() ? wc_get_product($post) : null;
        $extra = $product ? ['post' => $data] : [];
        if ($product) {
            $data = Scopes::product($product) + ['related' => array_map(Scopes::product(...), array_filter(array_map(wc_get_product(...), wc_get_related_products($product->get_id(), 4))))];
        }

        return new DynamicPageInstance(
            kind: $product ? 'product' : 'post',
            slug: self::slug((string) get_permalink($post)),
            title: $data['title'],
            scope: $data,
            description: $data['excerpt'] ?? $data['short_description'],
            image: $data['image'] !== '' ? $data['image'] : null,
            extra: $extra,
        );
    }

    private static function archive(\WP_Query $query, string $title, string $description): DynamicPageInstance
    {
        $page = max(1, (int) $query->get('paged'));
        $pages = (int) $query->max_num_pages;
        $link = static fn (int $number): string => $number >= 1 && $number <= $pages ? site_path((string) get_pagenum_link($number, false)) : '';
        // A query that never ran has none.
        $posts = $query->posts ?? [];
        $products = Scopes::hasShop() ? array_filter(array_map(static fn (\WP_Post $post): mixed => $post->post_type === 'product' ? wc_get_product($post) : null, $posts)) : [];

        return new DynamicPageInstance(
            kind: 'archive',
            slug: self::slug($page > 1 ? (string) get_pagenum_link($page, false) : (string) get_pagenum_link(1, false)),
            title: Scopes::text($title),
            scope: [
                'title' => Scopes::text($title),
                'description' => Scopes::text($description),
                'search' => get_search_query(false),
                'total' => (int) $query->found_posts,
                'empty' => $posts === [],
                'posts' => array_map(Scopes::post(...), $posts),
                'products' => array_map(Scopes::product(...), array_values($products)),
                'page' => $page,
                'pages' => $pages > 1 ? array_map(static fn (int $n): array => ['number' => $n, 'url' => $link($n), 'current' => $n === $page ? 'page' : ''], range(1, $pages)) : [],
                'previous_url' => $link($page - 1),
                'next_url' => $link($page + 1),
            ],
            description: Scopes::text($description) ?: null,
        );
    }

    private static function slug(string $url): string
    {
        return ltrim((string) wp_parse_url($url, PHP_URL_PATH), '/');
    }

    // ── For the builder ─────────────────────────────────────────

    public function kindOf(Website $website, WebPage $page): ?string
    {
        $target = self::target($page->routingMeta);

        return match (true) {
            $target === null => null,
            $target === 'single:product' && Scopes::hasShop() => 'product',
            str_starts_with($target, 'single:') => 'post',
            default => 'archive',
        };
    }

    public function instances(Website $website, WebPage $page, ?string $locale): array
    {
        return [];
    }

    public function find(Website $website, WebPage $page, string $slug, ?string $locale): ?DynamicPageInstance
    {
        $post = get_post(url_to_postid(home_url('/' . $slug)));

        return $post !== null && is_post_publicly_viewable($post) && 'single:' . $post->post_type === self::target($page->routingMeta) ? self::single($post) : null;
    }

    public function sample(Website $website, WebPage $page, ?string $locale): ?DynamicPageInstance
    {
        [$kind, $name] = explode(':', (string) self::target($page->routingMeta)) + [1 => ''];
        if ($kind === '404') {
            return self::archive(new \WP_Query(), __('Page not found', 'ncanvas'), '');
        }
        $type = match ($kind) {
            'tax' => get_taxonomy($name)->object_type ?? ['post'],
            'search' => 'post',
            default => $name,
        };
        $query = new \WP_Query(['post_type' => $type, 'post_status' => 'publish', 'posts_per_page' => $kind === 'single' ? 1 : (int) get_option('posts_per_page')]);
        if ($kind !== 'single') {
            return self::archive($query, __('Archive', 'ncanvas'), '');
        }
        if ($query->posts === []) {
            return null;
        }
        // Elements that show the post itself (content, comments) read the global one.
        $GLOBALS['post'] = $query->posts[0];
        setup_postdata($query->posts[0]);

        return self::single($query->posts[0]);
    }
}
