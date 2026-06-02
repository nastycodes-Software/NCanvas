<?php

declare(strict_types=1);

namespace NCanvas\Engine\Domain;

final class WebRedirect
{
    /**
     * @param array<string, mixed> $metadata
     */
    public function __construct(
        public readonly string $id,
        public readonly string $websiteId,
        public readonly string $workspaceId,
        public readonly string $sourcePath,
        public readonly string $targetPath,
        public readonly int $statusCode,
        public readonly bool $isActive,
        public readonly int $hitCount,
        public readonly ?string $lastHitAt,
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
            sourcePath: (string) ($row['source_path'] ?? ''),
            targetPath: (string) ($row['target_path'] ?? ''),
            statusCode: (int) ($row['status_code'] ?? 301),
            isActive: (bool) ($row['is_active'] ?? true),
            hitCount: (int) ($row['hit_count'] ?? 0),
            lastHitAt: self::nullableString($row['last_hit_at'] ?? null),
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
            'website_id' => $this->websiteId,
            'workspace_id' => $this->workspaceId,
            'source_path' => $this->sourcePath,
            'target_path' => $this->targetPath,
            'status_code' => $this->statusCode,
            'is_active' => $this->isActive,
            'hit_count' => $this->hitCount,
            'last_hit_at' => $this->lastHitAt,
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
