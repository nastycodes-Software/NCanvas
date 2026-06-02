<?php

declare(strict_types=1);

namespace NCanvas\Engine\Domain;

final class WebPageDocumentRevision
{
    /** @param array<string, mixed> $document */
    public function __construct(
        public readonly string $id,
        public readonly string $pageId,
        public readonly string $websiteId,
        public readonly string $workspaceId,
        public readonly int $sourceRevision,
        public readonly array $document,
        public readonly ?string $authorId,
        public readonly string $createdAt,
    ) {
    }

    /** @param array<string, mixed> $row */
    public static function fromArray(array $row): self
    {
        $document = is_array($row['document_json'] ?? null)
            ? $row['document_json']
            : json_decode((string) ($row['document_json'] ?? '{}'), true);

        return new self(
            id: (string) $row['id'],
            pageId: (string) $row['page_id'],
            websiteId: (string) $row['website_id'],
            workspaceId: (string) $row['workspace_id'],
            sourceRevision: (int) $row['source_revision'],
            document: is_array($document) ? $document : [],
            authorId: isset($row['author_id']) && $row['author_id'] !== '' ? (string) $row['author_id'] : null,
            createdAt: (string) $row['created_at'],
        );
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'page_id' => $this->pageId,
            'website_id' => $this->websiteId,
            'workspace_id' => $this->workspaceId,
            'source_revision' => $this->sourceRevision,
            'document' => $this->document,
            'author_id' => $this->authorId,
            'created_at' => $this->createdAt,
        ];
    }
}
