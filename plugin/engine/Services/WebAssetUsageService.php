<?php

declare(strict_types=1);

// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Messages are sent as JSON and escaped where they are shown.

namespace NCanvas\Engine\Services;

use NCanvas\Engine\Exceptions\WebArtifactConflictException;
use NCanvas\Framework\Core\Database\Connection;

/**
 * Where an Asset is used.
 *
 * An asset is referenced by its public path, written into whatever document
 * happens to point at it — a Page, a Page Template, a Component, or a published
 * page revision. Keeping a side table of those references in sync with free-form
 * document JSON is a second source of truth that silently rots; scanning the
 * documents themselves cannot. So usage is derived on demand, the same way
 * Component and Form usage is, and deletion is refused with the names that block
 * it rather than quietly breaking a live page.
 */
final class WebAssetUsageService
{
    public function __construct(private readonly Connection $pdo)
    {
    }

    /**
     * @return list<array{type: string, id: string, name: string, status: ?string, website_id: ?string, editable: bool}>
     */
    public function usages(string $workspaceId, string $assetPath): array
    {
        $needle = $this->needle($assetPath);
        if ($needle === '') {
            return [];
        }

        $usages = [];

        $componentSql = 'SELECT id, name, document_json AS payload FROM web_components'
            . ' WHERE workspace_id = :workspace_id AND deleted_at IS NULL';
        foreach ($this->rows($componentSql, $workspaceId) as $row) {
            if ($this->references($row['payload'], $needle)) {
                $usages[] = $this->usage('component', (string) $row['id'], (string) $row['name']);
            }
        }

        $templateSql = 'SELECT id, name, configuration_json AS payload FROM web_templates'
            . ' WHERE workspace_id = :workspace_id AND deleted_at IS NULL';
        foreach ($this->rows($templateSql, $workspaceId) as $row) {
            if ($this->references($row['payload'], $needle)) {
                $usages[] = $this->usage('template', (string) $row['id'], (string) $row['name']);
            }
        }

        $pageSql = 'SELECT p.id AS id, p.title AS name, p.status AS status, p.website_id AS website_id, d.document_json AS payload'
            . ' FROM web_page_documents d JOIN web_pages p ON p.id = d.page_id'
            . ' JOIN web_websites w ON w.id = p.website_id AND w.deleted_at IS NULL'
            . ' WHERE d.workspace_id = :workspace_id AND p.deleted_at IS NULL';
        $seen = [];
        foreach ($this->rows($pageSql, $workspaceId) as $row) {
            if ($this->references($row['payload'], $needle)) {
                $seen[(string) $row['id']] = true;
                $usages[] = $this->usage('page', (string) $row['id'], (string) $row['name'], (string) $row['status'], (string) $row['website_id']);
            }
        }

        // A published revision is immutable: an asset it points at is still live
        // on the public site even when the draft has moved on.
        $revisionSql = 'SELECT p.id AS id, p.title AS name, p.status AS status, p.website_id AS website_id, r.document_json AS payload'
            . ' FROM web_page_document_revisions r JOIN web_pages p ON p.id = r.page_id'
            . ' JOIN web_page_documents d ON d.page_id = r.page_id AND d.published_revision_id = r.id'
            . ' JOIN web_websites w ON w.id = p.website_id AND w.deleted_at IS NULL'
            . ' WHERE r.workspace_id = :workspace_id AND p.deleted_at IS NULL';
        foreach ($this->rows($revisionSql, $workspaceId) as $row) {
            if (isset($seen[(string) $row['id']]) || !$this->references($row['payload'], $needle)) {
                continue;
            }
            $usages[] = $this->usage('published_page', (string) $row['id'], (string) $row['name'], (string) $row['status'], (string) $row['website_id']);
        }

        // Website-level image fields (logo, favicon, social image) are ordinary
        // asset references too, and deleting behind them breaks every page.
        $websiteSql = 'SELECT id, name, logo_url, favicon_url, seo_meta_json FROM web_websites'
            . ' WHERE workspace_id = :workspace_id AND deleted_at IS NULL';
        foreach ($this->rows($websiteSql, $workspaceId) as $row) {
            $haystack = implode("\n", [
                (string) ($row['logo_url'] ?? ''),
                (string) ($row['favicon_url'] ?? ''),
                (string) ($row['seo_meta_json'] ?? ''),
            ]);
            if (str_contains($haystack, $needle)) {
                $usages[] = $this->usage('website', (string) $row['id'], (string) $row['name'], null, (string) $row['id']);
            }
        }

        return $usages;
    }

    /**
     * Usage counts keyed by asset id, for the library list.
     *
     * @param array<string, string> $pathsByAssetId
     * @return array<string, int>
     */
    public function usageCounts(string $workspaceId, array $pathsByAssetId): array
    {
        $counts = array_fill_keys(array_keys($pathsByAssetId), 0);
        if ($pathsByAssetId === []) {
            return $counts;
        }

        $needles = [];
        foreach ($pathsByAssetId as $assetId => $path) {
            $needle = $this->needle((string) $path);
            if ($needle !== '') {
                $needles[$assetId] = $needle;
            }
        }

        $sources = [
            'SELECT document_json AS payload FROM web_components WHERE workspace_id = :workspace_id AND deleted_at IS NULL',
            'SELECT configuration_json AS payload FROM web_templates WHERE workspace_id = :workspace_id AND deleted_at IS NULL',
            'SELECT d.document_json AS payload FROM web_page_documents d JOIN web_pages p ON p.id = d.page_id AND p.deleted_at IS NULL'
                . ' JOIN web_websites w ON w.id = p.website_id AND w.deleted_at IS NULL WHERE d.workspace_id = :workspace_id',
            "SELECT CONCAT(COALESCE(logo_url, ''), COALESCE(favicon_url, ''), COALESCE(seo_meta_json, '')) AS payload"
                . ' FROM web_websites WHERE workspace_id = :workspace_id AND deleted_at IS NULL',
        ];
        foreach ($sources as $sql) {
            foreach ($this->rows($sql, $workspaceId) as $row) {
                $payload = (string) ($row['payload'] ?? '');
                foreach ($needles as $assetId => $needle) {
                    if (str_contains($payload, $needle)) {
                        $counts[$assetId]++;
                    }
                }
            }
        }

        return $counts;
    }

    /** @throws WebArtifactConflictException */
    public function assertDeletable(string $workspaceId, string $assetPath): void
    {
        $usages = $this->usages($workspaceId, $assetPath);
        if ($usages === []) {
            return;
        }
        throw WebArtifactConflictException::stillUsed('web.errors.asset_in_use', $usages);
    }

    /**
     * The substring that identifies this asset inside a stored document.
     *
     * Stored paths are site-root relative ("/uploads/web/<site>/<file>"), but a
     * document may hold the same file with an origin in front of it. Matching on
     * the path without its leading slash covers both without matching a
     * different file whose name merely ends the same way.
     */
    private function needle(string $assetPath): string
    {
        $path = trim($assetPath);

        return $path === '' ? '' : ltrim($path, '/');
    }

    /**
     * @return array{type: string, id: string, name: string, status: ?string, website_id: ?string, editable: bool}
     */
    private function usage(string $type, string $id, string $name, ?string $status = null, ?string $websiteId = null): array
    {
        return [
            'type' => $type,
            'id' => $id,
            'name' => $name !== '' ? $name : 'Untitled',
            'status' => $status,
            'website_id' => $websiteId,
            'editable' => $type !== 'published_page',
        ];
    }

    /** @return list<array<string, mixed>> */
    private function rows(string $sql, string $workspaceId): array
    {
        try {
            $statement = $this->pdo->prepare($sql);
            $statement->execute(['workspace_id' => $workspaceId]);

            return $statement->fetchAll(Connection::FETCH_ASSOC) ?: [];
        } catch (\NCanvas\Framework\Core\Database\DatabaseException) {
            // A store that does not exist yet simply contributes no usages.
            return [];
        }
    }

    private function references(mixed $payload, string $needle): bool
    {
        return str_contains((string) $payload, $needle);
    }
}
