<?php

declare(strict_types=1);

namespace NCanvas\Engine\Domain;

final class WebFontFace
{
    /** @param array<string, mixed> $sourceMetadata @param array<string, mixed> $metadata */
    public function __construct(
        public readonly string $id,
        public readonly string $workspaceId,
        public readonly string $familyId,
        public readonly string $blobId,
        public readonly string $family,
        public readonly int $weight,
        public readonly string $style,
        public readonly string $format,
        public readonly string $storagePath,
        public readonly string $publicUrl,
        public readonly string $subset,
        public readonly ?string $unicodeRange,
        public readonly array $sourceMetadata,
        public readonly array $metadata,
        public readonly string $hash,
        public readonly int $size,
        public readonly string $mime,
        public readonly string $createdAt,
        public readonly ?string $updatedAt,
    ) {
    }

    /** @param array<string, mixed> $row */
    public static function fromArray(array $row): self
    {
        return new self(
            id: (string) $row['id'],
            workspaceId: (string) $row['workspace_id'],
            familyId: (string) $row['family_id'],
            blobId: (string) $row['blob_id'],
            family: (string) ($row['family'] ?? ''),
            weight: (int) ($row['weight'] ?? 400),
            style: (string) ($row['style'] ?? 'normal'),
            format: (string) $row['format'],
            storagePath: (string) ($row['storage_path'] ?? ''),
            publicUrl: (string) ($row['public_url'] ?? ''),
            subset: (string) ($row['subset'] ?? ''),
            unicodeRange: self::nullable($row['unicode_range'] ?? null),
            sourceMetadata: self::decode($row['source_json'] ?? '{}'),
            metadata: self::decode($row['metadata_json'] ?? '{}'),
            hash: (string) ($row['sha256'] ?? ''),
            size: (int) ($row['file_size'] ?? 0),
            mime: (string) ($row['mime_type'] ?? ''),
            createdAt: (string) ($row['created_at'] ?? ''),
            updatedAt: self::nullable($row['updated_at'] ?? null),
        );
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'id' => $this->id, 'workspace_id' => $this->workspaceId, 'family_id' => $this->familyId,
            'family' => $this->family, 'weight' => $this->weight, 'style' => $this->style,
            'format' => $this->format, 'storage_path' => $this->storagePath, 'public_url' => $this->publicUrl,
            'subset' => $this->subset, 'unicode_range' => $this->unicodeRange,
            'source_metadata' => $this->sourceMetadata, 'metadata' => $this->metadata,
            'hash' => $this->hash, 'size' => $this->size, 'mime' => $this->mime,
            'created_at' => $this->createdAt, 'updated_at' => $this->updatedAt,
        ];
    }

    /** @return array<string, mixed> */
    private static function decode(mixed $value): array
    {
        $decoded = is_array($value) ? $value : json_decode((string) $value, true);
        return is_array($decoded) ? $decoded : [];
    }

    private static function nullable(mixed $value): ?string
    {
        return isset($value) && $value !== '' ? (string) $value : null;
    }
}
