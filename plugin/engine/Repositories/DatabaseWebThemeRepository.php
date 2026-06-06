<?php

declare(strict_types=1);

// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Messages are sent as JSON and escaped where they are shown.

namespace NCanvas\Engine\Repositories;

use NCanvas\Engine\Domain\WebTheme;
use NCanvas\Framework\Core\Database\Connection;

final class DatabaseWebThemeRepository implements WebThemeRepositoryContract
{
    use NormalizesRepositoryTimestamps;

    public function __construct(private readonly Connection $pdo)
    {
    }

    public function create(WebTheme $theme): WebTheme
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO web_themes
                (id, workspace_id, name, identifier, description, thumbnail_url, version, definition_json, is_default, enabled, metadata_json, created_at, updated_at, deleted_at)
             VALUES
                (:id, :workspace_id, :name, :identifier, :description, :thumbnail_url, :version, :definition_json, :is_default, :enabled, :metadata_json, :created_at, :updated_at, :deleted_at)'
        );
        $stmt->execute($this->normalizeTimestamps($this->params($theme)));

        return $this->requireTheme($theme->id);
    }

    public function update(string $id, array $data): WebTheme
    {
        $allowed = ['name', 'identifier', 'description', 'thumbnail_url', 'version', 'definition_json', 'is_default', 'enabled', 'metadata_json'];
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
            $stmt = $this->pdo->prepare('UPDATE web_themes SET ' . implode(', ', $updates) . ' WHERE id = :id AND deleted_at IS NULL');
            $stmt->execute($params);
        }

        return $this->requireTheme($id);
    }

    public function delete(string $id): void
    {
        $stmt = $this->pdo->prepare('UPDATE web_themes SET deleted_at = CURRENT_TIMESTAMP, updated_at = CURRENT_TIMESTAMP WHERE id = :id AND deleted_at IS NULL');
        $stmt->execute(['id' => $id]);
    }

    public function findById(string $id): ?WebTheme
    {
        $stmt = $this->pdo->prepare('SELECT * FROM web_themes WHERE id = :id AND deleted_at IS NULL');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch(Connection::FETCH_ASSOC);

        return is_array($row) ? WebTheme::fromArray($row) : null;
    }

    public function findByWorkspace(string $workspaceId): array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM web_themes WHERE workspace_id = :workspace_id AND deleted_at IS NULL ORDER BY name ASC');
        $stmt->execute(['workspace_id' => $workspaceId]);

        return array_map(static fn(array $row): WebTheme => WebTheme::fromArray($row), $stmt->fetchAll(Connection::FETCH_ASSOC) ?: []);
    }

    public function findByIdentifier(string $workspaceId, string $identifier): ?WebTheme
    {
        $stmt = $this->pdo->prepare('SELECT * FROM web_themes WHERE workspace_id = :workspace_id AND identifier = :identifier AND deleted_at IS NULL');
        $stmt->execute(['workspace_id' => $workspaceId, 'identifier' => $identifier]);
        $row = $stmt->fetch(Connection::FETCH_ASSOC);

        return is_array($row) ? WebTheme::fromArray($row) : null;
    }

    public function findDefaults(string $workspaceId): array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM web_themes WHERE workspace_id = :workspace_id AND is_default = 1 AND deleted_at IS NULL ORDER BY name ASC');
        $stmt->execute(['workspace_id' => $workspaceId]);

        return array_map(static fn(array $row): WebTheme => WebTheme::fromArray($row), $stmt->fetchAll(Connection::FETCH_ASSOC) ?: []);
    }

    public function setDefault(string $id): void
    {
        $theme = $this->requireTheme($id);

        $this->pdo->prepare('UPDATE web_themes SET is_default = 0, updated_at = CURRENT_TIMESTAMP WHERE workspace_id = :workspace_id AND deleted_at IS NULL')
            ->execute(['workspace_id' => $theme->workspaceId]);

        $this->pdo->prepare('UPDATE web_themes SET is_default = 1, updated_at = CURRENT_TIMESTAMP WHERE id = :id AND deleted_at IS NULL')
            ->execute(['id' => $id]);
    }

    public function findEnabled(string $workspaceId): array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM web_themes WHERE workspace_id = :workspace_id AND enabled = 1 AND deleted_at IS NULL ORDER BY name ASC');
        $stmt->execute(['workspace_id' => $workspaceId]);

        return array_map(static fn(array $row): WebTheme => WebTheme::fromArray($row), $stmt->fetchAll(Connection::FETCH_ASSOC) ?: []);
    }

    public function countByTheme(string $themeId): int
    {
        $stmt = $this->pdo->prepare(
            // A deleted website uses nothing any more.
            'SELECT (SELECT COUNT(*) FROM web_website_themes t JOIN web_websites w ON w.id = t.website_id AND w.deleted_at IS NULL WHERE t.theme_id = :website_theme_id)'
            . ' + (SELECT COUNT(*) FROM web_pages p JOIN web_websites w ON w.id = p.website_id AND w.deleted_at IS NULL WHERE p.theme_id = :page_theme_id AND p.deleted_at IS NULL)'
            . ' + (SELECT COUNT(*) FROM web_templates WHERE theme_id = :template_theme_id AND deleted_at IS NULL)'
        );
        $stmt->execute(['website_theme_id' => $themeId, 'page_theme_id' => $themeId, 'template_theme_id' => $themeId]);

        return (int) $stmt->fetchColumn();
    }

    private function requireTheme(string $id): WebTheme
    {
        $theme = $this->findById($id);
        if ($theme === null) {
            throw new \RuntimeException("WebTheme [{$id}] not found.");
        }

        return $theme;
    }

    /**
     * @return array<string, mixed>
     */
    private function params(WebTheme $theme): array
    {
        return [
            'id' => $theme->id,
            'workspace_id' => $theme->workspaceId,
            'name' => $theme->name,
            'identifier' => $theme->identifier,
            'description' => $theme->description,
            'thumbnail_url' => $theme->thumbnailUrl,
            'version' => $theme->version,
            'definition_json' => json_encode($theme->definition->toArray(), JSON_UNESCAPED_SLASHES) ?: '{}',
            'is_default' => $theme->isDefault ? 1 : 0,
            'enabled' => $theme->enabled ? 1 : 0,
            'metadata_json' => json_encode($theme->metadata, JSON_UNESCAPED_SLASHES) ?: '{}',
            'created_at' => $theme->createdAt,
            'updated_at' => $theme->updatedAt,
            'deleted_at' => $theme->deletedAt,
        ];
    }

    private function normalizeValue(string $field, mixed $value): mixed
    {
        return match ($field) {
            'definition_json', 'metadata_json' => is_array($value) ? (json_encode($value, JSON_UNESCAPED_SLASHES) ?: '{}') : (string) $value,
            'is_default', 'enabled' => (int) (bool) $value,
            default => $value,
        };
    }
}
