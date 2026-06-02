<?php

declare(strict_types=1);

namespace NCanvas\Engine\Domain;

final class WebTemplate
{
    /**
     * @param array<string, mixed> $configuration
     * @param array<string, mixed> $metadata
     */
    public function __construct(
        public readonly string $id,
        public readonly string $workspaceId,
        public readonly string $name,
        public readonly string $identifier,
        public readonly ?string $description,
        public readonly ?string $thumbnailUrl,
        public readonly array $configuration,
        public readonly array $metadata,
        public readonly int $revision,
        public readonly bool $isDefault,
        public readonly string $createdAt,
        public readonly ?string $updatedAt,
        public readonly ?string $themeId = null,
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
            workspaceId: (string) ($row['workspace_id'] ?? ''),
            name: (string) $row['name'],
            identifier: (string) $row['identifier'],
            description: self::nullableString($row['description'] ?? null),
            thumbnailUrl: self::nullableString($row['thumbnail_url'] ?? null),
            themeId: self::nullableString($row['theme_id'] ?? null),
            configuration: self::decodeMap($row['configuration_json'] ?? '{}'),
            metadata: self::decodeMap($row['metadata_json'] ?? '{}'),
            revision: max(1, (int) ($row['revision'] ?? 1)),
            isDefault: (bool) ($row['is_default'] ?? false),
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
            'workspace_id' => $this->workspaceId,
            'name' => $this->name,
            'identifier' => $this->identifier,
            'description' => $this->description,
            'thumbnail_url' => $this->thumbnailUrl,
            'theme_id' => $this->themeId,
            'configuration' => $this->configuration,
            'metadata' => $this->metadata,
            'revision' => $this->revision,
            'is_default' => $this->isDefault,
            'created_at' => $this->createdAt,
            'updated_at' => $this->updatedAt,
            'deleted_at' => $this->deletedAt,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function decodeMap(mixed $value): array
    {
        $decoded = is_array($value) ? $value : json_decode((string) $value, true);
        return is_array($decoded) ? $decoded : [];
    }

    private static function nullableString(mixed $value): ?string
    {
        return isset($value) && $value !== '' ? (string) $value : null;
    }
}
