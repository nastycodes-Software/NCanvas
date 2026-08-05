<?php

declare(strict_types=1);

// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Messages are sent as JSON and escaped where they are shown.

namespace NCanvas;

use NCanvas\Engine\Domain\WebMenu;
use NCanvas\Engine\Repositories\WebMenuRepositoryContract;

/** WordPress menus (Appearance → Menus) as the engine's menus. */
final class Menus implements WebMenuRepositoryContract
{
    private const ID_META = '_ncanvas_id';
    private const IDENTIFIER_META = '_ncanvas_identifier';
    private const DATA_META = '_ncanvas_metadata';

    public static function register(): void
    {
        // A menu somebody arranged in WordPress is no longer rebuilt from the page tree.
        add_action('wp_update_nav_menu', static function (int $termId): void {
            $data = get_term_meta($termId, self::DATA_META, true);
            if (is_admin() && is_array($data) && ($data['auto_generated'] ?? false)) {
                update_term_meta($termId, self::DATA_META, ['auto_generated' => false] + $data);
            }
        });
    }

    public function create(WebMenu $menu): WebMenu
    {
        $name = $menu->name;
        for ($n = 2; wp_get_nav_menu_object($name) !== false; $n++) {
            $name = $menu->name . ' ' . $n;
        }
        $termId = wp_create_nav_menu(wp_slash($name));
        if (is_wp_error($termId)) {
            throw new \RuntimeException($termId->get_error_message());
        }
        update_term_meta($termId, self::ID_META, $menu->id);
        update_term_meta($termId, self::IDENTIFIER_META, $menu->identifier);
        update_term_meta($termId, self::DATA_META, wp_slash($menu->metadata));
        if ($menu->description !== null) {
            wp_update_term($termId, 'nav_menu', ['description' => $menu->description]);
        }

        return self::menu(get_term($termId, 'nav_menu'));
    }

    public function update(string $id, array $data): WebMenu
    {
        $term = self::term($id) ?? throw new \RuntimeException("Menu [{$id}] not found.");
        $fields = array_intersect_key($data, ['name' => 1, 'description' => 1]);
        if ($fields !== [] && ($fields['name'] ?? $term->name) !== $term->name && wp_get_nav_menu_object($fields['name']) !== false) {
            unset($fields['name']);
        }
        if ($fields !== []) {
            wp_update_term($term->term_id, 'nav_menu', wp_slash(array_map(strval(...), $fields)));
        }
        if (isset($data['identifier'])) {
            update_term_meta($term->term_id, self::IDENTIFIER_META, $data['identifier']);
        }
        if (isset($data['metadata_json'])) {
            update_term_meta($term->term_id, self::DATA_META, wp_slash($data['metadata_json']));
        }

        return self::menu(get_term($term->term_id, 'nav_menu'));
    }

    public function delete(string $id): void
    {
        $term = self::term($id);
        if ($term !== null) {
            wp_delete_nav_menu($term->term_id);
        }
    }

    public function findById(string $id): ?WebMenu
    {
        $term = self::term($id);

        return $term !== null ? self::menu($term) : null;
    }

    public function findByWebsite(string $websiteId): array
    {
        return array_map(self::menu(...), wp_get_nav_menus());
    }

    public function findByIdentifier(string $websiteId, string $identifier): ?WebMenu
    {
        foreach ($this->findByWebsite($websiteId) as $menu) {
            if ($menu->identifier === $identifier) {
                return $menu;
            }
        }

        return null;
    }

    public static function term(string $id): ?\WP_Term
    {
        $term = preg_match('/^menu_wp(\d+)$/', $id, $m) === 1
            ? get_term((int) $m[1], 'nav_menu')
            : (get_terms(['taxonomy' => 'nav_menu', 'hide_empty' => false, 'meta_key' => self::ID_META, 'meta_value' => $id])[0] ?? null); // phpcs:ignore WordPress.DB.SlowDBQuery -- meta_key is indexed and one row is wanted.

        return $term instanceof \WP_Term ? $term : null;
    }

    public static function idOf(int $termId): string
    {
        return get_term_meta($termId, self::ID_META, true) ?: 'menu_wp' . $termId;
    }

    private static function menu(\WP_Term $term): WebMenu
    {
        return WebMenu::fromArray([
            'id' => self::idOf($term->term_id),
            'website_id' => WEBSITE,
            'workspace_id' => WORKSPACE,
            'name' => wp_specialchars_decode($term->name, ENT_QUOTES),
            // Prefixed, so the studio's `main` never takes over a menu the site already had.
            'identifier' => get_term_meta($term->term_id, self::IDENTIFIER_META, true) ?: 'wp-' . $term->slug,
            'description' => $term->description,
            'metadata_json' => get_term_meta($term->term_id, self::DATA_META, true) ?: [],
        ]);
    }
}
