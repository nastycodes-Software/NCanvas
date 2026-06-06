<?php

declare(strict_types=1);

namespace NCanvas\Engine\Repositories;

use NCanvas\Framework\Core\Database\Connection;
use NCanvas\Framework\Core\Database\DatabaseException;

final class DatabaseWebPageDocumentRepository implements WebPageDocumentRepositoryContract
{
    public function __construct(private readonly Connection $pdo)
    {
    }

    public function findByPage(string $pageId): ?array
    {
        $stmt = $this->pdo->prepare('SELECT id, page_id, website_id, workspace_id, document_json, revision, published_revision_id, created_at, updated_at FROM web_page_documents WHERE page_id = :page_id');
        $stmt->execute(['page_id' => $pageId]);
        $row = $stmt->fetch(Connection::FETCH_ASSOC);

        if (!is_array($row)) {
            return null;
        }

        $decoded = json_decode((string) $row['document_json'], true);

        return [
            'id' => (string) $row['id'],
            'page_id' => (string) $row['page_id'],
            'website_id' => (string) $row['website_id'],
            'workspace_id' => (string) $row['workspace_id'],
            'document' => is_array($decoded) ? $decoded : [],
            'revision' => (int) $row['revision'],
            'published_revision_id' => $row['published_revision_id'] !== null ? (string) $row['published_revision_id'] : null,
            'created_at' => (string) $row['created_at'],
            'updated_at' => $row['updated_at'] !== null ? (string) $row['updated_at'] : null,
        ];
    }

    public function upsertForPage(string $pageId, string $websiteId, string $workspaceId, array $document, int $revision): void
    {
        $json = json_encode($document, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: '{}';

        if ($this->findByPage($pageId) === null) {
            $stmt = $this->pdo->prepare(
                'INSERT INTO web_page_documents (id, page_id, website_id, workspace_id, document_json, revision, created_at, updated_at)
                 VALUES (:id, :page_id, :website_id, :workspace_id, :document_json, :revision, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)'
            );
            $stmt->execute([
                'id' => 'doc_' . bin2hex(random_bytes(16)),
                'page_id' => $pageId,
                'website_id' => $websiteId,
                'workspace_id' => $workspaceId,
                'document_json' => $json,
                'revision' => max(1, $revision),
            ]);

            return;
        }

        $stmt = $this->pdo->prepare(
            'UPDATE web_page_documents SET document_json = :document_json, revision = :revision, updated_at = CURRENT_TIMESTAMP WHERE page_id = :page_id'
        );
        $stmt->execute([
            'document_json' => $json,
            'revision' => max(1, $revision),
            'page_id' => $pageId,
        ]);
    }

    public function saveForPage(
        string $pageId,
        string $websiteId,
        string $workspaceId,
        array $document,
        int $expectedRevision,
        int $nextRevision,
    ): bool {
        $json = json_encode($document, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: '{}';

        if ($expectedRevision === 0) {
            try {
                $stmt = $this->pdo->prepare(
                    'INSERT INTO web_page_documents (id, page_id, website_id, workspace_id, document_json, revision, created_at, updated_at)
                     VALUES (:id, :page_id, :website_id, :workspace_id, :document_json, :revision, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)'
                );

                return $stmt->execute([
                    'id' => 'doc_' . bin2hex(random_bytes(16)),
                    'page_id' => $pageId,
                    'website_id' => $websiteId,
                    'workspace_id' => $workspaceId,
                    'document_json' => $json,
                    'revision' => $nextRevision,
                ]);
            } catch (DatabaseException $e) {
                if ($e->state === '23000') {
                    return false;
                }

                throw $e;
            }
        }

        $stmt = $this->pdo->prepare(
            'UPDATE web_page_documents
             SET document_json = :document_json, revision = :next_revision, updated_at = CURRENT_TIMESTAMP
             WHERE page_id = :page_id
               AND website_id = :website_id
               AND workspace_id = :workspace_id
               AND revision = :expected_revision'
        );
        $stmt->execute([
            'document_json' => $json,
            'next_revision' => $nextRevision,
            'page_id' => $pageId,
            'website_id' => $websiteId,
            'workspace_id' => $workspaceId,
            'expected_revision' => $expectedRevision,
        ]);

        return $stmt->rowCount() === 1;
    }

    public function publishRevision(
        string $pageId,
        string $websiteId,
        string $workspaceId,
        int $expectedDraftRevision,
        string $revisionId,
    ): bool {
        $stmt = $this->pdo->prepare(
            'UPDATE web_page_documents SET published_revision_id = :revision_id, updated_at = CURRENT_TIMESTAMP
             WHERE page_id = :page_id AND website_id = :website_id AND workspace_id = :workspace_id AND revision = :draft_revision'
        );
        $stmt->execute([
            'revision_id' => $revisionId,
            'page_id' => $pageId,
            'website_id' => $websiteId,
            'workspace_id' => $workspaceId,
            'draft_revision' => $expectedDraftRevision,
        ]);

        return $stmt->rowCount() === 1;
    }

    public function replacePublishedRevision(
        string $pageId,
        string $websiteId,
        string $workspaceId,
        ?string $expectedRevisionId,
        ?string $revisionId,
    ): bool {
        $expectedClause = $expectedRevisionId === null
            ? 'published_revision_id IS NULL'
            : 'published_revision_id = :expected_revision_id';
        $stmt = $this->pdo->prepare(
            'UPDATE web_page_documents SET published_revision_id = :revision_id, updated_at = CURRENT_TIMESTAMP
             WHERE page_id = :page_id AND website_id = :website_id AND workspace_id = :workspace_id AND ' . $expectedClause
        );
        $params = [
            'revision_id' => $revisionId,
            'page_id' => $pageId,
            'website_id' => $websiteId,
            'workspace_id' => $workspaceId,
        ];
        if ($expectedRevisionId !== null) {
            $params['expected_revision_id'] = $expectedRevisionId;
        }
        $stmt->execute($params);

        return $stmt->rowCount() === 1;
    }

    public function deleteForPage(string $pageId): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM web_page_documents WHERE page_id = :page_id');
        $stmt->execute(['page_id' => $pageId]);
    }
}
