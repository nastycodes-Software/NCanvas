<?php

declare(strict_types=1);

namespace NCanvas\Engine\Repositories;

interface WebPageDocumentRepositoryContract
{
    /**
     * @return array<string, mixed>|null raw row: id, page_id, document_json (array), revision, timestamps
     */
    public function findByPage(string $pageId): ?array;

    /**
     * Insert or update the document row for a page atomically.
     *
     * @param array<string, mixed> $document
     */
    public function upsertForPage(string $pageId, string $websiteId, string $workspaceId, array $document, int $revision): void;

    /**
     * Persist only when the stored revision and ownership still match.
     *
     * @param array<string, mixed> $document
     */
    public function saveForPage(
        string $pageId,
        string $websiteId,
        string $workspaceId,
        array $document,
        int $expectedRevision,
        int $nextRevision,
    ): bool;

    public function publishRevision(
        string $pageId,
        string $websiteId,
        string $workspaceId,
        int $expectedDraftRevision,
        string $revisionId,
    ): bool;

    public function replacePublishedRevision(
        string $pageId,
        string $websiteId,
        string $workspaceId,
        ?string $expectedRevisionId,
        ?string $revisionId,
    ): bool;

    public function deleteForPage(string $pageId): void;
}
