<?php

declare(strict_types=1);

// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Messages are sent as JSON and escaped where they are shown.

namespace NCanvas\Engine\Services;

use NCanvas\Engine\Exceptions\WebArtifactConflictException;
use NCanvas\Framework\Core\Database\Connection;

/**
 * Where a reusable Component is used.
 *
 * A Component is a dependency, not a document: it is referenced by Pages, Page
 * Templates and by other Components, and a published page revision carries a
 * frozen snapshot of it. Knowing those usages is what makes maintenance safe —
 * deletion is refused with the names that block it, and the Studio can tell an
 * author how far a master change will reach before they make it.
 */
final class WebComponentUsageService
{
    public const REFERENCE_PROP = 'component_id';

    public function __construct(private readonly Connection $pdo)
    {
    }

    /**
     * Every artifact that places the Component, and how: how many instances it
     * holds and which variants those use, plus the website and slug a page
     * belongs to — what the library's usage view groups and lists.
     *
     * @return list<array{type: string, id: string, name: string, status: ?string, website_id: ?string, editable: bool, instances: int, variant_ids: list<string>, website_name: ?string, slug: ?string}>
     */
    public function usages(string $workspaceId, string $componentId): array
    {
        $usages = [];

        $componentSql = 'SELECT id, name, document_json AS payload FROM web_components'
            . ' WHERE workspace_id = :workspace_id AND deleted_at IS NULL';
        foreach ($this->rows($componentSql, $workspaceId) as $row) {
            if ((string) $row['id'] === $componentId) {
                continue;
            }
            $placement = $this->placement($row['payload'], $componentId);
            if ($placement !== null) {
                $usages[] = $this->usage('component', (string) $row['id'], (string) $row['name'], $placement);
            }
        }

        $templateSql = 'SELECT id, name, configuration_json AS payload FROM web_templates'
            . ' WHERE workspace_id = :workspace_id AND deleted_at IS NULL';
        foreach ($this->rows($templateSql, $workspaceId) as $row) {
            $placement = $this->placement($row['payload'], $componentId);
            if ($placement !== null) {
                $usages[] = $this->usage('template', (string) $row['id'], (string) $row['name'], $placement);
            }
        }

        $pageSql = 'SELECT p.id AS id, p.title AS name, p.slug AS slug, p.status AS status, p.website_id AS website_id, w.name AS website_name, d.document_json AS payload'
            . ' FROM web_page_documents d JOIN web_pages p ON p.id = d.page_id'
            . ' JOIN web_websites w ON w.id = p.website_id AND w.deleted_at IS NULL'
            . ' WHERE d.workspace_id = :workspace_id AND p.deleted_at IS NULL';
        $seen = [];
        foreach ($this->rows($pageSql, $workspaceId) as $row) {
            $placement = $this->placement($row['payload'], $componentId);
            if ($placement !== null) {
                $seen[(string) $row['id']] = true;
                $usages[] = $this->usage('page', (string) $row['id'], (string) $row['name'], $placement, $row);
            }
        }

        $revisionSql = 'SELECT p.id AS id, p.title AS name, p.slug AS slug, p.status AS status, p.website_id AS website_id, w.name AS website_name, r.document_json AS payload'
            . ' FROM web_page_document_revisions r JOIN web_pages p ON p.id = r.page_id'
            . ' JOIN web_page_documents d ON d.page_id = r.page_id AND d.published_revision_id = r.id'
            . ' JOIN web_websites w ON w.id = p.website_id AND w.deleted_at IS NULL'
            . ' WHERE r.workspace_id = :workspace_id AND p.deleted_at IS NULL';
        foreach ($this->rows($revisionSql, $workspaceId) as $row) {
            if (isset($seen[(string) $row['id']])) {
                continue;
            }
            $placement = $this->placement($row['payload'], $componentId);
            if ($placement !== null) {
                $usages[] = $this->usage('published_page', (string) $row['id'], (string) $row['name'], $placement, $row);
            }
        }

        return $usages;
    }

    public function isUsed(string $workspaceId, string $componentId): bool
    {
        return $this->usages($workspaceId, $componentId) !== [];
    }

    /** @throws WebArtifactConflictException */
    public function assertDeletable(string $workspaceId, string $componentId): void
    {
        $usages = $this->usages($workspaceId, $componentId);
        if ($usages === []) {
            return;
        }
        throw WebArtifactConflictException::stillUsed('web.errors.component_in_use', $usages);
    }

    /**
     * Usage counts keyed by component id, for the overview list.
     *
     * @param list<string> $componentIds
     * @return array<string, int>
     */
    public function usageCounts(string $workspaceId, array $componentIds): array
    {
        $counts = array_fill_keys($componentIds, 0);
        if ($componentIds === []) {
            return $counts;
        }

        // The same artifacts usages() lists: live components and templates, and
        // each live page of a live website once — by its draft or, when only
        // its published version still has the Component, by that.
        $sources = [
            'SELECT id, document_json AS payload FROM web_components WHERE workspace_id = :workspace_id AND deleted_at IS NULL',
            'SELECT id, configuration_json AS payload FROM web_templates WHERE workspace_id = :workspace_id AND deleted_at IS NULL',
            'SELECT p.id AS id, \'page\' AS kind, d.document_json AS payload'
                . ' FROM web_page_documents d JOIN web_pages p ON p.id = d.page_id'
                . ' JOIN web_websites w ON w.id = p.website_id AND w.deleted_at IS NULL'
                . ' WHERE d.workspace_id = :workspace_id AND p.deleted_at IS NULL',
            'SELECT p.id AS id, \'page\' AS kind, r.document_json AS payload'
                . ' FROM web_page_document_revisions r JOIN web_pages p ON p.id = r.page_id'
                . ' JOIN web_page_documents d ON d.page_id = r.page_id AND d.published_revision_id = r.id'
                . ' JOIN web_websites w ON w.id = p.website_id AND w.deleted_at IS NULL'
                . ' WHERE r.workspace_id = :workspace_id AND p.deleted_at IS NULL',
        ];
        $counted = [];
        foreach ($sources as $sql) {
            foreach ($this->rows($sql, $workspaceId) as $row) {
                $artifact = isset($row['kind']) ? $row['kind'] . ':' . $row['id'] : (string) $row['id'];
                foreach ($this->collectReferences($row['payload']) as $componentId) {
                    if ($componentId === $artifact || !array_key_exists($componentId, $counts) || isset($counted[$artifact][$componentId])) {
                        continue;
                    }
                    $counted[$artifact][$componentId] = true;
                    $counts[$componentId]++;
                }
            }
        }

        return $counts;
    }

    /**
     * @param array{instances: int, variant_ids: list<string>} $placement
     * @param array<string, mixed>|null $page The page row, for a page or published page.
     * @return array{type: string, id: string, name: string, status: ?string, website_id: ?string, editable: bool, instances: int, variant_ids: list<string>, website_name: ?string, slug: ?string}
     */
    private function usage(string $type, string $id, string $name, array $placement, ?array $page = null): array
    {
        $text = static fn (string $key): ?string => isset($page[$key]) && is_scalar($page[$key]) && (string) $page[$key] !== '' ? (string) $page[$key] : null;

        return [
            'type' => $type,
            'id' => $id,
            'name' => $name !== '' ? $name : 'Untitled',
            'status' => $text('status'),
            'website_id' => $text('website_id'),
            'editable' => $type !== 'published_page',
            'instances' => $placement['instances'],
            'variant_ids' => $placement['variant_ids'],
            'website_name' => $text('website_name'),
            'slug' => $text('slug'),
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

    /**
     * How a payload places the Component — its instance count and the variants
     * they use — or null when it does not place it at all.
     *
     * @return array{instances: int, variant_ids: list<string>}|null
     */
    private function placement(mixed $payload, string $componentId): ?array
    {
        $decoded = json_decode((string) $payload, true);
        if (!is_array($decoded)) {
            return null;
        }
        $instances = 0;
        $variants = [];
        $this->walk($decoded, $componentId, $instances, $variants);
        if ($instances === 0) {
            return null;
        }

        return ['instances' => $instances, 'variant_ids' => array_keys($variants)];
    }

    /**
     * @param array<mixed> $node
     * @param array<string, true> $variants
     */
    private function walk(array $node, string $componentId, int &$instances, array &$variants): void
    {
        // A template-derived node keeps the template's original beside it, for
        // comparison; that copy is not a placement of its own.
        unset($node['template_origin']);
        if (($node[self::REFERENCE_PROP] ?? null) === $componentId) {
            $instances++;
            $variant = $node['variant_id'] ?? null;
            $variants[is_string($variant) && $variant !== '' ? $variant : 'default'] = true;
        }
        foreach ($node as $child) {
            if (is_array($child)) {
                $this->walk($child, $componentId, $instances, $variants);
            }
        }
    }

    /** @return list<string> */
    private function collectReferences(mixed $payload): array
    {
        $decoded = json_decode((string) $payload, true);
        if (!is_array($decoded)) {
            return [];
        }
        $found = [];
        $this->collect($decoded, $found);

        return array_values(array_unique($found));
    }

    /**
     * @param array<mixed> $node
     * @param list<string> $found
     */
    private function collect(array $node, array &$found): void
    {
        $reference = $node[self::REFERENCE_PROP] ?? null;
        if (is_string($reference) && $reference !== '') {
            $found[] = $reference;
        }
        foreach ($node as $child) {
            if (is_array($child)) {
                $this->collect($child, $found);
            }
        }
    }
}
