<?php

declare(strict_types=1);

// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Messages are sent as JSON and escaped where they are shown.

namespace NCanvas\Engine\Repositories;

use NCanvas\Engine\Domain\WebWebsiteTheme;
use NCanvas\Framework\Core\Database\Connection;

final class DatabaseWebWebsiteThemeRepository implements WebWebsiteThemeRepositoryContract
{
    use NormalizesRepositoryTimestamps;

    public function __construct(private readonly Connection $pdo)
    {
    }

    public function create(WebWebsiteTheme $websiteTheme): WebWebsiteTheme
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO web_website_themes
                (id, website_id, workspace_id, theme_id, overrides_json, metadata_json, created_at, updated_at)
             VALUES
                (:id, :website_id, :workspace_id, :theme_id, :overrides_json, :metadata_json, :created_at, :updated_at)'
        );
        $stmt->execute($this->normalizeTimestamps($this->params($websiteTheme)));

        return $this->requireWebsiteTheme($websiteTheme->id);
    }

    public function update(string $id, array $data): WebWebsiteTheme
    {
        $allowed = ['theme_id', 'overrides_json', 'metadata_json'];
        $updates = [];
        $params = ['id' => $id];

        foreach ($allowed as $field) {
            if (!array_key_exists($field, $data)) {
                continue;
            }
            $updates[] = "{$field} = :{$field}";
            $params[$field] = $this->normalizeValue($field, $data[$field]);
        }

        if ($updates !== []) {
            $updates[] = 'updated_at = CURRENT_TIMESTAMP';
            $stmt = $this->pdo->prepare('UPDATE web_website_themes SET ' . implode(', ', $updates) . ' WHERE id = :id');
            $stmt->execute($params);
        }

        return $this->requireWebsiteTheme($id);
    }

    public function delete(string $id): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM web_website_themes WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }

    public function findByWebsite(string $websiteId): ?WebWebsiteTheme
    {
        $stmt = $this->pdo->prepare('SELECT * FROM web_website_themes WHERE website_id = :website_id LIMIT 1');
        $stmt->execute(['website_id' => $websiteId]);
        $row = $stmt->fetch(Connection::FETCH_ASSOC);

        return is_array($row) ? WebWebsiteTheme::fromArray($row) : null;
    }

    public function findByTheme(string $themeId): array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM web_website_themes WHERE theme_id = :theme_id ORDER BY created_at DESC');
        $stmt->execute(['theme_id' => $themeId]);

        return array_map(static fn(array $row): WebWebsiteTheme => WebWebsiteTheme::fromArray($row), $stmt->fetchAll(Connection::FETCH_ASSOC) ?: []);
    }

    private function requireWebsiteTheme(string $id): WebWebsiteTheme
    {
        $websiteTheme = $this->findById($id);
        if ($websiteTheme === null) {
            throw new \RuntimeException("WebWebsiteTheme [{$id}] not found.");
        }

        return $websiteTheme;
    }

    private function findById(string $id): ?WebWebsiteTheme
    {
        $stmt = $this->pdo->prepare('SELECT * FROM web_website_themes WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch(Connection::FETCH_ASSOC);

        return is_array($row) ? WebWebsiteTheme::fromArray($row) : null;
    }

    /**
     * @return array<string, mixed>
     */
    private function params(WebWebsiteTheme $websiteTheme): array
    {
        return [
            'id' => $websiteTheme->id,
            'website_id' => $websiteTheme->websiteId,
            'workspace_id' => $websiteTheme->workspaceId,
            'theme_id' => $websiteTheme->themeId,
            'overrides_json' => json_encode($websiteTheme->overrides, JSON_UNESCAPED_SLASHES) ?: '{}',
            'metadata_json' => json_encode($websiteTheme->metadata, JSON_UNESCAPED_SLASHES) ?: '{}',
            'created_at' => $websiteTheme->createdAt,
            'updated_at' => $websiteTheme->updatedAt,
        ];
    }

    private function normalizeValue(string $field, mixed $value): mixed
    {
        return match ($field) {
            'overrides_json', 'metadata_json' => is_array($value) ? (json_encode($value, JSON_UNESCAPED_SLASHES) ?: '{}') : (string) $value,
            default => $value,
        };
    }
}
