<?php

declare(strict_types=1);

// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Messages are sent as JSON and escaped where they are shown.

namespace NCanvas\Engine\Repositories;

use NCanvas\Engine\Domain\WebTemplate;
use NCanvas\Framework\Core\Database\Connection;

final class DatabaseWebTemplateRepository implements WebTemplateRepositoryContract
{
    use NormalizesRepositoryTimestamps;

    public function __construct(private readonly Connection $pdo)
    {
    }

    public function create(WebTemplate $template): WebTemplate
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO web_templates
                (id, workspace_id, name, identifier, description, thumbnail_url, theme_id, configuration_json, metadata_json, revision, is_default, created_at, updated_at, deleted_at)
             VALUES
                (:id, :workspace_id, :name, :identifier, :description, :thumbnail_url, :theme_id, :configuration_json, :metadata_json, :revision, :is_default, :created_at, :updated_at, :deleted_at)'
        );
        $stmt->execute($this->normalizeTimestamps($this->params($template)));

        return $this->requireTemplate($template->id);
    }

    public function update(string $id, array $data): WebTemplate
    {
        $allowed = ['name', 'identifier', 'description', 'thumbnail_url', 'theme_id', 'configuration_json', 'metadata_json', 'is_default'];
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
            $stmt = $this->pdo->prepare('UPDATE web_templates SET ' . implode(', ', $updates) . ' WHERE id = :id AND deleted_at IS NULL');
            $stmt->execute($params);
        }

        return $this->requireTemplate($id);
    }

    public function saveConfiguration(string $workspaceId, string $id, array $configuration, int $expectedRevision): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE web_templates
             SET configuration_json = :configuration_json, revision = revision + 1, updated_at = CURRENT_TIMESTAMP
             WHERE id = :id AND workspace_id = :workspace_id AND revision = :expected_revision AND deleted_at IS NULL'
        );
        $stmt->execute([
            'configuration_json' => json_encode($configuration, JSON_UNESCAPED_SLASHES) ?: '{}',
            'id' => $id,
            'workspace_id' => $workspaceId,
            'expected_revision' => $expectedRevision,
        ]);

        return $stmt->rowCount() === 1;
    }

    public function delete(string $id): void
    {
        $stmt = $this->pdo->prepare('UPDATE web_templates SET deleted_at = CURRENT_TIMESTAMP, updated_at = CURRENT_TIMESTAMP WHERE id = :id AND deleted_at IS NULL');
        $stmt->execute(['id' => $id]);
    }

    public function findById(string $id): ?WebTemplate
    {
        $stmt = $this->pdo->prepare('SELECT * FROM web_templates WHERE id = :id AND deleted_at IS NULL');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch(Connection::FETCH_ASSOC);

        return is_array($row) ? WebTemplate::fromArray($row) : null;
    }

    public function findByWorkspace(string $workspaceId): array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM web_templates WHERE workspace_id = :workspace_id AND deleted_at IS NULL ORDER BY name ASC');
        $stmt->execute(['workspace_id' => $workspaceId]);

        return array_map(static fn(array $row): WebTemplate => WebTemplate::fromArray($row), $stmt->fetchAll(Connection::FETCH_ASSOC) ?: []);
    }

    public function search(string $workspaceId, string $pattern, int $limit = 10): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT * FROM web_templates
             WHERE workspace_id = :workspace_id AND deleted_at IS NULL
               AND (name LIKE :q1 OR identifier LIKE :q2 OR description LIKE :q3)
             ORDER BY name ASC
             LIMIT :limit"
        );
        $stmt->bindValue(':workspace_id', $workspaceId, Connection::PARAM_STR);
        $stmt->bindValue(':q1', $pattern, Connection::PARAM_STR);
        $stmt->bindValue(':q2', $pattern, Connection::PARAM_STR);
        $stmt->bindValue(':q3', $pattern, Connection::PARAM_STR);
        $stmt->bindValue(':limit', $limit, Connection::PARAM_INT);
        $stmt->execute();

        return array_map(static fn(array $row): WebTemplate => WebTemplate::fromArray($row), $stmt->fetchAll(Connection::FETCH_ASSOC) ?: []);
    }

    public function findByIdentifier(string $workspaceId, string $identifier): ?WebTemplate
    {
        $stmt = $this->pdo->prepare('SELECT * FROM web_templates WHERE workspace_id = :workspace_id AND identifier = :identifier AND deleted_at IS NULL');
        $stmt->execute(['workspace_id' => $workspaceId, 'identifier' => $identifier]);
        $row = $stmt->fetch(Connection::FETCH_ASSOC);

        return is_array($row) ? WebTemplate::fromArray($row) : null;
    }

    public function findDefaults(string $workspaceId): array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM web_templates WHERE workspace_id = :workspace_id AND is_default = 1 AND deleted_at IS NULL ORDER BY name ASC');
        $stmt->execute(['workspace_id' => $workspaceId]);

        return array_map(static fn(array $row): WebTemplate => WebTemplate::fromArray($row), $stmt->fetchAll(Connection::FETCH_ASSOC) ?: []);
    }

    public function countByWorkspace(string $workspaceId): int
    {
        $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM web_templates WHERE workspace_id = :workspace_id AND deleted_at IS NULL');
        $stmt->execute(['workspace_id' => $workspaceId]);

        return (int) $stmt->fetchColumn();
    }

    private function requireTemplate(string $id): WebTemplate
    {
        $template = $this->findById($id);
        if ($template === null) {
            throw new \RuntimeException("WebTemplate [{$id}] not found.");
        }

        return $template;
    }

    /**
     * @return array<string, mixed>
     */
    private function params(WebTemplate $template): array
    {
        return [
            'id' => $template->id,
            'workspace_id' => $template->workspaceId,
            'name' => $template->name,
            'identifier' => $template->identifier,
            'description' => $template->description,
            'thumbnail_url' => $template->thumbnailUrl,
            'theme_id' => $template->themeId,
            'configuration_json' => json_encode($template->configuration, JSON_UNESCAPED_SLASHES) ?: '{}',
            'metadata_json' => json_encode($template->metadata, JSON_UNESCAPED_SLASHES) ?: '{}',
            'revision' => $template->revision,
            'is_default' => $template->isDefault,
            'created_at' => $template->createdAt,
            'updated_at' => $template->updatedAt,
            'deleted_at' => $template->deletedAt,
        ];
    }

    private function normalizeValue(string $field, mixed $value): mixed
    {
        return match ($field) {
            'configuration_json', 'metadata_json' => is_array($value) ? (json_encode($value, JSON_UNESCAPED_SLASHES) ?: '{}') : (string) $value,
            default => $value,
        };
    }
}
