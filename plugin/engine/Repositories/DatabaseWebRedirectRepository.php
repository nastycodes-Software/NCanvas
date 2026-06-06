<?php

declare(strict_types=1);

// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Messages are sent as JSON and escaped where they are shown.

namespace NCanvas\Engine\Repositories;

use NCanvas\Engine\Domain\WebRedirect;
use NCanvas\Framework\Core\Database\Connection;

final class DatabaseWebRedirectRepository implements WebRedirectRepositoryContract
{
    use NormalizesRepositoryTimestamps;

    public function __construct(private readonly Connection $pdo)
    {
    }

    public function create(WebRedirect $redirect): WebRedirect
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO web_redirects
                (id, website_id, workspace_id, source_path, target_path, status_code, is_active, hit_count, last_hit_at, metadata_json, created_at, updated_at, deleted_at)
             VALUES
                (:id, :website_id, :workspace_id, :source_path, :target_path, :status_code, :is_active, :hit_count, :last_hit_at, :metadata_json, :created_at, :updated_at, :deleted_at)'
        );
        $stmt->execute($this->normalizeTimestamps($this->params($redirect)));

        return $this->requireRedirect($redirect->id);
    }

    public function update(string $id, array $data): WebRedirect
    {
        $allowed = ['source_path', 'target_path', 'status_code', 'is_active', 'metadata_json'];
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
            $stmt = $this->pdo->prepare('UPDATE web_redirects SET ' . implode(', ', $updates) . ' WHERE id = :id AND deleted_at IS NULL');
            $stmt->execute($params);
        }

        return $this->requireRedirect($id);
    }

    public function delete(string $id): void
    {
        $stmt = $this->pdo->prepare('UPDATE web_redirects SET deleted_at = CURRENT_TIMESTAMP, updated_at = CURRENT_TIMESTAMP WHERE id = :id AND deleted_at IS NULL');
        $stmt->execute(['id' => $id]);
    }

    public function findById(string $id): ?WebRedirect
    {
        $stmt = $this->pdo->prepare('SELECT * FROM web_redirects WHERE id = :id AND deleted_at IS NULL');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch(Connection::FETCH_ASSOC);

        return is_array($row) ? WebRedirect::fromArray($row) : null;
    }

    public function findByWebsite(string $websiteId): array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM web_redirects WHERE website_id = :website_id AND deleted_at IS NULL ORDER BY source_path ASC');
        $stmt->execute(['website_id' => $websiteId]);

        return array_map(static fn(array $row): WebRedirect => WebRedirect::fromArray($row), $stmt->fetchAll(Connection::FETCH_ASSOC) ?: []);
    }

    public function findBySourcePath(string $websiteId, string $path): ?WebRedirect
    {
        $stmt = $this->pdo->prepare('SELECT * FROM web_redirects WHERE website_id = :website_id AND source_path = :source_path AND is_active = 1 AND deleted_at IS NULL');
        $stmt->execute(['website_id' => $websiteId, 'source_path' => $path]);
        $row = $stmt->fetch(Connection::FETCH_ASSOC);

        return is_array($row) ? WebRedirect::fromArray($row) : null;
    }

    public function incrementHitCount(string $id): void
    {
        $stmt = $this->pdo->prepare('UPDATE web_redirects SET hit_count = hit_count + 1, last_hit_at = CURRENT_TIMESTAMP WHERE id = :id AND deleted_at IS NULL');
        $stmt->execute(['id' => $id]);
    }

    private function requireRedirect(string $id): WebRedirect
    {
        $redirect = $this->findById($id);
        if ($redirect === null) {
            throw new \RuntimeException("WebRedirect [{$id}] not found.");
        }

        return $redirect;
    }

    /**
     * @return array<string, mixed>
     */
    private function params(WebRedirect $redirect): array
    {
        return [
            'id' => $redirect->id,
            'website_id' => $redirect->websiteId,
            'workspace_id' => $redirect->workspaceId,
            'source_path' => $redirect->sourcePath,
            'target_path' => $redirect->targetPath,
            'status_code' => $redirect->statusCode,
            'is_active' => $redirect->isActive ? 1 : 0,
            'hit_count' => $redirect->hitCount,
            'last_hit_at' => $redirect->lastHitAt,
            'metadata_json' => json_encode($redirect->metadata, JSON_UNESCAPED_SLASHES) ?: '{}',
            'created_at' => $redirect->createdAt,
            'updated_at' => $redirect->updatedAt,
            'deleted_at' => $redirect->deletedAt,
        ];
    }

    private function normalizeValue(string $field, mixed $value): mixed
    {
        return match ($field) {
            'metadata_json' => is_array($value) ? (json_encode($value, JSON_UNESCAPED_SLASHES) ?: '{}') : (string) $value,
            'is_active' => (int) (bool) $value,
            default => $value,
        };
    }
}
