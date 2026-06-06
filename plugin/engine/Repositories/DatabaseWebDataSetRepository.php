<?php

declare(strict_types=1);

// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Messages are sent as JSON and escaped where they are shown.

namespace NCanvas\Engine\Repositories;

use NCanvas\Engine\Domain\WebDataSet;
use NCanvas\Framework\Core\Database\Connection;

final class DatabaseWebDataSetRepository implements WebDataSetRepositoryContract
{
    use NormalizesRepositoryTimestamps;

    public function __construct(private readonly Connection $pdo)
    {
    }

    public function create(WebDataSet $dataSet): WebDataSet
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO web_data_sets
                (id, website_id, workspace_id, identifier, name, description, data_json, schema_json, revision, metadata_json, created_at, updated_at, deleted_at)
             VALUES
                (:id, :website_id, :workspace_id, :identifier, :name, :description, :data_json, :schema_json, :revision, :metadata_json, :created_at, :updated_at, :deleted_at)'
        );
        $stmt->execute($this->normalizeTimestamps([
            'id' => $dataSet->id,
            'website_id' => $dataSet->websiteId,
            'workspace_id' => $dataSet->workspaceId,
            'identifier' => $dataSet->identifier,
            'name' => $dataSet->name,
            'description' => $dataSet->description,
            'data_json' => self::encode($dataSet->data),
            'schema_json' => $dataSet->schema === null ? null : self::encode($dataSet->schema),
            'revision' => $dataSet->revision,
            'metadata_json' => self::encode($dataSet->metadata),
            'created_at' => $dataSet->createdAt,
            'updated_at' => $dataSet->updatedAt,
            'deleted_at' => $dataSet->deletedAt,
        ]));

        return $this->requireDataSet($dataSet->id);
    }

    public function update(string $id, array $data): WebDataSet
    {
        $allowed = ['identifier', 'name', 'description', 'data_json', 'schema_json', 'revision', 'metadata_json'];
        $updates = [];
        $params = ['id' => $id];

        foreach ($allowed as $field) {
            if (!array_key_exists($field, $data)) {
                continue;
            }
            $updates[] = "{$field} = :{$field}";
            $value = $data[$field];
            $params[$field] = match ($field) {
                'data_json', 'metadata_json' => is_array($value) ? self::encode($value) : (string) $value,
                'schema_json' => $value === null ? null : (is_array($value) ? self::encode($value) : (string) $value),
                'revision' => (int) $value,
                default => $value,
            };
        }

        if ($updates !== []) {
            $updates[] = 'updated_at = CURRENT_TIMESTAMP';
            $stmt = $this->pdo->prepare('UPDATE web_data_sets SET ' . implode(', ', $updates) . ' WHERE id = :id AND deleted_at IS NULL');
            $stmt->execute($params);
        }

        return $this->requireDataSet($id);
    }

    public function delete(string $id): void
    {
        $stmt = $this->pdo->prepare('UPDATE web_data_sets SET deleted_at = CURRENT_TIMESTAMP, updated_at = CURRENT_TIMESTAMP WHERE id = :id AND deleted_at IS NULL');
        $stmt->execute(['id' => $id]);
    }

    public function findById(string $id): ?WebDataSet
    {
        $stmt = $this->pdo->prepare('SELECT * FROM web_data_sets WHERE id = :id AND deleted_at IS NULL');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch(Connection::FETCH_ASSOC);

        return is_array($row) ? WebDataSet::fromArray($row) : null;
    }

    public function findByIdentifier(string $websiteId, string $identifier): ?WebDataSet
    {
        $stmt = $this->pdo->prepare('SELECT * FROM web_data_sets WHERE website_id = :website_id AND identifier = :identifier AND deleted_at IS NULL');
        $stmt->execute(['website_id' => $websiteId, 'identifier' => $identifier]);
        $row = $stmt->fetch(Connection::FETCH_ASSOC);

        return is_array($row) ? WebDataSet::fromArray($row) : null;
    }

    public function findByWebsite(string $websiteId): array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM web_data_sets WHERE website_id = :website_id AND deleted_at IS NULL ORDER BY name ASC, identifier ASC');
        $stmt->execute(['website_id' => $websiteId]);

        return array_values(array_map(static fn (array $row): WebDataSet => WebDataSet::fromArray($row), $stmt->fetchAll(Connection::FETCH_ASSOC) ?: []));
    }

    private function requireDataSet(string $id): WebDataSet
    {
        return $this->findById($id) ?? throw new \RuntimeException("WebDataSet [{$id}] not found.");
    }

    /** @param array<mixed> $value */
    private static function encode(array $value): string
    {
        return json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: '{}';
    }
}
