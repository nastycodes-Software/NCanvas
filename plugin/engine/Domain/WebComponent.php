<?php

declare(strict_types=1);

namespace NCanvas\Engine\Domain;

final class WebComponent
{
    /**
     * Workspace of a built-in Component.
     *
     * Built-ins are shared masters supplied by the platform rather than rows
     * owned by a tenant, so they are not duplicated per workspace. They read
     * like any other Component and are usable from every workspace; they are
     * simply not editable in place — duplicating one produces an ordinary
     * project Component.
     */
    public const BUILT_IN_WORKSPACE = '__builtin__';

    /**
     * @param array<string, mixed> $document
     * @param list<array<string, mixed>> $publicProps
     * @param list<array<string, mixed>> $slots
     * @param list<array<string, mixed>> $variants
     * @param array<string, mixed> $metadata
     */
    public function __construct(
        public readonly string $id,
        public readonly string $workspaceId,
        public readonly string $name,
        public readonly string $identifier,
        public readonly ?string $category,
        public readonly ?string $description,
        public readonly ?string $icon,
        public readonly array $document,
        public readonly array $publicProps,
        public readonly array $slots,
        public readonly array $variants,
        public readonly int $revision,
        public readonly array $metadata,
        public readonly string $createdAt,
        public readonly ?string $updatedAt,
        public readonly ?string $deletedAt = null,
    ) {
    }

    public function isBuiltIn(): bool
    {
        return $this->workspaceId === self::BUILT_IN_WORKSPACE;
    }

    /** Which built-in library supplied this Component, e.g. `flowbite`. */
    public function builtInSource(): ?string
    {
        $source = $this->metadata['built_in_source'] ?? null;

        return is_string($source) && $source !== '' ? $source : null;
    }

    /** Readable from any workspace when built in; otherwise tenant-scoped. */
    public function isReadableFrom(string $workspaceId): bool
    {
        return $this->isBuiltIn() || $this->workspaceId === $workspaceId;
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
            category: self::nullableString($row['category'] ?? null),
            description: self::nullableString($row['description'] ?? null),
            icon: self::nullableString($row['icon'] ?? null),
            document: self::decodeMap($row['document_json'] ?? '{}'),
            publicProps: self::decodeList($row['public_props_json'] ?? '[]'),
            slots: self::decodeList($row['slots_json'] ?? '[]'),
            variants: self::decodeList($row['variants_json'] ?? '[]'),
            revision: max(1, (int) ($row['revision'] ?? 1)),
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
            'category' => $this->category,
            'description' => $this->description,
            'icon' => $this->icon,
            'document' => $this->document,
            'public_props' => $this->publicProps,
            'slots' => $this->slots,
            'variants' => $this->variants,
            'revision' => $this->revision,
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

    /** @return list<array<string, mixed>> */
    private static function decodeList(mixed $value): array
    {
        $decoded = is_array($value) ? $value : json_decode((string) $value, true);
        if (!is_array($decoded) || !array_is_list($decoded)) {
            return [];
        }

        return array_values(array_filter($decoded, 'is_array'));
    }

    private static function nullableString(mixed $value): ?string
    {
        return isset($value) && $value !== '' ? (string) $value : null;
    }
}
