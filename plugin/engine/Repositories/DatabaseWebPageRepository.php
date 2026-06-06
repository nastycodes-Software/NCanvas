<?php

declare(strict_types=1);

// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Messages are sent as JSON and escaped where they are shown.

namespace NCanvas\Engine\Repositories;

use NCanvas\Engine\Domain\WebPage;
use NCanvas\Framework\Core\Database\Connection;

final class DatabaseWebPageRepository implements WebPageRepositoryContract
{
    use NormalizesRepositoryTimestamps;

    public function __construct(private readonly Connection $pdo)
    {
    }

    public function create(WebPage $page): WebPage
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO web_pages
                (id, website_id, workspace_id, parent_id, title, slug, path, description, template_id, theme_id, status, position, seo_title, seo_description, seo_meta_json, routing_meta_json, published_at, metadata_json, created_at, updated_at, deleted_at)
             VALUES
                (:id, :website_id, :workspace_id, :parent_id, :title, :slug, :path, :description, :template_id, :theme_id, :status, :position, :seo_title, :seo_description, :seo_meta_json, :routing_meta_json, :published_at, :metadata_json, :created_at, :updated_at, :deleted_at)'
        );
        $stmt->execute($this->normalizeTimestamps($this->params($page)));

        return $this->requirePage($page->id);
    }

    public function update(string $id, array $data): WebPage
    {
        $allowed = ['parent_id', 'title', 'slug', 'path', 'description', 'template_id', 'theme_id', 'status', 'position', 'seo_title', 'seo_description', 'seo_meta_json', 'routing_meta_json', 'published_at', 'metadata_json'];
        $updates = [];
        $params = ['id' => $id];

        foreach ($allowed as $field) {
            if (!array_key_exists($field, $data)) {
                continue;
            }
            $updates[] = "{$field} = :{$field}";
            $params[$field] = $this->normalizeValue($field, $data[$field]);
        }

        if ($updates !== []) {
            $updates[] = 'updated_at = CURRENT_TIMESTAMP';
            $stmt = $this->pdo->prepare('UPDATE web_pages SET ' . implode(', ', $updates) . ' WHERE id = :id AND deleted_at IS NULL');
            $stmt->execute($params);
        }

        return $this->requirePage($id);
    }

    public function delete(string $id): void
    {
        $stmt = $this->pdo->prepare('UPDATE web_pages SET deleted_at = CURRENT_TIMESTAMP, updated_at = CURRENT_TIMESTAMP WHERE id = :id AND deleted_at IS NULL');
        $stmt->execute(['id' => $id]);
    }

    public function findById(string $id): ?WebPage
    {
        $stmt = $this->pdo->prepare('SELECT * FROM web_pages WHERE id = :id AND deleted_at IS NULL');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch(Connection::FETCH_ASSOC);

        return is_array($row) ? WebPage::fromArray($row) : null;
    }

    public function findByWebsite(string $websiteId): array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM web_pages WHERE website_id = :website_id AND deleted_at IS NULL ORDER BY position ASC, title ASC');
        $stmt->execute(['website_id' => $websiteId]);

        return array_map(static fn(array $row): WebPage => WebPage::fromArray($row), $stmt->fetchAll(Connection::FETCH_ASSOC) ?: []);
    }

    public function searchByWorkspace(string $workspaceId, string $pattern, int $limit = 10): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT * FROM web_pages
             WHERE workspace_id = :workspace_id AND deleted_at IS NULL
               AND (title LIKE :q1 OR slug LIKE :q2 OR path LIKE :q3)
             ORDER BY updated_at DESC, title ASC
             LIMIT :limit"
        );
        $stmt->bindValue(':workspace_id', $workspaceId, Connection::PARAM_STR);
        $stmt->bindValue(':q1', $pattern, Connection::PARAM_STR);
        $stmt->bindValue(':q2', $pattern, Connection::PARAM_STR);
        $stmt->bindValue(':q3', $pattern, Connection::PARAM_STR);
        $stmt->bindValue(':limit', $limit, Connection::PARAM_INT);
        $stmt->execute();

        return array_map(static fn(array $row): WebPage => WebPage::fromArray($row), $stmt->fetchAll(Connection::FETCH_ASSOC) ?: []);
    }

    public function findByParent(string $parentId): array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM web_pages WHERE parent_id = :parent_id AND deleted_at IS NULL ORDER BY position ASC, title ASC');
        $stmt->execute(['parent_id' => $parentId]);

        return array_map(static fn(array $row): WebPage => WebPage::fromArray($row), $stmt->fetchAll(Connection::FETCH_ASSOC) ?: []);
    }

    public function findRootPages(string $websiteId): array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM web_pages WHERE website_id = :website_id AND parent_id IS NULL AND deleted_at IS NULL ORDER BY position ASC, title ASC');
        $stmt->execute(['website_id' => $websiteId]);

        return array_map(static fn(array $row): WebPage => WebPage::fromArray($row), $stmt->fetchAll(Connection::FETCH_ASSOC) ?: []);
    }

    public function findBySlug(string $websiteId, string $slug): ?WebPage
    {
        $stmt = $this->pdo->prepare('SELECT * FROM web_pages WHERE website_id = :website_id AND slug = :slug AND deleted_at IS NULL');
        $stmt->execute(['website_id' => $websiteId, 'slug' => $slug]);
        $row = $stmt->fetch(Connection::FETCH_ASSOC);

        return is_array($row) ? WebPage::fromArray($row) : null;
    }

    public function countByWebsite(string $websiteId): int
    {
        $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM web_pages WHERE website_id = :website_id AND deleted_at IS NULL');
        $stmt->execute(['website_id' => $websiteId]);

        return (int) $stmt->fetchColumn();
    }

    public function maxPosition(string $websiteId, ?string $parentId): int
    {
        if ($parentId !== null) {
            $stmt = $this->pdo->prepare('SELECT COALESCE(MAX(position), 0) FROM web_pages WHERE website_id = :website_id AND parent_id = :parent_id AND deleted_at IS NULL');
            $stmt->execute(['website_id' => $websiteId, 'parent_id' => $parentId]);
        } else {
            $stmt = $this->pdo->prepare('SELECT COALESCE(MAX(position), 0) FROM web_pages WHERE website_id = :website_id AND parent_id IS NULL AND deleted_at IS NULL');
            $stmt->execute(['website_id' => $websiteId]);
        }

        return (int) $stmt->fetchColumn();
    }

    private function requirePage(string $id): WebPage
    {
        $page = $this->findById($id);
        if ($page === null) {
            throw new \RuntimeException("WebPage [{$id}] not found.");
        }

        return $page;
    }

    /**
     * @return array<string, mixed>
     */
    private function params(WebPage $page): array
    {
        return [
            'id' => $page->id,
            'website_id' => $page->websiteId,
            'workspace_id' => $page->workspaceId,
            'parent_id' => $page->parentId,
            'title' => $page->title,
            'slug' => $page->slug,
            'path' => $page->path,
            'description' => $page->description,
            'template_id' => $page->templateId,
            'theme_id' => $page->themeId,
            'status' => $page->status,
            'position' => $page->position,
            'seo_title' => $page->seoTitle,
            'seo_description' => $page->seoDescription,
            'seo_meta_json' => json_encode($page->seoMeta, JSON_UNESCAPED_SLASHES) ?: '{}',
            'routing_meta_json' => json_encode($page->routingMeta, JSON_UNESCAPED_SLASHES) ?: '{}',
            'published_at' => $page->publishedAt,
            'metadata_json' => json_encode($page->metadata, JSON_UNESCAPED_SLASHES) ?: '{}',
            'created_at' => $page->createdAt,
            'updated_at' => $page->updatedAt,
            'deleted_at' => $page->deletedAt,
        ];
    }

    private function normalizeValue(string $field, mixed $value): mixed
    {
        return match ($field) {
            'seo_meta_json', 'routing_meta_json', 'metadata_json' => is_array($value) ? (json_encode($value, JSON_UNESCAPED_SLASHES) ?: '{}') : (string) $value,
            default => $value,
        };
    }
}
