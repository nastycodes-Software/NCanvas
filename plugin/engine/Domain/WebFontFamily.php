<?php

declare(strict_types=1);

namespace NCanvas\Engine\Domain;

final class WebFontFamily
{
    /** @param array<string, mixed> $license @param array<string, mixed> $provider @param array<string, mixed> $metadata @param list<WebFontFace> $faces */
    public function __construct(
        public readonly string $id,
        public readonly string $workspaceId,
        public readonly string $source,
        public readonly string $family,
        public readonly string $fallbackStack,
        public readonly string $status,
        public readonly array $license,
        public readonly array $provider,
        public readonly array $metadata,
        public readonly string $createdAt,
        public readonly ?string $updatedAt,
        public readonly array $faces = [],
    ) {
    }

    /** @param array<string, mixed> $row @param list<WebFontFace> $faces */
    public static function fromArray(array $row, array $faces = []): self
    {
        $decode = static function (mixed $value): array {
            $decoded = is_array($value) ? $value : json_decode((string) $value, true);
            return is_array($decoded) ? $decoded : [];
        };
        return new self(
            id: (string) $row['id'], workspaceId: (string) $row['workspace_id'], source: (string) $row['source'],
            family: (string) $row['family'], fallbackStack: (string) $row['fallback_stack'], status: (string) $row['status'],
            license: $decode($row['license_json'] ?? '{}'), provider: $decode($row['provider_json'] ?? '{}'),
            metadata: $decode($row['metadata_json'] ?? '{}'), createdAt: (string) ($row['created_at'] ?? ''),
            updatedAt: isset($row['updated_at']) && $row['updated_at'] !== '' ? (string) $row['updated_at'] : null,
            faces: $faces,
        );
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'id' => $this->id, 'workspace_id' => $this->workspaceId, 'source' => $this->source,
            'family' => $this->family, 'fallback_stack' => $this->fallbackStack, 'status' => $this->status,
            'license' => $this->license, 'provider' => $this->provider, 'metadata' => $this->metadata,
            'faces' => array_map(static fn (WebFontFace $face): array => $face->toArray(), $this->faces),
            'created_at' => $this->createdAt, 'updated_at' => $this->updatedAt,
        ];
    }
}
