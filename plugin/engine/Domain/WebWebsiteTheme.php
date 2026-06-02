<?php

declare(strict_types=1);

namespace NCanvas\Engine\Domain;

final class WebWebsiteTheme
{
    /**
     * @param array<string, mixed> $overrides
     * @param array<string, mixed> $metadata
     */
    public function __construct(
        public readonly string $id,
        public readonly string $websiteId,
        public readonly string $workspaceId,
        public readonly string $themeId,
        public readonly array $overrides,
        public readonly array $metadata,
        public readonly string $createdAt,
        public readonly ?string $updatedAt,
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
            themeId: (string) ($row['theme_id'] ?? ''),
            overrides: self::decodeMap($row['overrides_json'] ?? '{}'),
            metadata: self::decodeMap($row['metadata_json'] ?? '{}'),
            createdAt: (string) ($row['created_at'] ?? ''),
            updatedAt: self::nullableString($row['updated_at'] ?? null),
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
            'theme_id' => $this->themeId,
            'overrides' => $this->overrides,
            'metadata' => $this->metadata,
            'created_at' => $this->createdAt,
            'updated_at' => $this->updatedAt,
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
