<?php

declare(strict_types=1);

// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Messages are sent as JSON and escaped where they are shown.

namespace NCanvas;

use NCanvas\Engine\Domain\WebPage;
use NCanvas\Engine\Repositories\WebPageRepositoryContract;

/**
 * Builder pages are WordPress posts.
 *
 * The engine's row carries the builder's own fields and mirrors title, slug,
 * path, parent, order and status, so its queries keep working. Every write
 * goes to the post first; {@see PageSync} brings changes made in WordPress back.
 */
final class Pages implements WebPageRepositoryContract
{
    /** Set on the page the studio made as the home page, until publishing makes it the front page. */
    public const FRONT_META = '_ncanvas_front';

    /** True while this class writes a post, so the sync hooks do not answer. */
    public static bool $writing = false;

    public function __construct(private readonly WebPageRepositoryContract $rows)
    {
    }

    // ── The link between row and post ───────────────────────────

    public static function postId(string $pageId): ?int
    {
        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- NCanvas' own tables have no WordPress API.
        $id = $wpdb->get_var($wpdb->prepare("SELECT post_id FROM {$wpdb->prefix}ncanvas_pages WHERE id = %s", $pageId));

        return $id === null ? null : (int) $id;
    }

    public static function pageId(int $postId): ?string
    {
        return self::map()[$postId] ?? null;
    }

    /** @return array<int, string> post id => page id of every builder page that is not in the trash */
    public static function map(bool $refresh = false): array
    {
        static $map = [];
        $blog = get_current_blog_id();
        if ($refresh || !isset($map[$blog])) {
            global $wpdb;
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- NCanvas' own tables have no WordPress API.
            $map[$blog] = array_column($wpdb->get_results("SELECT post_id, id FROM {$wpdb->prefix}ncanvas_pages WHERE deleted_at IS NULL AND post_id IS NOT NULL"), 'id', 'post_id');
        }

        return $map[$blog];
    }

    /** The root-relative permalink a post has, or will have once it is published. */
    public static function path(\WP_Post $post): string
    {
        if (get_post_meta($post->ID, self::FRONT_META, true)) {
            return site_path(home_url('/'));
        }
        $published = clone $post;
        $published->post_status = 'publish';
        $published->filter = 'sample';
        $name = $published->post_name !== '' ? $published->post_name : sanitize_title($published->post_title, (string) $published->ID);
        // A draft may still carry a name another page uses; publishing makes it unique.
        $published->post_name = in_array($post->post_status, ['publish', 'private'], true) ? $name : wp_unique_post_slug($name, $published->ID, 'publish', $published->post_type, $published->post_parent);

        $uri = ltrim(get_page_uri($post->post_parent) . '/' . $published->post_name, '/');

        // WordPress would read the name from the database again, where a draft may have none yet.
        return rawurldecode(site_path(str_replace(['%postname%', '%pagename%', "%{$post->post_type}%"], [$published->post_name, $uri, $uri], (string) get_permalink($published, true))));
    }

    // ── Writing ─────────────────────────────────────────────────

    public function create(WebPage $page): WebPage
    {
        $postId = $page->postId ?? 0;
        if ($postId === 0) {
            $postId = $this->write(static fn (): int|\WP_Error => wp_insert_post(wp_slash([
                'post_type' => Templates::target($page->routingMeta) !== null ? Templates::POST_TYPE : 'page',
                'post_status' => 'draft',
                'post_title' => $page->title,
                'post_name' => $page->slug,
                'post_excerpt' => (string) $page->description,
                'post_parent' => $page->parentId !== null ? (int) self::postId($page->parentId) : 0,
                'menu_order' => $page->position,
            ]), true));
            if ($page->path === '/') {
                delete_post_meta_by_key(self::FRONT_META);
                update_post_meta($postId, self::FRONT_META, 1);
            }
        }
        $this->rows->create($page);
        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- NCanvas' own tables have no WordPress API.
        $wpdb->update($wpdb->prefix . 'ncanvas_pages', ['post_id' => $postId], ['id' => $page->id]);
        self::map(true);

        return $this->mirror($page->id);
    }

    public function update(string $id, array $data): WebPage
    {
        unset($data['path']);
        $postId = self::postId($id);
        $post = $postId !== null ? get_post($postId) : null;
        if ($post === null) {
            return $this->rows->update($id, $data);
        }
        $fields = [];
        foreach (['title' => 'post_title', 'slug' => 'post_name', 'description' => 'post_excerpt', 'position' => 'menu_order'] as $field => $column) {
            if (array_key_exists($field, $data)) {
                $fields[$column] = (string) $data[$field];
            }
        }
        if (array_key_exists('parent_id', $data)) {
            $fields['post_parent'] = is_string($data['parent_id']) && $data['parent_id'] !== '' ? (int) self::postId($data['parent_id']) : 0;
        }
        if (isset($data['status'])) {
            $fields['post_status'] = match (true) {
                $data['status'] !== 'published' => 'draft',
                // A private or password-protected page stays what it is when it is published again.
                $post->post_status === 'private' => 'private',
                default => 'publish',
            };
            if ($fields['post_status'] === 'publish') {
                // Otherwise WordPress reads a drafted future date as a schedule.
                $fields['post_date'] = $post->post_status === 'publish' ? $post->post_date : current_time('mysql');
                $fields['post_date_gmt'] = $post->post_status === 'publish' ? $post->post_date_gmt : current_time('mysql', true);
                $fields['edit_date'] = true;
            }
        }
        if (array_key_exists('routing_meta_json', $data)) {
            $fields += Templates::postFields($data['routing_meta_json'], $post);
        }
        if ($fields !== []) {
            $this->write(static fn (): int|\WP_Error => wp_update_post(wp_slash(['ID' => $postId] + $fields), true));
        }
        $this->rows->update($id, $data);

        return $this->mirror($id);
    }

    public function delete(string $id): void
    {
        $postId = self::postId($id);
        $this->rows->delete($id);
        if ($postId !== null) {
            $this->write(static fn (): int => wp_trash_post($postId) ? $postId : 0);
        }
        self::map(true);
    }

    /** Copy what WordPress owns into the row. A post nobody published in the builder yet stays a draft here. */
    public function mirror(string $id): WebPage
    {
        $post = get_post((int) self::postId($id));
        $row = $this->rows->findById($id);
        if ($post === null || $row === null) {
            return $row ?? throw new \RuntimeException("WebPage [{$id}] not found.");
        }
        $path = Templates::isTemplate($post) ? '/{slug}' : self::path($post);
        $row = $this->rows->update($id, [
            'title' => $post->post_title,
            'slug' => $post->post_name !== '' ? $post->post_name : sanitize_title($post->post_title, (string) $post->ID),
            'path' => $path,
            'parent_id' => $post->post_parent > 0 ? self::pageId($post->post_parent) : null,
            'position' => $post->menu_order,
            'description' => $post->post_excerpt,
        ]);

        return $row;
    }

    /** @param \Closure(): (int|\WP_Error) $write */
    private function write(\Closure $write): int
    {
        $outer = self::$writing;
        self::$writing = true;
        try {
            $result = $write();
        } finally {
            self::$writing = $outer;
        }
        if ($result instanceof \WP_Error) {
            throw new \RuntimeException($result->get_error_message());
        }

        return $result;
    }

    // ── Reading ─────────────────────────────────────────────────

    public function findById(string $id): ?WebPage
    {
        return $this->rows->findById($id);
    }

    public function findByWebsite(string $websiteId): array
    {
        return $this->rows->findByWebsite($websiteId);
    }

    public function searchByWorkspace(string $workspaceId, string $pattern, int $limit = 10): array
    {
        return $this->rows->searchByWorkspace($workspaceId, $pattern, $limit);
    }

    public function findByParent(string $parentId): array
    {
        return $this->rows->findByParent($parentId);
    }

    public function findRootPages(string $websiteId): array
    {
        return $this->rows->findRootPages($websiteId);
    }

    public function findBySlug(string $websiteId, string $slug): ?WebPage
    {
        return $this->rows->findBySlug($websiteId, $slug);
    }

    public function countByWebsite(string $websiteId): int
    {
        return $this->rows->countByWebsite($websiteId);
    }

    public function maxPosition(string $websiteId, ?string $parentId): int
    {
        return $this->rows->maxPosition($websiteId, $parentId);
    }
}
