<?php

declare(strict_types=1);

namespace NCanvas\Engine\Domain;

final class WebPublishHistory
{
    /**
     * @param array<string, mixed> $metadata
     * @param ?string $authorId who published; null once that account was deleted (the entry stays part of the website's history)
     */
    public function __construct(
        public readonly string $id,
        public readonly string $websiteId,
        public readonly string $workspaceId,
        public readonly ?string $pageId,
        public readonly ?string $documentRevisionId,
        public readonly ?string $authorId,
        public readonly string $action,
        public readonly ?string $previousStatus,
        public readonly string $newStatus,
        public readonly ?string $publishedAt,
        public readonly ?string $scheduledAt,
        public readonly array $metadata,
        public readonly string $createdAt,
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
            pageId: self::nullableString($row['page_id'] ?? null),
            documentRevisionId: self::nullableString($row['document_revision_id'] ?? null),
            authorId: self::nullableString($row['author_id'] ?? null),
            action: (string) ($row['action'] ?? ''),
            previousStatus: self::nullableString($row['previous_status'] ?? null),
            newStatus: (string) ($row['new_status'] ?? ''),
            publishedAt: self::nullableString($row['published_at'] ?? null),
            scheduledAt: self::nullableString($row['scheduled_at'] ?? null),
            metadata: self::decodeMap($row['metadata_json'] ?? '{}'),
            createdAt: (string) ($row['created_at'] ?? ''),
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
            'page_id' => $this->pageId,
            'document_revision_id' => $this->documentRevisionId,
            'author_id' => $this->authorId,
            'action' => $this->action,
            'previous_status' => $this->previousStatus,
            'new_status' => $this->newStatus,
            'published_at' => $this->publishedAt,
            'scheduled_at' => $this->scheduledAt,
            'metadata' => $this->metadata,
            'created_at' => $this->createdAt,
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
