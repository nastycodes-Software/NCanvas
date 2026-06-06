<?php

declare(strict_types=1);

namespace NCanvas\Engine\Repositories;

use NCanvas\Engine\Domain\WebPageDocumentRevision;
use NCanvas\Framework\Core\Database\Connection;

final class DatabaseWebPageDocumentRevisionRepository implements WebPageDocumentRevisionRepositoryContract
{
    public function __construct(private readonly Connection $pdo)
    {
    }

    public function create(WebPageDocumentRevision $revision): WebPageDocumentRevision
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO web_page_document_revisions
                (id, page_id, website_id, workspace_id, source_revision, document_json, author_id, created_at)
             VALUES
                (:id, :page_id, :website_id, :workspace_id, :source_revision, :document_json, :author_id, :created_at)'
        );
        $stmt->execute([
            'id' => $revision->id,
            'page_id' => $revision->pageId,
            'website_id' => $revision->websiteId,
            'workspace_id' => $revision->workspaceId,
            'source_revision' => $revision->sourceRevision,
            'document_json' => json_encode($revision->document, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: '{}',
            'author_id' => $revision->authorId,
            'created_at' => $revision->createdAt,
        ]);

        return $this->findById($revision->id) ?? throw new \RuntimeException('Published revision was not persisted.');
    }

    public function findById(string $id): ?WebPageDocumentRevision
    {
        $stmt = $this->pdo->prepare('SELECT * FROM web_page_document_revisions WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch(Connection::FETCH_ASSOC);

        return is_array($row) ? WebPageDocumentRevision::fromArray($row) : null;
    }

    public function findByPageAndSourceRevision(string $pageId, int $sourceRevision): ?WebPageDocumentRevision
    {
        $stmt = $this->pdo->prepare('SELECT * FROM web_page_document_revisions WHERE page_id = :page_id AND source_revision = :source_revision ORDER BY created_at DESC, id DESC LIMIT 1');
        $stmt->execute(['page_id' => $pageId, 'source_revision' => $sourceRevision]);
        $row = $stmt->fetch(Connection::FETCH_ASSOC);

        return is_array($row) ? WebPageDocumentRevision::fromArray($row) : null;
    }

    public function findByPage(string $pageId): array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM web_page_document_revisions WHERE page_id = :page_id ORDER BY source_revision DESC');
        $stmt->execute(['page_id' => $pageId]);

        return array_map(
            static fn (array $row): WebPageDocumentRevision => WebPageDocumentRevision::fromArray($row),
            $stmt->fetchAll(Connection::FETCH_ASSOC) ?: [],
        );
    }
}
