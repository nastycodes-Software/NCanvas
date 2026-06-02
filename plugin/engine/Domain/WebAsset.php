<?php

declare(strict_types=1);

namespace NCanvas\Engine\Domain;

/**
 * A file in the asset library.
 *
 * An asset belongs to a workspace, and optionally to one website inside it. A
 * null `websiteId` means the file is *shared*: usable from every website in the
 * workspace and — the reason the scope exists — from the artifacts that are
 * workspace-wide themselves, a Page Template and a Component. Those can only
 * reference a shared file, because a template that pointed at one website's
 * private upload would be wrong the moment a second site used it.
 */
final class WebAsset
{
    /** Scope name used by the API and the Builder for a workspace-shared file. */
    public const SHARED_SCOPE = 'shared';

    /**
     * @param array<string, mixed> $metadata
     */
    public function __construct(
        public readonly string $id,
        public readonly ?string $websiteId,
        public readonly string $workspaceId,
        public readonly ?string $folderId,
        public readonly string $filename,
        public readonly string $originalFilename,
        public readonly string $mimeType,
        public readonly int $fileSize,
        public readonly ?string $path,
        public readonly ?string $alt,
        public readonly ?string $title,
        public readonly int $width,
        public readonly int $height,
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
            websiteId: self::nullableString($row['website_id'] ?? null),
            workspaceId: (string) ($row['workspace_id'] ?? ''),
            folderId: self::nullableString($row['folder_id'] ?? null),
            filename: (string) $row['filename'],
            originalFilename: (string) ($row['original_filename'] ?? $row['filename']),
            mimeType: (string) ($row['mime_type'] ?? 'application/octet-stream'),
            fileSize: (int) ($row['file_size'] ?? 0),
            path: self::nullableString($row['path'] ?? null),
            alt: self::nullableString($row['alt'] ?? null),
            title: self::nullableString($row['title'] ?? null),
            width: (int) ($row['width'] ?? 0),
            height: (int) ($row['height'] ?? 0),
            metadata: self::decodeMap($row['metadata_json'] ?? '{}'),
            createdAt: (string) ($row['created_at'] ?? ''),
            updatedAt: self::nullableString($row['updated_at'] ?? null),
            deletedAt: self::nullableString($row['deleted_at'] ?? null),
        );
    }

    /** Usable from every website in the workspace, and from Templates and Components. */
    public function isShared(): bool
    {
        return $this->websiteId === null;
    }

    /** True when this file may be referenced from the given website's pages. */
    public function isReadableFrom(string $workspaceId, ?string $websiteId): bool
    {
        return $this->workspaceId === $workspaceId
            && ($this->websiteId === null || $this->websiteId === $websiteId);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'website_id' => $this->websiteId,
            'scope' => $this->isShared() ? self::SHARED_SCOPE : 'website',
            'workspace_id' => $this->workspaceId,
            'folder_id' => $this->folderId,
            'filename' => $this->filename,
            'original_filename' => $this->originalFilename,
            'mime_type' => $this->mimeType,
            'file_size' => $this->fileSize,
            'path' => $this->path,
            'alt' => $this->alt,
            'title' => $this->title,
            'width' => $this->width,
            'height' => $this->height,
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
