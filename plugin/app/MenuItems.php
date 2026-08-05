<?php

declare(strict_types=1);

// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Messages are sent as JSON and escaped where they are shown.

namespace NCanvas;

use NCanvas\Engine\Domain\WebMenuItem;
use NCanvas\Engine\Repositories\WebMenuItemRepositoryContract;

final class MenuItems implements WebMenuItemRepositoryContract
{
    private const ID_META = '_ncanvas_id';
    private const HIDDEN_META = '_ncanvas_hidden';
    private const DATA_META = '_ncanvas_metadata';

    /** @var array<int, true> menus whose order is written out at the end of the request */
    private static array $unsorted = [];

    public function create(WebMenuItem $item): WebMenuItem
    {
        $term = Menus::term($item->menuId) ?? throw new \RuntimeException("Menu [{$item->menuId}] not found.");
        $id = $this->write($term->term_id, 0, [
            'menu-item-title' => $item->label,
            'menu-item-parent-id' => $item->parentId !== null ? (int) self::post($item->parentId)?->ID : 0,
            'menu-item-position' => $item->position,
            'menu-item-target' => $item->target === '_self' ? '' : $item->target,
            'menu-item-classes' => (string) $item->cssClass,
        ] + self::link($item->pageId, $item->url));
        update_post_meta($id, self::ID_META, $item->id);
        update_post_meta($id, self::DATA_META, wp_slash($item->metadata));
        if (!$item->isActive) {
            update_post_meta($id, self::HIDDEN_META, 1);
        }

        return self::item(get_post($id), $term->term_id);
    }

    public function update(string $id, array $data): WebMenuItem
    {
        $post = self::post($id) ?? throw new \RuntimeException("Menu item [{$id}] not found.");
        $termId = self::menuOf($post);
        $item = wp_setup_nav_menu_item(clone $post);
        $before = self::item($post, $termId);
        $fields = [
            'menu-item-title' => $data['label'] ?? $item->title,
            'menu-item-parent-id' => array_key_exists('parent_id', $data) ? ($data['parent_id'] ? (int) self::post($data['parent_id'])?->ID : 0) : (int) $item->menu_item_parent,
            'menu-item-position' => $data['position'] ?? $post->menu_order,
            'menu-item-target' => array_key_exists('target', $data) ? ($data['target'] === '_self' ? '' : $data['target']) : $item->target,
            'menu-item-classes' => array_key_exists('css_class', $data) ? (string) $data['css_class'] : implode(' ', (array) $item->classes),
            'menu-item-attr-title' => $item->attr_title,
            'menu-item-description' => $item->description,
            'menu-item-xfn' => $item->xfn,
        ];
        $url = $data['url'] ?? null;
        $pageId = $data['page_id'] ?? null;
        // An entry for a post, category or archive keeps that reference as long as its address was not changed.
        $relinked = (array_key_exists('url', $data) || array_key_exists('page_id', $data)) && ($url !== $before->url || $pageId !== $before->pageId);
        $fields += $relinked ? self::link($pageId, $url) : [
            'menu-item-type' => $item->type,
            'menu-item-object' => $item->object,
            'menu-item-object-id' => $item->object_id,
            'menu-item-url' => $item->url,
        ];
        $this->write($termId, $post->ID, $fields);
        if (array_key_exists('is_active', $data)) {
            $data['is_active'] ? delete_post_meta($post->ID, self::HIDDEN_META) : update_post_meta($post->ID, self::HIDDEN_META, 1);
        }
        if (isset($data['metadata_json'])) {
            update_post_meta($post->ID, self::DATA_META, wp_slash($data['metadata_json']));
        }

        return self::item(get_post($post->ID), $termId);
    }

    public function delete(string $id): void
    {
        $post = self::post($id);
        if ($post !== null) {
            wp_delete_post($post->ID, true);
        }
    }

    public function findById(string $id): ?WebMenuItem
    {
        $post = self::post($id);

        return $post !== null ? self::item($post, self::menuOf($post)) : null;
    }

    public function findByMenu(string $menuId): array
    {
        $term = Menus::term($menuId);
        if ($term === null) {
            return [];
        }

        return array_map(static fn (\WP_Post $post): WebMenuItem => self::item($post, $term->term_id), wp_get_nav_menu_items($term->term_id, ['update_post_term_cache' => false]) ?: []);
    }

    public function findByParent(string $parentId): array
    {
        $parent = $this->findById($parentId);

        return $parent === null ? [] : array_values(array_filter($this->findByMenu($parent->menuId), static fn (WebMenuItem $item): bool => $item->parentId === $parentId));
    }

    public function findRootItems(string $menuId): array
    {
        return array_values(array_filter($this->findByMenu($menuId), static fn (WebMenuItem $item): bool => $item->parentId === null));
    }

    public function deleteByMenu(string $menuId): void
    {
        foreach ($this->findByMenu($menuId) as $item) {
            $this->delete($item->id);
        }
    }

    public function maxPosition(string $menuId, ?string $parentId): int
    {
        $positions = array_map(static fn (WebMenuItem $item): int => $item->parentId === $parentId ? $item->position : 0, $this->findByMenu($menuId));

        return $positions === [] ? 0 : max($positions);
    }

    /** @param array<string, mixed> $fields */
    private function write(int $termId, int $id, array $fields): int
    {
        $result = wp_update_nav_menu_item($termId, $id, wp_slash($fields + ['menu-item-status' => 'publish']));
        if (is_wp_error($result)) {
            throw new \RuntimeException($result->get_error_message());
        }
        if (self::$unsorted === []) {
            add_action('shutdown', self::sort(...), 1);
        }
        self::$unsorted[$termId] = true;

        return $result;
    }

    /** The engine numbers siblings; WordPress numbers the whole menu, children after their parent. */
    public static function sort(): void
    {
        global $wpdb;
        foreach (array_keys(self::$unsorted) as $termId) {
            $children = [];
            foreach (wp_get_nav_menu_items($termId) ?: [] as $post) {
                $children[(int) $post->menu_item_parent][] = $post;
            }
            $order = 0;
            $number = static function (int $parent) use (&$number, &$order, $children, $wpdb): void {
                foreach ($children[$parent] ?? [] as $post) {
                    if ($post->menu_order !== ++$order) {
                        // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- wp_update_post() would save the whole item again; the cache is cleared below.
                        $wpdb->update($wpdb->posts, ['menu_order' => $order], ['ID' => $post->ID]);
                        clean_post_cache($post->ID);
                    }
                    $number($post->ID);
                }
            };
            $number(0);
        }
        self::$unsorted = [];
    }

    /** @return array<string, mixed> */
    private static function link(?string $pageId, ?string $url): array
    {
        $postId = $pageId !== null ? Pages::postId($pageId) : null;

        return $postId !== null
            ? ['menu-item-type' => 'post_type', 'menu-item-object' => get_post_type($postId), 'menu-item-object-id' => $postId]
            : ['menu-item-type' => 'custom', 'menu-item-url' => (string) $url];
    }

    private static function post(string $id): ?\WP_Post
    {
        $post = preg_match('/^mi_wp(\d+)$/', $id, $m) === 1
            ? get_post((int) $m[1])
            : (get_posts(['post_type' => 'nav_menu_item', 'post_status' => 'any', 'posts_per_page' => 1, 'meta_key' => self::ID_META, 'meta_value' => $id])[0] ?? null); // phpcs:ignore WordPress.DB.SlowDBQuery -- meta_key is indexed and one row is wanted.

        return $post instanceof \WP_Post && $post->post_type === 'nav_menu_item' ? $post : null;
    }

    private static function menuOf(\WP_Post $post): int
    {
        return (int) (wp_get_object_terms($post->ID, 'nav_menu', ['fields' => 'ids'])[0] ?? 0);
    }

    private static function idOf(int $postId): string
    {
        return get_post_meta($postId, self::ID_META, true) ?: 'mi_wp' . $postId;
    }

    private static function item(\WP_Post $post, int $termId): WebMenuItem
    {
        $item = wp_setup_nav_menu_item(clone $post);
        $target = $item->type === 'post_type' ? (int) $item->object_id : 0;
        $label = $item->title;
        // One menu serves every language: an entry leads to the translation of its page.
        $language = Front::language();
        if ($target > 0 && $language !== null && function_exists('versolect_translation')) {
            $translated = versolect_translation($target, $language);
            if ($translated !== null && $translated !== $target) {
                $label = $label === get_the_title($target) ? get_the_title($translated) : $label;
                $target = $translated;
                $item->url = get_permalink($translated);
            }
        }
        $pageId = $target > 0 ? Pages::pageId($target) : null;

        return WebMenuItem::fromArray([
            'id' => self::idOf($post->ID),
            'menu_id' => Menus::idOf($termId),
            'website_id' => WEBSITE,
            'workspace_id' => WORKSPACE,
            'parent_id' => (int) $item->menu_item_parent > 0 ? self::idOf((int) $item->menu_item_parent) : null,
            'label' => wp_specialchars_decode(wp_strip_all_tags($label), ENT_QUOTES),
            'url' => $pageId === null ? site_path((string) $item->url) : null,
            'page_id' => $pageId,
            'position' => $post->menu_order,
            'target' => $item->target ?: '_self',
            'css_class' => implode(' ', array_filter((array) $item->classes)),
            'is_active' => !get_post_meta($post->ID, self::HIDDEN_META, true),
            'metadata_json' => get_post_meta($post->ID, self::DATA_META, true) ?: [],
        ]);
    }
}
