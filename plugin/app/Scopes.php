<?php

declare(strict_types=1);

namespace NCanvas;

use NCanvas\Engine\Domain\WebPage;
use NCanvas\Engine\Domain\Website;
use NCanvas\Engine\Rendering\BindingScopeProviderContract;
use NCanvas\Engine\Rendering\DynamicPageInstance;

/** What bindings can read of WordPress: the site, its posts and, with WooCommerce, the shop. */
final class Scopes implements BindingScopeProviderContract
{
    private const LIST_LENGTH = 12;

    public function scope(Website $website, WebPage $page, ?string $locale, ?DynamicPageInstance $instance): array
    {
        $language = Front::language() ?? '';
        static $scopes = [];
        $scopes[$language] ??= [
            'site' => self::site(),
            'posts' => array_map(self::post(...), get_posts(['numberposts' => self::LIST_LENGTH, 'suppress_filters' => false])),
        ] + (self::hasShop() ? ['shop' => self::shop()] : []);

        // On a template: the post, product or archive it shows.
        $scope = ($instance !== null ? [$instance->kind => $instance->scope] + $instance->extra : []) + $scopes[$language];

        /** Adds scopes bindings may read, e.g. `['data' => ['events' => [...]]]`. */
        return (array) apply_filters('ncanvas_scope', $scope, $page->toArray(), $locale);
    }

    public static function hasShop(): bool
    {
        return function_exists('wc_get_products');
    }

    /** @return array<string, mixed> */
    private static function site(): array
    {
        $logo = (int) get_theme_mod('custom_logo');

        return [
            'name' => self::text(get_option('blogname')),
            'tagline' => self::text(get_option('blogdescription')),
            'url' => site_path(home_url('/')),
            'logo' => $logo > 0 ? self::path(wp_get_attachment_image_url($logo, 'full')) : '',
            'icon' => self::path(get_site_icon_url()),
            'year' => wp_date('Y'),
            'privacy_url' => self::path(get_privacy_policy_url()),
            'login_url' => self::path(wp_login_url()),
        ];
    }

    /** @return array<string, mixed> */
    public static function post(\WP_Post $post): array
    {
        $image = (int) get_post_thumbnail_id($post);
        $locked = post_password_required($post);
        $author = (int) $post->post_author;
        // Only what the site's theme could show as well: protected fields stay out.
        $fields = array_filter(get_post_meta($post->ID), static fn (string $key): bool => !is_protected_meta($key, 'post'), ARRAY_FILTER_USE_KEY);

        return [
            'id' => $post->ID,
            'type' => $post->post_type,
            'title' => self::text(get_the_title($post)),
            'url' => self::path(get_permalink($post)),
            'excerpt' => $locked ? '' : self::text(self::excerpt($post)),
            'date' => get_the_date('', $post),
            'date_iso' => get_the_date('c', $post),
            'modified' => get_the_modified_date('', $post),
            'image' => $image > 0 ? self::path(wp_get_attachment_image_url($image, 'full')) : '',
            'image_alt' => $image > 0 ? (string) get_post_meta($image, '_wp_attachment_image_alt', true) : '',
            'author' => ['name' => get_the_author_meta('display_name', $author), 'url' => self::path(get_author_posts_url($author)), 'avatar' => (string) get_avatar_url($author)],
            'category' => self::terms($post, is_object_in_taxonomy($post->post_type, 'category') ? 'category' : (get_object_taxonomies($post->post_type)[0] ?? ''))[0] ?? ['name' => '', 'url' => ''],
            'categories' => self::terms($post, 'category'),
            'tags' => self::terms($post, 'post_tag'),
            'comment_count' => (int) $post->comment_count,
            'meta' => $locked ? [] : array_map(static fn (array $values): mixed => is_scalar($value = maybe_unserialize($values[0] ?? '')) ? $value : '', $fields),
        ];
    }

    /** @return array<string, mixed> the entry before and after a post, for its own page */
    public static function neighbours(\WP_Post $post): array
    {
        $previous = is_singular() ? get_previous_post() : null;
        $next = is_singular() ? get_next_post() : null;
        $link = static fn (mixed $post): array => $post instanceof \WP_Post ? ['title' => self::text(get_the_title($post)), 'url' => self::path(get_permalink($post))] : ['title' => '', 'url' => ''];

        return ['previous' => $link($previous), 'next' => $link($next)];
    }

    /** @return array<string, mixed> */
    public static function product(\WC_Product $product): array
    {
        $image = (int) $product->get_image_id();
        $picture = static fn (int $id): array => ['src' => self::path(wp_get_attachment_image_url($id, 'full')), 'alt' => (string) get_post_meta($id, '_wp_attachment_image_alt', true)];
        $attributes = [];
        foreach ($product->get_attributes() as $attribute) {
            if ($attribute instanceof \WC_Product_Attribute && $attribute->get_visible()) {
                $attributes[] = ['name' => wc_attribute_label($attribute->get_name()), 'value' => $product->get_attribute($attribute->get_name())];
            }
        }

        return [
            'id' => $product->get_id(),
            'title' => self::text($product->get_name()),
            'url' => self::path($product->get_permalink()),
            'sku' => $product->get_sku(),
            'type' => $product->get_type(),
            'short_description' => self::text($product->get_short_description()),
            'description' => self::text($product->get_description()),
            'image' => $image > 0 ? $picture($image)['src'] : self::path(wc_placeholder_img_src('full')),
            'image_alt' => $image > 0 ? $picture($image)['alt'] : '',
            'media' => array_map($picture, array_map(intval(...), array_filter([$image, ...$product->get_gallery_image_ids()]))),
            'price' => self::price($product->get_price_html(), $product->is_on_sale() && !$product->is_type('variable') ? (string) wc_get_price_to_display($product) : null),
            'regular_price' => $product->is_on_sale() && !$product->is_type('variable') ? self::text(wc_price((float) wc_get_price_to_display($product, ['price' => $product->get_regular_price()]))) : '',
            'price_note' => self::text($product->get_price_suffix()),
            'on_sale' => $product->is_on_sale(),
            'available' => $product->is_in_stock(),
            'stock' => self::text(wc_get_stock_html($product)) ?: wc_get_product_stock_status_options()[$product->is_in_stock() ? 'instock' : 'outofstock'],
            'rating' => (float) $product->get_average_rating(),
            'review_count' => $product->get_review_count(),
            'cart_url' => $product->add_to_cart_url(),
            'cart_label' => $product->add_to_cart_text(),
            // Makes WooCommerce's own script add the product without leaving the page.
            'cart_class' => $product->supports('ajax_add_to_cart') && $product->is_purchasable() && $product->is_in_stock() ? 'product_type_' . $product->get_type() . ' add_to_cart_button ajax_add_to_cart' : '',
            'categories' => self::terms(get_post($product->get_id()), 'product_cat'),
            'attributes' => $attributes,
        ];
    }

    /** @return array<string, mixed> */
    private static function shop(): array
    {
        $list = static fn (array $args): array => array_map(self::product(...), wc_get_products($args + ['status' => 'publish', 'visibility' => 'catalog', 'limit' => self::LIST_LENGTH]));
        $sale = wc_get_product_ids_on_sale();
        $categories = get_terms(['taxonomy' => 'product_cat', 'hide_empty' => true]);

        return [
            'url' => self::path(wc_get_page_permalink('shop')),
            'cart_url' => self::path(wc_get_cart_url()),
            'checkout_url' => self::path(wc_get_checkout_url()),
            'account_url' => self::path(wc_get_page_permalink('myaccount')),
            'latest' => $list(['orderby' => 'date', 'order' => 'DESC']),
            'featured' => $list(['featured' => true]),
            'on_sale' => $sale === [] ? [] : $list(['include' => $sale]),
            'categories' => array_map(static function (\WP_Term $term): array {
                $image = (int) get_term_meta($term->term_id, 'thumbnail_id', true);

                return ['id' => $term->term_id, 'name' => self::text($term->name), 'url' => self::path(get_term_link($term)), 'count' => $term->count, 'image' => $image > 0 ? self::path(wp_get_attachment_image_url($image, 'full')) : ''];
            }, is_array($categories) ? $categories : []),
        ];
    }

    /** @return list<array{name: string, url: string}> */
    private static function terms(?\WP_Post $post, string $taxonomy): array
    {
        $terms = $post !== null && $taxonomy !== '' ? get_the_terms($post, $taxonomy) : false;

        return is_array($terms) ? array_map(static fn (\WP_Term $term): array => ['name' => self::text($term->name), 'url' => self::path(get_term_link($term))], array_values($terms)) : [];
    }

    private static function excerpt(\WP_Post $post): string
    {
        return $post->post_excerpt !== '' ? $post->post_excerpt : wp_trim_words(excerpt_remove_blocks(strip_shortcodes($post->post_content)), 40);
    }

    private static function price(string $html, ?string $current): string
    {
        return self::text($current !== null ? wc_price((float) $current) : (string) preg_replace('~<small.*?</small>|<span class="screen-reader-text">.*?</span>~s', '', $html));
    }

    public static function text(mixed $value): string
    {
        return trim(html_entity_decode(wp_strip_all_tags((string) $value), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }

    private static function path(mixed $url): string
    {
        return is_string($url) ? site_path($url) : '';
    }
}
