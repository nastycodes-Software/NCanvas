<?php

declare(strict_types=1);

namespace NCanvas\Engine\Domain;

/**
 * One named JSON document of structured content that belongs to a website.
 *
 * Pages read it through the `data.<identifier>` binding source; nothing in
 * the framework knows what the document means. A menu, an address block and
 * an opening-hours table are all just data sets with different shapes.
 */
final class WebDataSet
{
    /**
     * @param array<string, mixed>|list<mixed> $data
     * @param array<string, mixed>|null $schema
     * @param array<string, mixed> $metadata
     */
    public function __construct(
        public readonly string $id,
        public readonly string $websiteId,
        public readonly string $workspaceId,
        public readonly string $identifier,
        public readonly string $name,
        public readonly ?string $description,
        public readonly array $data,
        public readonly ?array $schema,
        public readonly int $revision,
        public readonly array $metadata,
        public readonly string $createdAt,
        public readonly ?string $updatedAt,
        public readonly ?string $deletedAt = null,
    ) {
    }

    /**
     * @param array<string, mixed> $row
     */
    public static function fromArray(array $row): self
    {
        return new self(
            id: (string) $row['id'],
            websiteId: (string) ($row['website_id'] ?? ''),
            workspaceId: (string) ($row['workspace_id'] ?? ''),
            identifier: (string) ($row['identifier'] ?? ''),
            name: (string) ($row['name'] ?? ''),
            description: self::nullableString($row['description'] ?? null),
            data: self::decodeMap($row['data_json'] ?? '{}') ?? [],
            schema: self::decodeMap($row['schema_json'] ?? null, true),
            revision: (int) ($row['revision'] ?? 1),
            metadata: self::decodeMap($row['metadata_json'] ?? '{}') ?? [],
            createdAt: (string) ($row['created_at'] ?? ''),
            updatedAt: self::nullableString($row['updated_at'] ?? null),
            deletedAt: self::nullableString($row['deleted_at'] ?? null),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'website_id' => $this->websiteId,
            'workspace_id' => $this->workspaceId,
            'identifier' => $this->identifier,
            'name' => $this->name,
            'description' => $this->description,
            'data' => $this->data,
            'schema' => $this->schema,
            'revision' => $this->revision,
            'metadata' => $this->metadata,
            'created_at' => $this->createdAt,
            'updated_at' => $this->updatedAt,
            'deleted_at' => $this->deletedAt,
        ];
    }

    /**
     * @return array<string, mixed>|list<mixed>|null
     */
    private static function decodeMap(mixed $value, bool $nullable = false): ?array
    {
        if ($value === null || $value === '') {
            return $nullable ? null : [];
        }
        $decoded = is_array($value) ? $value : json_decode((string) $value, true);

        return is_array($decoded) ? $decoded : ($nullable ? null : []);
    }

    private static function nullableString(mixed $value): ?string
    {
        return isset($value) && $value !== '' ? (string) $value : null;
    }
}
