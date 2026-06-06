<?php

declare(strict_types=1);

// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Messages are sent as JSON and escaped where they are shown.

namespace NCanvas\Engine\Repositories;

use NCanvas\Engine\Domain\WebComponent;
use NCanvas\Framework\Core\Database\Connection;

final class DatabaseWebComponentRepository implements WebComponentRepositoryContract
{
    use NormalizesRepositoryTimestamps;

    public function __construct(private readonly Connection $pdo)
    {
    }

    public function create(WebComponent $component): WebComponent
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO web_components
                (id, workspace_id, name, identifier, category, description, icon, document_json, public_props_json, slots_json, variants_json, revision, metadata_json, created_at, updated_at, deleted_at)
             VALUES
                (:id, :workspace_id, :name, :identifier, :category, :description, :icon, :document_json, :public_props_json, :slots_json, :variants_json, :revision, :metadata_json, :created_at, :updated_at, :deleted_at)'
        );
        $stmt->execute($this->normalizeTimestamps($this->params($component)));

        return $this->requireComponent($component->id);
    }

    public function update(string $id, array $data): WebComponent
    {
        $allowed = ['name', 'identifier', 'category', 'description', 'icon', 'metadata_json'];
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
            $stmt = $this->pdo->prepare('UPDATE web_components SET ' . implode(', ', $updates) . ' WHERE id = :id AND deleted_at IS NULL');
            $stmt->execute($params);
        }

        return $this->requireComponent($id);
    }

    public function saveDefinition(string $workspaceId, string $id, array $document, array $publicProps, array $slots, array $variants, int $expectedRevision): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE web_components
             SET document_json = :document_json,
                 public_props_json = :public_props_json,
                 slots_json = :slots_json,
                 variants_json = :variants_json,
                 revision = revision + 1,
                 updated_at = CURRENT_TIMESTAMP
             WHERE id = :id AND workspace_id = :workspace_id AND revision = :expected_revision AND deleted_at IS NULL'
        );
        $stmt->execute([
            'document_json' => $this->json($document, '{}'),
            'public_props_json' => $this->json($publicProps, '[]'),
            'slots_json' => $this->json($slots, '[]'),
            'variants_json' => $this->json($variants, '[]'),
            'id' => $id,
            'workspace_id' => $workspaceId,
            'expected_revision' => $expectedRevision,
        ]);

        return $stmt->rowCount() === 1;
    }

    public function delete(string $id): void
    {
        $stmt = $this->pdo->prepare('UPDATE web_components SET deleted_at = CURRENT_TIMESTAMP, updated_at = CURRENT_TIMESTAMP WHERE id = :id AND deleted_at IS NULL');
        $stmt->execute(['id' => $id]);
    }

    public function findById(string $id): ?WebComponent
    {
        $stmt = $this->pdo->prepare('SELECT * FROM web_components WHERE id = :id AND deleted_at IS NULL');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch(Connection::FETCH_ASSOC);

        return is_array($row) ? WebComponent::fromArray($row) : null;
    }

    public function findByWorkspace(string $workspaceId): array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM web_components WHERE workspace_id = :workspace_id AND deleted_at IS NULL ORDER BY name ASC');
        $stmt->execute(['workspace_id' => $workspaceId]);

        return array_map(static fn(array $row): WebComponent => WebComponent::fromArray($row), $stmt->fetchAll(Connection::FETCH_ASSOC) ?: []);
    }

    public function search(string $workspaceId, string $pattern, int $limit = 10): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT * FROM web_components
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

        return array_map(static fn(array $row): WebComponent => WebComponent::fromArray($row), $stmt->fetchAll(Connection::FETCH_ASSOC) ?: []);
    }

    public function findByIdentifier(string $workspaceId, string $identifier): ?WebComponent
    {
        $stmt = $this->pdo->prepare('SELECT * FROM web_components WHERE workspace_id = :workspace_id AND identifier = :identifier AND deleted_at IS NULL');
        $stmt->execute(['workspace_id' => $workspaceId, 'identifier' => $identifier]);
        $row = $stmt->fetch(Connection::FETCH_ASSOC);

        return is_array($row) ? WebComponent::fromArray($row) : null;
    }

    private function requireComponent(string $id): WebComponent
    {
        $component = $this->findById($id);
        if ($component === null) {
            throw new \RuntimeException("WebComponent [{$id}] not found.");
        }

        return $component;
    }

    /**
     * @return array<string, mixed>
     */
    private function params(WebComponent $component): array
    {
        return [
            'id' => $component->id,
            'workspace_id' => $component->workspaceId,
            'name' => $component->name,
            'identifier' => $component->identifier,
            'category' => $component->category,
            'description' => $component->description,
            'icon' => $component->icon,
            'document_json' => $this->json($component->document, '{}'),
            'public_props_json' => $this->json($component->publicProps, '[]'),
            'slots_json' => $this->json($component->slots, '[]'),
            'variants_json' => $this->json($component->variants, '[]'),
            'revision' => $component->revision,
            'metadata_json' => $this->json($component->metadata, '{}'),
            'created_at' => $component->createdAt,
            'updated_at' => $component->updatedAt,
            'deleted_at' => $component->deletedAt,
        ];
    }

    private function normalizeValue(string $field, mixed $value): mixed
    {
        return match ($field) {
            'metadata_json' => is_array($value) ? $this->json($value, '{}') : (string) $value,
            default => $value,
        };
    }

    private function json(array $value, string $fallback): string
    {
        return json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: $fallback;
    }
}
