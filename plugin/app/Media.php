<?php

declare(strict_types=1);

// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Messages are sent as JSON and escaped where they are shown.

namespace NCanvas;

use NCanvas\Engine\Domain\WebAsset;
use NCanvas\Engine\Repositories\WebAssetRepositoryContract;

/** The media library as the engine's asset library: every attachment is an asset, every upload an attachment. */
final class Media implements WebAssetRepositoryContract
{
    private const ID_META = '_ncanvas_asset_id';
    private const LIBRARY_META = '_ncanvas_library';

    public function create(WebAsset $asset): WebAsset
    {
        $file = upload_file($asset->path);
        if ($file === null || !is_file($file)) {
            throw new \RuntimeException('The file of the asset is missing.');
        }
        require_once ABSPATH . 'wp-admin/includes/image.php';
        require_once ABSPATH . 'wp-admin/includes/media.php';
        $id = wp_insert_attachment(wp_slash([
            'post_title' => $asset->title ?? pathinfo($asset->originalFilename, PATHINFO_FILENAME),
            'post_mime_type' => $asset->mimeType,
            'post_status' => 'inherit',
        ]), $file, 0, true);
        if (is_wp_error($id)) {
            throw new \RuntimeException($id->get_error_message());
        }
        update_post_meta($id, self::ID_META, $asset->id);
        if ($asset->alt !== null) {
            update_post_meta($id, '_wp_attachment_image_alt', wp_slash($asset->alt));
        }
        if (isset($asset->metadata['library'])) {
            update_post_meta($id, self::LIBRARY_META, (string) $asset->metadata['library']);
        }
        wp_update_attachment_metadata($id, wp_generate_attachment_metadata($id, $file));

        return $this->asset(get_post($id));
    }

    public function update(string $id, array $data): WebAsset
    {
        $post = $this->post($id) ?? throw new \RuntimeException("Asset [{$id}] not found.");
        if (!current_user_can('edit_post', $post->ID)) {
            throw new \NCanvas\Framework\Auth\AuthorizationException('Permission required: edit_post');
        }
        if (array_key_exists('alt', $data)) {
            update_post_meta($post->ID, '_wp_attachment_image_alt', wp_slash((string) $data['alt']));
        }
        $title = $data['title'] ?? $data['filename'] ?? null;
        if ($title !== null) {
            wp_update_post(wp_slash(['ID' => $post->ID, 'post_title' => (string) $title]));
        }

        return $this->asset(get_post($post->ID));
    }

    public function delete(string $id): void
    {
        $post = $this->post($id);
        if ($post === null) {
            return;
        }
        if (!current_user_can('delete_post', $post->ID)) {
            throw new \NCanvas\Framework\Auth\AuthorizationException('Permission required: delete_post');
        }
        wp_delete_attachment($post->ID);
    }

    public function findById(string $id): ?WebAsset
    {
        $post = $this->post($id);

        return $post !== null ? $this->asset($post) : null;
    }

    /** Attachments belong to the site as a whole; none is the property of the website record. */
    public function findByWebsite(string $websiteId): array
    {
        return [];
    }

    public function findShared(string $workspaceId): array
    {
        // shortcut: the newest 500 files, enough for the lists the builder shows; its pickers use WordPress's media window.
        return $this->query(['posts_per_page' => 500]);
    }

    public function findByFolder(string $folderId): array
    {
        return [];
    }

    public function search(string $websiteId, string $query, int $limit = 25): array
    {
        return $this->searchShared(WORKSPACE, $query, $limit);
    }

    public function searchShared(string $workspaceId, string $query, int $limit = 25): array
    {
        return $this->query(['posts_per_page' => $limit, 's' => $query]);
    }

    public function countByWebsite(string $websiteId): int
    {
        return 0;
    }

    public function totalSizeByWebsite(string $websiteId): int
    {
        return 0;
    }

    public function totalSizeByWorkspace(string $workspaceId): int
    {
        return 0;
    }

    /** A picture the studio brought along earlier. */
    public function findLibrary(string $key): ?WebAsset
    {
        return $this->query(['posts_per_page' => 1, 'meta_key' => self::LIBRARY_META, 'meta_value' => $key])[0] ?? null; // phpcs:ignore WordPress.DB.SlowDBQuery -- meta_key is indexed and one row is wanted.
    }

    /** @param array<string, mixed> $args @return list<WebAsset> */
    private function query(array $args): array
    {
        $posts = get_posts($args + ['post_type' => 'attachment', 'post_status' => 'inherit']);

        return array_map($this->asset(...), $posts);
    }

    private function post(string $id): ?\WP_Post
    {
        $post = preg_match('/^asset_wp(\d+)$/', $id, $m) === 1
            ? get_post((int) $m[1])
            : (get_posts(['post_type' => 'attachment', 'post_status' => 'inherit', 'posts_per_page' => 1, 'meta_key' => self::ID_META, 'meta_value' => $id])[0] ?? null); // phpcs:ignore WordPress.DB.SlowDBQuery -- meta_key is indexed and one row is wanted.

        return $post instanceof \WP_Post && $post->post_type === 'attachment' ? $post : null;
    }

    private function asset(\WP_Post $post): WebAsset
    {
        $meta = wp_get_attachment_metadata($post->ID) ?: [];
        $path = rawurldecode(site_path((string) wp_get_attachment_url($post->ID)));

        return WebAsset::fromArray([
            'id' => get_post_meta($post->ID, self::ID_META, true) ?: 'asset_wp' . $post->ID,
            'workspace_id' => WORKSPACE,
            'filename' => $post->post_title !== '' ? $post->post_title : basename($path),
            'original_filename' => basename($path),
            'mime_type' => $post->post_mime_type,
            'file_size' => $meta['filesize'] ?? 0,
            'path' => $path,
            'alt' => get_post_meta($post->ID, '_wp_attachment_image_alt', true),
            'title' => $post->post_title,
            'width' => $meta['width'] ?? 0,
            'height' => $meta['height'] ?? 0,
            'metadata_json' => array_filter(['library' => get_post_meta($post->ID, self::LIBRARY_META, true), 'attachment_id' => $post->ID]),
            'created_at' => get_post_time(DATE_ATOM, true, $post),
            'updated_at' => get_post_modified_time(DATE_ATOM, true, $post),
        ]);
    }
}
