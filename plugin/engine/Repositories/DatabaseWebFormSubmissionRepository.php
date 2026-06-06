<?php

declare(strict_types=1);

// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Messages are sent as JSON and escaped where they are shown.

namespace NCanvas\Engine\Repositories;

use NCanvas\Engine\Domain\WebFormSubmission;
use NCanvas\Framework\Core\Database\Connection;

final class DatabaseWebFormSubmissionRepository implements WebFormSubmissionRepositoryContract
{
    private const UPDATABLE = ['status', 'read_at', 'files_json', 'action_results_json'];

    public function __construct(private readonly Connection $pdo)
    {
    }

    /**
     * Store a submission in the workspace its form belongs to *now*.
     *
     * The workspace is read from `web_forms` by the INSERT itself (`INSERT …
     * SELECT`), not taken from the form the request loaded before it validated
     * the visitor's answers: a form that changed workspace in between still
     * gets its submission in the new one. The statement waits for a transfer
     * that holds the form row and reads what it committed. The submission's
     * own `workspaceId` is ignored; the stored row is returned.
     */
    public function create(WebFormSubmission $submission): WebFormSubmission
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO web_form_submissions
                (id, form_id, workspace_id, website_id, page_id, values_json, files_json, schema_revision, status,
                 read_at, ip_address, user_agent, referrer, origin, dedupe_hash, action_results_json, created_at)
             SELECT
                :id, f.id, f.workspace_id, :website_id, :page_id, :values_json, :files_json, :schema_revision, :status,
                :read_at, :ip_address, :user_agent, :referrer, :origin, :dedupe_hash, :action_results_json, :created_at
             FROM web_forms f WHERE f.id = :form_id'
        );
        $statement->execute([
            'id' => $submission->id,
            'form_id' => $submission->formId,
            'website_id' => $submission->websiteId,
            'page_id' => $submission->pageId,
            'values_json' => $this->encode($submission->values),
            'files_json' => $this->encode($submission->files),
            'schema_revision' => $submission->schemaRevision,
            'status' => $submission->status,
            'read_at' => $submission->readAt,
            'ip_address' => $submission->ipAddress,
            'user_agent' => $submission->userAgent,
            'referrer' => $submission->referrer,
            'origin' => $submission->origin,
            'dedupe_hash' => $submission->dedupeHash,
            'action_results_json' => $this->encode($submission->actionResults),
            'created_at' => $submission->createdAt,
        ]);
        if ($statement->rowCount() !== 1) {
            throw new \RuntimeException("Form [{$submission->formId}] does not exist; the submission was not stored.");
        }

        return $this->require($submission->id);
    }

    public function update(string $id, array $data): WebFormSubmission
    {
        $updates = [];
        $params = ['id' => $id];
        foreach (self::UPDATABLE as $column) {
            if (!array_key_exists($column, $data)) {
                continue;
            }
            $updates[] = "{$column} = :{$column}";
            $params[$column] = is_array($data[$column]) ? $this->encode($data[$column]) : $data[$column];
        }
        if ($updates !== []) {
            $statement = $this->pdo->prepare('UPDATE web_form_submissions SET ' . implode(', ', $updates) . ' WHERE id = :id');
            $statement->execute($params);
        }

        return $this->require($id);
    }

    public function delete(string $id): void
    {
        $statement = $this->pdo->prepare('DELETE FROM web_form_submissions WHERE id = :id');
        $statement->execute(['id' => $id]);
    }

    public function deleteByForm(string $formId): void
    {
        $statement = $this->pdo->prepare('DELETE FROM web_form_submissions WHERE form_id = :form_id');
        $statement->execute(['form_id' => $formId]);
    }

    public function findById(string $id): ?WebFormSubmission
    {
        $statement = $this->pdo->prepare('SELECT * FROM web_form_submissions WHERE id = :id');
        $statement->execute(['id' => $id]);
        $row = $statement->fetch(Connection::FETCH_ASSOC);

        return is_array($row) ? WebFormSubmission::fromArray($row) : null;
    }

    public function search(string $formId, array $filter = []): array
    {
        $where = ['form_id = :form_id'];
        $params = ['form_id' => $formId];

        $status = $filter['status'] ?? null;
        if (is_string($status) && $status !== '' && in_array($status, WebFormSubmission::STATUSES, true)) {
            $where[] = 'status = :status';
            $params['status'] = $status;
        }

        $search = is_string($filter['search'] ?? null) ? trim((string) $filter['search']) : '';
        if ($search !== '') {
            // The stored values are JSON; a substring match over the encoded row
            // is the portable way to search free-text answers on both drivers.
            $where[] = 'LOWER(values_json) LIKE :search';
            $params['search'] = '%' . mb_strtolower($search) . '%';
        }

        $clause = 'WHERE ' . implode(' AND ', $where);

        $countStatement = $this->pdo->prepare("SELECT COUNT(*) FROM web_form_submissions {$clause}");
        $countStatement->execute($params);
        $total = (int) $countStatement->fetchColumn();

        $limit = max(1, min(200, (int) ($filter['limit'] ?? 50)));
        $offset = max(0, (int) ($filter['offset'] ?? 0));

        $statement = $this->pdo->prepare("SELECT * FROM web_form_submissions {$clause} ORDER BY created_at DESC, id DESC LIMIT {$limit} OFFSET {$offset}");
        $statement->execute($params);

        return [
            'items' => array_map(static fn (array $row): WebFormSubmission => WebFormSubmission::fromArray($row), $statement->fetchAll(Connection::FETCH_ASSOC) ?: []),
            'total' => $total,
        ];
    }

    public function findAllByForm(string $formId): array
    {
        $statement = $this->pdo->prepare('SELECT * FROM web_form_submissions WHERE form_id = :form_id ORDER BY created_at ASC, id ASC');
        $statement->execute(['form_id' => $formId]);

        return array_map(static fn (array $row): WebFormSubmission => WebFormSubmission::fromArray($row), $statement->fetchAll(Connection::FETCH_ASSOC) ?: []);
    }

    public function countByForm(string $formId): int
    {
        $statement = $this->pdo->prepare('SELECT COUNT(*) FROM web_form_submissions WHERE form_id = :form_id');
        $statement->execute(['form_id' => $formId]);

        return (int) $statement->fetchColumn();
    }

    public function countsByWorkspace(string $workspaceId): array
    {
        $statement = $this->pdo->prepare('SELECT form_id, COUNT(*) AS total FROM web_form_submissions WHERE workspace_id = :workspace_id GROUP BY form_id');
        $statement->execute(['workspace_id' => $workspaceId]);

        $counts = [];
        foreach ($statement->fetchAll(Connection::FETCH_ASSOC) ?: [] as $row) {
            $counts[(string) $row['form_id']] = (int) $row['total'];
        }

        return $counts;
    }

    public function unreadCountsByWorkspace(string $workspaceId): array
    {
        $statement = $this->pdo->prepare(
            'SELECT form_id, COUNT(*) AS total FROM web_form_submissions WHERE workspace_id = :workspace_id AND status = :status GROUP BY form_id'
        );
        $statement->execute(['workspace_id' => $workspaceId, 'status' => WebFormSubmission::STATUS_NEW]);

        $counts = [];
        foreach ($statement->fetchAll(Connection::FETCH_ASSOC) ?: [] as $row) {
            $counts[(string) $row['form_id']] = (int) $row['total'];
        }

        return $counts;
    }

    public function findRecentDuplicate(string $formId, string $dedupeHash, string $since): ?WebFormSubmission
    {
        $statement = $this->pdo->prepare(
            'SELECT * FROM web_form_submissions WHERE form_id = :form_id AND dedupe_hash = :dedupe_hash AND created_at >= :since ORDER BY created_at DESC LIMIT 1'
        );
        $statement->execute(['form_id' => $formId, 'dedupe_hash' => $dedupeHash, 'since' => $since]);
        $row = $statement->fetch(Connection::FETCH_ASSOC);

        return is_array($row) ? WebFormSubmission::fromArray($row) : null;
    }

    private function require(string $id): WebFormSubmission
    {
        $submission = $this->findById($id);
        if ($submission === null) {
            throw new \RuntimeException("Submission [{$id}] not found.");
        }

        return $submission;
    }

    /** @param array<mixed> $value */
    private function encode(array $value): string
    {
        return json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: '{}';
    }
}
