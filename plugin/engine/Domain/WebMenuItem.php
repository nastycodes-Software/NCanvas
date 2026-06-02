<?php

declare(strict_types=1);

namespace NCanvas\Engine\Domain;

final class WebMenuItem
{
    /**
     * @param array<string, mixed> $metadata
     */
    public function __construct(
        public readonly string $id,
        public readonly string $menuId,
        public readonly string $websiteId,
        public readonly string $workspaceId,
        public readonly ?string $parentId,
        public readonly string $label,
        public readonly ?string $url,
        public readonly ?string $pageId,
        public readonly int $position,
        public readonly string $target,
        public readonly ?string $cssClass,
        public readonly bool $isActive,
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
            menuId: (string) ($row['menu_id'] ?? ''),
            websiteId: (string) ($row['website_id'] ?? ''),
            workspaceId: (string) ($row['workspace_id'] ?? ''),
            parentId: self::nullableString($row['parent_id'] ?? null),
            label: (string) ($row['label'] ?? ''),
            url: self::nullableString($row['url'] ?? null),
            pageId: self::nullableString($row['page_id'] ?? null),
            position: (int) ($row['position'] ?? 0),
            target: (string) ($row['target'] ?? '_self'),
            cssClass: self::nullableString($row['css_class'] ?? null),
            isActive: (bool) ($row['is_active'] ?? true),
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
            'menu_id' => $this->menuId,
            'website_id' => $this->websiteId,
            'workspace_id' => $this->workspaceId,
            'parent_id' => $this->parentId,
            'label' => $this->label,
            'url' => $this->url,
            'page_id' => $this->pageId,
            'position' => $this->position,
            'target' => $this->target,
            'css_class' => $this->cssClass,
            'is_active' => $this->isActive,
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
