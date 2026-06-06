<?php

declare(strict_types=1);

namespace NCanvas\Engine\Repositories;

use NCanvas\Engine\Domain\WebWebsiteCreation;
use NCanvas\Framework\Core\Database\Connection;

/**
 * Wizard drafts and creation records in `web_website_creations`.
 */
final class DatabaseWebWebsiteCreationRepository
{
    public function __construct(private readonly Connection $pdo)
    {
    }

    public function create(WebWebsiteCreation $creation): WebWebsiteCreation
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO web_website_creations (id, workspace_id, user_id, status, name, blueprint_id, blueprint_version, brief_json, plan_json, result_json, website_id, completed_at, created_at, updated_at)
             VALUES (:id, :workspace_id, :user_id, :status, :name, :blueprint_id, :blueprint_version, :brief_json, :plan_json, :result_json, :website_id, :completed_at, :created_at, :updated_at)'
        );
        $statement->execute([
            'id' => $creation->id,
            'workspace_id' => $creation->workspaceId,
            'user_id' => $creation->userId,
            'status' => $creation->status,
            'name' => $creation->name,
            'blueprint_id' => $creation->blueprintId,
            'blueprint_version' => $creation->blueprintVersion,
            'brief_json' => self::json($creation->brief) ?? '{}',
            'plan_json' => self::json($creation->plan),
            'result_json' => self::json($creation->result),
            'website_id' => $creation->websiteId,
            'completed_at' => $creation->completedAt,
            'created_at' => $creation->createdAt,
            'updated_at' => $creation->updatedAt ?? $creation->createdAt,
        ]);

        return $this->find($creation->id) ?? throw new \RuntimeException('The website creation was not stored.');
    }

    /** @param array<string, mixed> $changes column => value; arrays are stored as JSON */
    public function update(string $id, array $changes): WebWebsiteCreation
    {
        $allowed = ['status', 'name', 'blueprint_id', 'blueprint_version', 'brief_json', 'plan_json', 'result_json', 'website_id', 'completed_at'];
        $sets = [];
        $params = ['id' => $id, 'updated_at' => gmdate(DATE_ATOM)];
        foreach ($changes as $column => $value) {
            if (!in_array($column, $allowed, true)) {
                continue;
            }
            $sets[] = $column . ' = :' . $column;
            $params[$column] = is_array($value) ? self::json($value) : $value;
        }
        $sets[] = 'updated_at = :updated_at';
        $this->pdo->prepare('UPDATE web_website_creations SET ' . implode(', ', $sets) . ' WHERE id = :id')->execute($params);

        return $this->find($id) ?? throw new \RuntimeException('The website creation does not exist.');
    }

    /**
     * Take a draft for creation, in one statement, so two requests cannot
     * both create a website from it. A claim older than `$staleBefore` is
     * taken over: the request that held it did not finish.
     */
    public function claim(string $id, string $staleBefore): bool
    {
        $statement = $this->pdo->prepare(
            'UPDATE web_website_creations SET status = :claimed, updated_at = :now'
            . ' WHERE id = :id AND (status IN (:draft, :failed) OR (status = :creating AND updated_at < :stale))'
        );
        $statement->execute([
            'claimed' => WebWebsiteCreation::CREATING,
            'now' => gmdate(DATE_ATOM),
            'id' => $id,
            'draft' => WebWebsiteCreation::DRAFT,
            'failed' => WebWebsiteCreation::FAILED,
            'creating' => WebWebsiteCreation::CREATING,
            'stale' => $staleBefore,
        ]);

        return $statement->rowCount() === 1;
    }

    public function find(string $id): ?WebWebsiteCreation
    {
        $statement = $this->pdo->prepare('SELECT * FROM web_website_creations WHERE id = :id');
        $statement->execute(['id' => $id]);
        $row = $statement->fetch(Connection::FETCH_ASSOC);

        return is_array($row) ? WebWebsiteCreation::fromArray($row) : null;
    }

    /**
     * @param string|list<string>|null $status one status, any of several, or all
     * @return list<WebWebsiteCreation> newest first
     */
    public function findByWorkspace(string $workspaceId, string|array|null $status = null, int $limit = 50): array
    {
        $statuses = $status === null ? [] : array_values(array_unique(array_map('strval', (array) $status)));
        $params = ['workspace_id' => $workspaceId];
        $placeholders = [];
        foreach ($statuses as $i => $value) {
            $placeholders[] = ':status' . $i;
            $params['status' . $i] = $value;
        }
        $sql = 'SELECT * FROM web_website_creations WHERE workspace_id = :workspace_id'
            . ($placeholders !== [] ? ' AND status IN (' . implode(', ', $placeholders) . ')' : '')
            . ' ORDER BY updated_at DESC, created_at DESC LIMIT ' . max(1, min(200, $limit));
        $statement = $this->pdo->prepare($sql);
        $statement->execute($params);

        return array_map(static fn (array $row): WebWebsiteCreation => WebWebsiteCreation::fromArray($row), $statement->fetchAll(Connection::FETCH_ASSOC));
    }

    public function findByWebsite(string $websiteId): ?WebWebsiteCreation
    {
        $statement = $this->pdo->prepare('SELECT * FROM web_website_creations WHERE website_id = :website_id ORDER BY created_at DESC LIMIT 1');
        $statement->execute(['website_id' => $websiteId]);
        $row = $statement->fetch(Connection::FETCH_ASSOC);

        return is_array($row) ? WebWebsiteCreation::fromArray($row) : null;
    }

    public function delete(string $id): void
    {
        $this->pdo->prepare('DELETE FROM web_website_creations WHERE id = :id')->execute(['id' => $id]);
    }

    /** @param array<string, mixed>|null $value */
    private static function json(?array $value): ?string
    {
        if ($value === null) {
            return null;
        }

        return json_encode($value === [] ? new \stdClass() : $value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }
}
