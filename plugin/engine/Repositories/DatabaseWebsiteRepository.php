<?php

declare(strict_types=1);

// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Messages are sent as JSON and escaped where they are shown.

namespace NCanvas\Engine\Repositories;

use NCanvas\Engine\Domain\Website;
use NCanvas\Framework\Core\Database\Connection;

final class DatabaseWebsiteRepository implements WebsiteRepositoryContract
{
    use NormalizesRepositoryTimestamps;

    public function __construct(private readonly Connection $pdo)
    {
    }

    public function create(Website $website): Website
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO web_websites
                (id, workspace_id, owner_id, name, slug, description, logo_url, favicon_url, status, primary_domain, default_language, supported_languages_json, seo_title, seo_description, seo_meta_json, seo_indexing, template_id, current_version, deployment_status, last_deployed_at, build_config_json, metadata_json, created_at, updated_at, deleted_at, runtime_key)
             VALUES
                (:id, :workspace_id, :owner_id, :name, :slug, :description, :logo_url, :favicon_url, :status, :primary_domain, :default_language, :supported_languages_json, :seo_title, :seo_description, :seo_meta_json, :seo_indexing, :template_id, :current_version, :deployment_status, :last_deployed_at, :build_config_json, :metadata_json, :created_at, :updated_at, :deleted_at, :runtime_key)'
        );
        $stmt->execute($this->normalizeTimestamps($this->params($website)));

        return $this->requireWebsite($website->id);
    }

    public function update(string $id, array $data): Website
    {
        $allowed = ['name', 'slug', 'description', 'logo_url', 'favicon_url', 'status', 'primary_domain', 'default_language', 'supported_languages_json', 'seo_title', 'seo_description', 'seo_meta_json', 'seo_indexing', 'template_id', 'current_version', 'deployment_status', 'last_deployed_at', 'build_config_json', 'metadata_json', 'runtime_key'];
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
            $stmt = $this->pdo->prepare('UPDATE web_websites SET ' . implode(', ', $updates) . ' WHERE id = :id AND deleted_at IS NULL');
            $stmt->execute($params);
        }

        return $this->requireWebsite($id);
    }

    public function delete(string $id): void
    {
        $stmt = $this->pdo->prepare('UPDATE web_websites SET deleted_at = CURRENT_TIMESTAMP, updated_at = CURRENT_TIMESTAMP WHERE id = :id AND deleted_at IS NULL');
        $stmt->execute(['id' => $id]);
    }

    public function findById(string $id): ?Website
    {
        $stmt = $this->pdo->prepare('SELECT * FROM web_websites WHERE id = :id AND deleted_at IS NULL');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch(Connection::FETCH_ASSOC);

        return is_array($row) ? Website::fromArray($row) : null;
    }

    public function findByWorkspace(string $workspaceId): array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM web_websites WHERE workspace_id = :workspace_id AND deleted_at IS NULL ORDER BY name ASC');
        $stmt->execute(['workspace_id' => $workspaceId]);

        return array_map(static fn(array $row): Website => Website::fromArray($row), $stmt->fetchAll(Connection::FETCH_ASSOC) ?: []);
    }

    public function search(string $workspaceId, string $query, int $limit = 25): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM web_websites
             WHERE workspace_id = :workspace_id AND deleted_at IS NULL
               AND (name LIKE :query OR slug LIKE :query2 OR description LIKE :query3)
             ORDER BY name ASC
             LIMIT :limit'
        );
        $like = '%' . $query . '%';
        $stmt->bindValue(':workspace_id', $workspaceId, Connection::PARAM_STR);
        $stmt->bindValue(':query', $like, Connection::PARAM_STR);
        $stmt->bindValue(':query2', $like, Connection::PARAM_STR);
        $stmt->bindValue(':query3', $like, Connection::PARAM_STR);
        $stmt->bindValue(':limit', $limit, Connection::PARAM_INT);
        $stmt->execute();

        return array_map(static fn(array $row): Website => Website::fromArray($row), $stmt->fetchAll(Connection::FETCH_ASSOC) ?: []);
    }

    public function recentlyEdited(string $workspaceId, int $limit): array
    {
        // Rows carry both `2026-01-02T10:00:00+00:00` (written by PHP) and
        // `2026-01-02 10:00:00` (CURRENT_TIMESTAMP); only alike they compare.
        $at = static fn (string $column): string => "MAX(REPLACE(SUBSTR(CAST({$column} AS CHAR(32)), 1, 19), 'T', ' '))";
        $stmt = $this->pdo->prepare(
            'SELECT w.id, w.name, ' . $at('COALESCE(w.updated_at, w.created_at)') . ' AS website_at, '
                . $at('p.updated_at') . ' AS page_at, ' . $at('d.updated_at') . " AS document_at
             FROM web_websites w
             LEFT JOIN web_pages p ON p.website_id = w.id
             LEFT JOIN web_page_documents d ON d.page_id = p.id
             WHERE w.workspace_id = :workspace_id AND w.deleted_at IS NULL AND w.status <> 'archived'
             GROUP BY w.id, w.name"
        );
        $stmt->execute(['workspace_id' => $workspaceId]);
        $rows = $stmt->fetchAll(Connection::FETCH_ASSOC) ?: [];

        $editedAt = static fn (array $row): string => max((string) $row['website_at'], (string) $row['page_at'], (string) $row['document_at']);
        usort($rows, static fn (array $a, array $b): int => strcmp($editedAt($b), $editedAt($a)) ?: strcmp((string) $a['name'], (string) $b['name']));

        return array_map(
            static fn (array $row): array => ['id' => (string) $row['id'], 'name' => (string) $row['name']],
            array_slice($rows, 0, $limit),
        );
    }

    public function countByWorkspace(string $workspaceId): int
    {
        $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM web_websites WHERE workspace_id = :workspace_id AND deleted_at IS NULL');
        $stmt->execute(['workspace_id' => $workspaceId]);

        return (int) $stmt->fetchColumn();
    }

    public function findBySlug(string $workspaceId, string $slug): ?Website
    {
        $stmt = $this->pdo->prepare('SELECT * FROM web_websites WHERE workspace_id = :workspace_id AND slug = :slug AND deleted_at IS NULL');
        $stmt->execute(['workspace_id' => $workspaceId, 'slug' => $slug]);
        $row = $stmt->fetch(Connection::FETCH_ASSOC);

        return is_array($row) ? Website::fromArray($row) : null;
    }

    public function findByRuntimeKey(string $runtimeKey): ?Website
    {
        $stmt = $this->pdo->prepare('SELECT * FROM web_websites WHERE runtime_key = :key AND deleted_at IS NULL LIMIT 1');
        $stmt->execute(['key' => $runtimeKey]);
        $row = $stmt->fetch(Connection::FETCH_ASSOC);

        return is_array($row) ? Website::fromArray($row) : null;
    }

    public function findByDomain(string $domain): ?Website
    {
        $stmt = $this->pdo->prepare('SELECT w.* FROM web_websites w INNER JOIN web_domains d ON d.website_id = w.id WHERE d.domain = :domain AND w.deleted_at IS NULL AND d.deleted_at IS NULL');
        $stmt->execute(['domain' => $domain]);
        $row = $stmt->fetch(Connection::FETCH_ASSOC);

        return is_array($row) ? Website::fromArray($row) : null;
    }

    private function requireWebsite(string $id): Website
    {
        $website = $this->findById($id);
        if ($website === null) {
            throw new \RuntimeException("Website [{$id}] not found.");
        }

        return $website;
    }

    /**
     * @return array<string, mixed>
     */
    private function params(Website $website): array
    {
        return [
            'id' => $website->id,
            'workspace_id' => $website->workspaceId,
            'owner_id' => $website->ownerId,
            'name' => $website->name,
            'slug' => $website->slug,
            'description' => $website->description,
            'logo_url' => $website->logoUrl,
            'favicon_url' => $website->faviconUrl,
            'status' => $website->status,
            'primary_domain' => $website->primaryDomain,
            'default_language' => $website->defaultLanguage,
            'supported_languages_json' => json_encode($website->supportedLanguages, JSON_UNESCAPED_SLASHES) ?: '["en"]',
            'seo_title' => $website->seoTitle,
            'seo_description' => $website->seoDescription,
            'seo_meta_json' => json_encode($website->seoMeta, JSON_UNESCAPED_SLASHES) ?: '{}',
            'seo_indexing' => $website->seoIndexing,
            'template_id' => $website->templateId,
            'current_version' => $website->currentVersion,
            'deployment_status' => $website->deploymentStatus,
            'last_deployed_at' => $website->lastDeployedAt,
            'build_config_json' => json_encode($website->buildConfig, JSON_UNESCAPED_SLASHES) ?: '{}',
            'metadata_json' => json_encode($website->metadata, JSON_UNESCAPED_SLASHES) ?: '{}',
            'created_at' => $website->createdAt,
            'updated_at' => $website->updatedAt,
            'deleted_at' => $website->deletedAt,
            // Every website carries a public runtime key from its first day.
            'runtime_key' => $website->runtimeKey ?? ('site_' . bin2hex(random_bytes(12))),
        ];
    }

    private function normalizeValue(string $field, mixed $value): mixed
    {
        return match ($field) {
            'seo_meta_json', 'build_config_json', 'metadata_json' => is_array($value) ? (json_encode($value, JSON_UNESCAPED_SLASHES) ?: '{}') : (string) $value,
            'supported_languages_json' => is_array($value) ? (json_encode($value, JSON_UNESCAPED_SLASHES) ?: '["en"]') : (string) $value,
            default => $value,
        };
    }
}
