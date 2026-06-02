<?php

declare(strict_types=1);

namespace NCanvas\Engine\Domain;

final class WebPage
{
    /**
     * @param array<string, mixed> $seoMeta
     * @param array<string, mixed> $routingMeta
     * @param array<string, mixed> $metadata
     */
    public function __construct(
        public readonly string $id,
        public readonly string $websiteId,
        public readonly string $workspaceId,
        public readonly ?string $parentId,
        public readonly string $title,
        public readonly string $slug,
        public readonly ?string $path,
        public readonly ?string $description,
        public readonly ?string $templateId,
        public readonly string $status,
        public readonly int $position,
        public readonly ?string $seoTitle,
        public readonly ?string $seoDescription,
        public readonly array $seoMeta,
        public readonly array $routingMeta,
        public readonly ?string $publishedAt,
        public readonly array $metadata,
        public readonly string $createdAt,
        public readonly ?string $updatedAt,
        public readonly ?string $themeId = null,
        public readonly ?string $deletedAt = null,
        public readonly ?int $postId = null,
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
            parentId: self::nullableString($row['parent_id'] ?? null),
            title: (string) $row['title'],
            slug: (string) $row['slug'],
            path: self::nullableString($row['path'] ?? null),
            description: self::nullableString($row['description'] ?? null),
            templateId: self::nullableString($row['template_id'] ?? null),
            themeId: self::nullableString($row['theme_id'] ?? null),
            status: (string) ($row['status'] ?? 'draft'),
            position: (int) ($row['position'] ?? 0),
            seoTitle: self::nullableString($row['seo_title'] ?? null),
            seoDescription: self::nullableString($row['seo_description'] ?? null),
            seoMeta: self::decodeMap($row['seo_meta_json'] ?? '{}'),
            routingMeta: self::decodeMap($row['routing_meta_json'] ?? '{}'),
            publishedAt: self::nullableString($row['published_at'] ?? null),
            metadata: self::decodeMap($row['metadata_json'] ?? '{}'),
            createdAt: (string) ($row['created_at'] ?? ''),
            updatedAt: self::nullableString($row['updated_at'] ?? null),
            deletedAt: self::nullableString($row['deleted_at'] ?? null),
            postId: isset($row['post_id']) ? (int) $row['post_id'] : null,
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
            'parent_id' => $this->parentId,
            'title' => $this->title,
            'slug' => $this->slug,
            'path' => $this->path,
            'description' => $this->description,
            'template_id' => $this->templateId,
            'theme_id' => $this->themeId,
            'status' => $this->status,
            'position' => $this->position,
            'seo_title' => $this->seoTitle,
            'seo_description' => $this->seoDescription,
            'seo_meta' => $this->seoMeta,
            'routing_meta' => $this->routingMeta,
            'published_at' => $this->publishedAt,
            'metadata' => $this->metadata,
            'created_at' => $this->createdAt,
            'updated_at' => $this->updatedAt,
            'deleted_at' => $this->deletedAt,
            'post_id' => $this->postId,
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
