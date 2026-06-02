<?php

declare(strict_types=1);

namespace NCanvas\Engine\Domain;

final class WebTheme
{
    /**
     * @param array<string, mixed> $metadata
     */
    public function __construct(
        public readonly string $id,
        public readonly string $workspaceId,
        public readonly string $name,
        public readonly string $identifier,
        public readonly ?string $description,
        public readonly ?string $thumbnailUrl,
        public readonly string $version,
        public readonly WebThemeDefinition $definition,
        public readonly bool $isDefault,
        public readonly bool $enabled,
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
            workspaceId: (string) ($row['workspace_id'] ?? ''),
            name: (string) ($row['name'] ?? ''),
            identifier: (string) ($row['identifier'] ?? ''),
            description: self::nullableString($row['description'] ?? null),
            thumbnailUrl: self::nullableString($row['thumbnail_url'] ?? null),
            version: (string) ($row['version'] ?? '1.0.0'),
            definition: WebThemeDefinition::fromArray(self::decodeMap($row['definition_json'] ?? '{}')),
            isDefault: (bool) ($row['is_default'] ?? false),
            enabled: array_key_exists('enabled', $row) ? (bool) $row['enabled'] : true,
            metadata: self::decodeMap($row['metadata_json'] ?? '{}'),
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
            'version' => $this->version,
            'definition' => $this->definition->toArray(),
            'is_default' => $this->isDefault,
            'enabled' => $this->enabled,
            'metadata' => $this->metadata,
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
