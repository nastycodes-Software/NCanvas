<?php

declare(strict_types=1);

// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Messages are sent as JSON and escaped where they are shown.

namespace NCanvas\Engine\Repositories;

use NCanvas\Engine\Domain\WebForm;
use NCanvas\Engine\Forms\FormAction;
use NCanvas\Framework\Core\Database\Connection;

final class DatabaseWebFormRepository implements WebFormRepositoryContract
{
    use NormalizesRepositoryTimestamps;

    private const COLUMNS = [
        'website_id', 'name', 'identifier', 'description', 'status',
        'schema_json', 'settings_json', 'actions_json',
        'revision', 'published_at', 'metadata_json',
    ];

    public function __construct(private readonly Connection $pdo)
    {
    }

    public function create(WebForm $form): WebForm
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO web_forms
                (id, workspace_id, website_id, name, identifier, description, status, schema_json, settings_json, actions_json,
                 revision, published_at, submission_count, last_submission_at, metadata_json, created_at, updated_at, deleted_at)
             VALUES
                (:id, :workspace_id, :website_id, :name, :identifier, :description, :status, :schema_json, :settings_json, :actions_json,
                 :revision, :published_at, :submission_count, :last_submission_at, :metadata_json, :created_at, :updated_at, :deleted_at)'
        );
        $statement->execute($this->normalizeTimestamps([
            'id' => $form->id,
            'workspace_id' => $form->workspaceId,
            'website_id' => $form->websiteId,
            'name' => $form->name,
            'identifier' => $form->identifier,
            'description' => $form->description,
            'status' => $form->status,
            'schema_json' => $this->encode($form->schema->toArray()),
            'settings_json' => $this->encode($form->settings->toArray()),
            'actions_json' => $this->encode(array_map(static fn (FormAction $action): array => $action->toArray(), $form->actions)),
            'revision' => $form->revision,
            'published_at' => $form->publishedAt,
            'submission_count' => $form->submissionCount,
            'last_submission_at' => $form->lastSubmissionAt,
            'metadata_json' => $this->encode($form->metadata),
            'created_at' => $form->createdAt,
            'updated_at' => $form->updatedAt,
            'deleted_at' => $form->deletedAt,
        ]));

        return $this->require($form->id);
    }

    public function update(string $id, array $data): WebForm
    {
        $updates = [];
        $params = ['id' => $id];
        foreach (self::COLUMNS as $column) {
            if (!array_key_exists($column, $data)) {
                continue;
            }
            $updates[] = "{$column} = :{$column}";
            $params[$column] = $this->normalizeValue($column, $data[$column]);
        }

        if ($updates !== []) {
            $updates[] = 'updated_at = :updated_at';
            $params['updated_at'] = $this->now();
            $statement = $this->pdo->prepare('UPDATE web_forms SET ' . implode(', ', $updates) . ' WHERE id = :id AND deleted_at IS NULL');
            $statement->execute($params);
        }

        return $this->require($id);
    }

    public function delete(string $id): void
    {
        $statement = $this->pdo->prepare('UPDATE web_forms SET deleted_at = :now, updated_at = :now WHERE id = :id AND deleted_at IS NULL');
        $statement->execute(['id' => $id, 'now' => $this->now()]);
    }

    public function findById(string $id): ?WebForm
    {
        $statement = $this->pdo->prepare('SELECT * FROM web_forms WHERE id = :id AND deleted_at IS NULL');
        $statement->execute(['id' => $id]);
        $row = $statement->fetch(Connection::FETCH_ASSOC);

        return is_array($row) ? WebForm::fromArray($row) : null;
    }

    public function findByWorkspace(string $workspaceId): array
    {
        $statement = $this->pdo->prepare('SELECT * FROM web_forms WHERE workspace_id = :workspace_id AND deleted_at IS NULL ORDER BY name ASC');
        $statement->execute(['workspace_id' => $workspaceId]);

        return array_map(static fn (array $row): WebForm => WebForm::fromArray($row), $statement->fetchAll(Connection::FETCH_ASSOC) ?: []);
    }

    public function search(string $workspaceId, string $pattern, int $limit = 10): array
    {
        $statement = $this->pdo->prepare(
            "SELECT * FROM web_forms
             WHERE workspace_id = :workspace_id AND deleted_at IS NULL
               AND (name LIKE :q1 OR identifier LIKE :q2 OR description LIKE :q3)
             ORDER BY name ASC
             LIMIT :limit"
        );
        $statement->bindValue(':workspace_id', $workspaceId, Connection::PARAM_STR);
        $statement->bindValue(':q1', $pattern, Connection::PARAM_STR);
        $statement->bindValue(':q2', $pattern, Connection::PARAM_STR);
        $statement->bindValue(':q3', $pattern, Connection::PARAM_STR);
        $statement->bindValue(':limit', $limit, Connection::PARAM_INT);
        $statement->execute();

        return array_map(static fn (array $row): WebForm => WebForm::fromArray($row), $statement->fetchAll(Connection::FETCH_ASSOC) ?: []);
    }

    public function findByIdentifier(string $workspaceId, string $identifier): ?WebForm
    {
        $statement = $this->pdo->prepare('SELECT * FROM web_forms WHERE workspace_id = :workspace_id AND identifier = :identifier AND deleted_at IS NULL');
        $statement->execute(['workspace_id' => $workspaceId, 'identifier' => $identifier]);
        $row = $statement->fetch(Connection::FETCH_ASSOC);

        return is_array($row) ? WebForm::fromArray($row) : null;
    }

    public function recordSubmission(string $id, string $submittedAt): void
    {
        $statement = $this->pdo->prepare(
            'UPDATE web_forms SET submission_count = submission_count + 1, last_submission_at = :submitted_at WHERE id = :id AND deleted_at IS NULL'
        );
        $statement->execute(['id' => $id, 'submitted_at' => $submittedAt]);
    }

    private function require(string $id): WebForm
    {
        $form = $this->findById($id);
        if ($form === null) {
            throw new \RuntimeException("Form [{$id}] not found.");
        }

        return $form;
    }

    private function normalizeValue(string $column, mixed $value): mixed
    {
        return match ($column) {
            'schema_json', 'settings_json', 'actions_json', 'metadata_json' => is_array($value) ? $this->encode($value) : (string) $value,
            'revision' => (int) $value,
            default => $value,
        };
    }

    /** @param array<mixed> $value */
    private function encode(array $value): string
    {
        return json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: '{}';
    }

    private function now(): string
    {
        return (new \DateTimeImmutable('now', new \DateTimeZone('UTC')))->format(\DateTimeInterface::ATOM);
    }
}
