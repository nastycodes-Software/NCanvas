<?php

declare(strict_types=1);

// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Messages are sent as JSON and escaped where they are shown.

namespace NCanvas\Engine\Services;

use NCanvas\Engine\Exceptions\WebArtifactConflictException;
use NCanvas\Framework\Core\Database\Connection;

/**
 * Where a managed form is used.
 *
 * A form is referenced by a `form` element inside a Component definition — the
 * only composition path a page has — but detached instances and published page
 * revisions can also carry the reference, so all four artifact stores are
 * inspected. Knowing the usages is what makes destructive edits safe: deleting a
 * referenced form is refused, and the Studio can warn before a schema change
 * reaches live pages.
 */
final class WebFormUsageService
{
    public const REFERENCE_PROP = 'form_id';

    public function __construct(private readonly Connection $pdo)
    {
    }

    /**
     * @return list<array{type: string, id: string, name: string, status: ?string, website_id: ?string, editable: bool}>
     */
    public function usages(string $workspaceId, string $formId): array
    {
        $usages = [];

        foreach ($this->rows('SELECT id, name, document_json AS payload FROM web_components WHERE workspace_id = :workspace_id AND deleted_at IS NULL', $workspaceId) as $row) {
            if ($this->references($row['payload'], $formId)) {
                $usages[] = ['type' => 'component', 'id' => (string) $row['id'], 'name' => (string) $row['name'], 'status' => null, 'website_id' => null, 'editable' => true];
            }
        }

        foreach ($this->rows('SELECT id, name, configuration_json AS payload FROM web_templates WHERE workspace_id = :workspace_id AND deleted_at IS NULL', $workspaceId) as $row) {
            if ($this->references($row['payload'], $formId)) {
                $usages[] = ['type' => 'template', 'id' => (string) $row['id'], 'name' => (string) $row['name'], 'status' => null, 'website_id' => null, 'editable' => true];
            }
        }

        $pageSql = 'SELECT p.id AS id, p.title AS name, p.status AS status, p.website_id AS website_id, d.document_json AS payload'
            . ' FROM web_page_documents d JOIN web_pages p ON p.id = d.page_id'
            . ' JOIN web_websites w ON w.id = p.website_id AND w.deleted_at IS NULL'
            . ' WHERE d.workspace_id = :workspace_id AND p.deleted_at IS NULL';
        foreach ($this->rows($pageSql, $workspaceId) as $row) {
            if ($this->references($row['payload'], $formId)) {
                $usages[] = [
                    'type' => 'page',
                    'id' => (string) $row['id'],
                    'name' => (string) $row['name'],
                    'status' => (string) $row['status'],
                    'website_id' => (string) $row['website_id'],
                    'editable' => true,
                ];
            }
        }

        $revisionSql = 'SELECT p.id AS id, p.title AS name, p.status AS status, p.website_id AS website_id, r.document_json AS payload'
            . ' FROM web_page_document_revisions r JOIN web_pages p ON p.id = r.page_id'
            . ' JOIN web_page_documents d ON d.page_id = r.page_id AND d.published_revision_id = r.id'
            . ' JOIN web_websites w ON w.id = p.website_id AND w.deleted_at IS NULL'
            . ' WHERE r.workspace_id = :workspace_id AND p.deleted_at IS NULL';
        $seen = [];
        foreach ($usages as $usage) {
            if ($usage['type'] === 'page') {
                $seen[$usage['id']] = true;
            }
        }
        foreach ($this->rows($revisionSql, $workspaceId) as $row) {
            if (isset($seen[(string) $row['id']]) || !$this->references($row['payload'], $formId)) {
                continue;
            }
            $usages[] = [
                'type' => 'published_page',
                'id' => (string) $row['id'],
                'name' => (string) $row['name'],
                'status' => (string) $row['status'],
                'website_id' => (string) $row['website_id'],
                'editable' => true,
            ];
        }

        return $usages;
    }

    /**
     * Every form a document names, wherever in it: a `form` element, a
     * translation of one (`$i18n`), the slot content of a Component instance.
     *
     * @param array<mixed> $document
     * @return list<string>
     */
    public static function referencedIn(array $document): array
    {
        $found = [];
        $walk = static function (array $node) use (&$walk, &$found): void {
            $reference = $node[self::REFERENCE_PROP] ?? null;
            if (is_string($reference) && $reference !== '') {
                $found[$reference] = true;
            }
            foreach ($node as $child) {
                if (is_array($child)) {
                    $walk($child);
                }
            }
        };
        $walk($document);

        return array_keys($found);
    }

    /**
     * The workspace's websites a form can belong to.
     *
     * @return array<string, true> by website id
     */
    public function websiteIds(string $workspaceId): array
    {
        $ids = [];
        foreach ($this->rows('SELECT id FROM web_websites WHERE workspace_id = :workspace_id AND deleted_at IS NULL', $workspaceId) as $row) {
            $ids[(string) $row['id']] = true;
        }

        return $ids;
    }

    public function isUsed(string $workspaceId, string $formId): bool
    {
        return $this->usages($workspaceId, $formId) !== [];
    }

    /** @throws WebArtifactConflictException */
    public function assertDeletable(string $workspaceId, string $formId): void
    {
        $usages = $this->usages($workspaceId, $formId);
        if ($usages === []) {
            return;
        }
        throw WebArtifactConflictException::stillUsed('web.errors.form_in_use', $usages);
    }

    /**
     * @return array<string, int> usage counts keyed by form id, for overview lists
     * @param list<string> $formIds
     */
    public function usageCounts(string $workspaceId, array $formIds): array
    {
        $counts = array_fill_keys($formIds, 0);
        if ($formIds === []) {
            return $counts;
        }

        $sources = [
            'SELECT document_json AS payload FROM web_components WHERE workspace_id = :workspace_id AND deleted_at IS NULL',
            'SELECT configuration_json AS payload FROM web_templates WHERE workspace_id = :workspace_id AND deleted_at IS NULL',
            'SELECT d.document_json AS payload FROM web_page_documents d JOIN web_pages p ON p.id = d.page_id AND p.deleted_at IS NULL'
                . ' JOIN web_websites w ON w.id = p.website_id AND w.deleted_at IS NULL WHERE d.workspace_id = :workspace_id',
        ];
        foreach ($sources as $sql) {
            foreach ($this->rows($sql, $workspaceId) as $row) {
                foreach ($this->collectReferences($row['payload']) as $formId) {
                    if (array_key_exists($formId, $counts)) {
                        $counts[$formId]++;
                    }
                }
            }
        }

        return $counts;
    }

    /**
     * @return list<array<string, mixed>>
     */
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

    private function references(mixed $payload, string $formId): bool
    {
        $decoded = json_decode((string) $payload, true);

        return is_array($decoded) && $this->walk($decoded, $formId);
    }

    /** @param array<mixed> $node */
    private function walk(array $node, string $formId): bool
    {
        if (($node[self::REFERENCE_PROP] ?? null) === $formId) {
            return true;
        }
        foreach ($node as $child) {
            if (is_array($child) && $this->walk($child, $formId)) {
                return true;
            }
        }

        return false;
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
