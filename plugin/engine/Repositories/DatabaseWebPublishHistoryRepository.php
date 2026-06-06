<?php

declare(strict_types=1);

// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Messages are sent as JSON and escaped where they are shown.

namespace NCanvas\Engine\Repositories;

use NCanvas\Engine\Domain\WebPublishHistory;
use NCanvas\Framework\Core\Database\Connection;

final class DatabaseWebPublishHistoryRepository implements WebPublishHistoryRepositoryContract
{
    use NormalizesRepositoryTimestamps;

    public function __construct(private readonly Connection $pdo)
    {
    }

    public function create(WebPublishHistory $entry): WebPublishHistory
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO web_publish_history
                (id, website_id, workspace_id, page_id, document_revision_id, author_id, action, previous_status, new_status, published_at, scheduled_at, metadata_json, created_at)
             VALUES
                (:id, :website_id, :workspace_id, :page_id, :document_revision_id, :author_id, :action, :previous_status, :new_status, :published_at, :scheduled_at, :metadata_json, :created_at)'
        );
        $stmt->execute($this->params($entry));

        return $this->requireEntry($entry->id);
    }

    public function findByWebsite(string $websiteId, int $limit = 50): array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM web_publish_history WHERE website_id = :website_id ORDER BY created_at DESC LIMIT :limit');
        $stmt->bindValue(':website_id', $websiteId, Connection::PARAM_STR);
        $stmt->bindValue(':limit', $limit, Connection::PARAM_INT);
        $stmt->execute();

        return array_map(static fn(array $row): WebPublishHistory => WebPublishHistory::fromArray($row), $stmt->fetchAll(Connection::FETCH_ASSOC) ?: []);
    }

    public function findByPage(string $pageId, int $limit = 20): array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM web_publish_history WHERE page_id = :page_id ORDER BY created_at DESC LIMIT :limit');
        $stmt->bindValue(':page_id', $pageId, Connection::PARAM_STR);
        $stmt->bindValue(':limit', $limit, Connection::PARAM_INT);
        $stmt->execute();

        return array_map(static fn(array $row): WebPublishHistory => WebPublishHistory::fromArray($row), $stmt->fetchAll(Connection::FETCH_ASSOC) ?: []);
    }

    private function requireEntry(string $id): WebPublishHistory
    {
        $stmt = $this->pdo->prepare('SELECT * FROM web_publish_history WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch(Connection::FETCH_ASSOC);

        if (!is_array($row)) {
            throw new \RuntimeException("WebPublishHistory [{$id}] not found.");
        }

        return WebPublishHistory::fromArray($row);
    }

    /**
     * @return array<string, mixed>
     */
    private function params(WebPublishHistory $entry): array
    {
        return [
            'id' => $entry->id,
            'website_id' => $entry->websiteId,
            'workspace_id' => $entry->workspaceId,
            'page_id' => $entry->pageId,
            'document_revision_id' => $entry->documentRevisionId,
            'author_id' => $entry->authorId,
            'action' => $entry->action,
            'previous_status' => $entry->previousStatus,
            'new_status' => $entry->newStatus,
            'published_at' => $entry->publishedAt,
            'scheduled_at' => $entry->scheduledAt,
            'metadata_json' => json_encode($entry->metadata, JSON_UNESCAPED_SLASHES) ?: '{}',
            'created_at' => $entry->createdAt,
        ];
    }
}
