<?php

declare(strict_types=1);

namespace NCanvas\Engine\Services;

use NCanvas\Framework\Core\Database\Connection;

/**
 * Which templates, components and forms of the workspace one website uses.
 *
 * Templates, components and forms are workspace artifacts any website may
 * use; a website's own Templates, Components and Forms screens show the ones
 * it actually uses, so this follows what it is built from:
 *
 *   website default template + every live page's template   → templates
 *   page drafts, published page revisions, those templates   → components, forms
 *   the components found, and the components inside them     → more components, forms
 *
 * The same references the usage views read (`component_id`, `form_id`
 * anywhere in a document), so "used here" and "used by" never disagree.
 */
final class WebsiteLibraryService
{
    public function __construct(private readonly Connection $pdo)
    {
    }

    /** @return array{template_ids: list<string>, component_ids: list<string>, form_ids: list<string>} */
    public function usedBy(string $workspaceId, string $websiteId): array
    {
        $templates = [];
        $components = [];
        $forms = [];

        foreach ($this->rows('SELECT template_id FROM web_websites WHERE id = :website_id AND workspace_id = :workspace_id', $workspaceId, $websiteId) as $row) {
            $this->add($templates, $row['template_id'] ?? null);
        }
        foreach ($this->rows('SELECT template_id FROM web_pages WHERE website_id = :website_id AND workspace_id = :workspace_id AND deleted_at IS NULL', $workspaceId, $websiteId) as $row) {
            $this->add($templates, $row['template_id'] ?? null);
        }

        $pageSources = [
            'SELECT d.document_json AS payload FROM web_page_documents d JOIN web_pages p ON p.id = d.page_id'
                . ' WHERE p.website_id = :website_id AND d.workspace_id = :workspace_id AND p.deleted_at IS NULL',
            'SELECT r.document_json AS payload FROM web_page_document_revisions r JOIN web_pages p ON p.id = r.page_id'
                . ' JOIN web_page_documents d ON d.page_id = r.page_id AND d.published_revision_id = r.id'
                . ' WHERE p.website_id = :website_id AND r.workspace_id = :workspace_id AND p.deleted_at IS NULL',
        ];
        foreach ($pageSources as $sql) {
            foreach ($this->rows($sql, $workspaceId, $websiteId) as $row) {
                $this->collect($row['payload'] ?? null, $components, $forms);
            }
        }

        if ($templates !== []) {
            foreach ($this->rows('SELECT id, configuration_json AS payload FROM web_templates WHERE workspace_id = :workspace_id AND deleted_at IS NULL', $workspaceId) as $row) {
                if (isset($templates[(string) $row['id']])) {
                    $this->collect($row['payload'] ?? null, $components, $forms);
                }
            }
        }

        // Components place other components: follow them until nothing new turns up.
        $documents = [];
        foreach ($this->rows('SELECT id, document_json AS payload FROM web_components WHERE workspace_id = :workspace_id AND deleted_at IS NULL', $workspaceId) as $row) {
            $documents[(string) $row['id']] = $row['payload'] ?? null;
        }
        $done = [];
        do {
            $open = array_diff_key($components, $done);
            foreach (array_keys($open) as $componentId) {
                $done[$componentId] = true;
                if (array_key_exists($componentId, $documents)) {
                    $this->collect($documents[$componentId], $components, $forms);
                }
            }
        } while ($open !== []);

        // Only what still exists in the workspace: a reference to a deleted
        // component or form is not something the screen can show.
        $components = array_intersect_key($components, $documents);
        $forms = array_intersect_key($forms, array_flip($this->ids('SELECT id FROM web_forms WHERE workspace_id = :workspace_id AND deleted_at IS NULL', $workspaceId)));
        $templates = array_intersect_key($templates, array_flip($this->ids('SELECT id FROM web_templates WHERE workspace_id = :workspace_id AND deleted_at IS NULL', $workspaceId)));

        return [
            'template_ids' => $this->sorted($templates),
            'component_ids' => $this->sorted($components),
            'form_ids' => $this->sorted($forms),
        ];
    }

    /**
     * @param array<string, true> $components
     * @param array<string, true> $forms
     */
    private function collect(mixed $payload, array &$components, array &$forms): void
    {
        $decoded = is_string($payload) ? json_decode($payload, true) : null;
        if (!is_array($decoded)) {
            return;
        }
        $walk = function (array $node) use (&$walk, &$components, &$forms): void {
            $this->add($components, $node[WebComponentUsageService::REFERENCE_PROP] ?? null);
            $this->add($forms, $node[WebFormUsageService::REFERENCE_PROP] ?? null);
            foreach ($node as $child) {
                if (is_array($child)) {
                    $walk($child);
                }
            }
        };
        $walk($decoded);
    }

    /** @param array<string, true> $set */
    private function add(array &$set, mixed $id): void
    {
        if (is_string($id) && $id !== '') {
            $set[$id] = true;
        }
    }

    /**
     * @param array<string, true> $set
     * @return list<string>
     */
    private function sorted(array $set): array
    {
        $ids = array_map('strval', array_keys($set));
        sort($ids);

        return $ids;
    }

    /** @return list<string> */
    private function ids(string $sql, string $workspaceId): array
    {
        return array_map(static fn (array $row): string => (string) $row['id'], $this->rows($sql, $workspaceId));
    }

    /** @return list<array<string, mixed>> */
    private function rows(string $sql, string $workspaceId, ?string $websiteId = null): array
    {
        $params = ['workspace_id' => $workspaceId];
        if ($websiteId !== null) {
            $params['website_id'] = $websiteId;
        }
        try {
            $statement = $this->pdo->prepare($sql);
            $statement->execute($params);

            return $statement->fetchAll(Connection::FETCH_ASSOC) ?: [];
        } catch (\NCanvas\Framework\Core\Database\DatabaseException) {
            // A store that does not exist yet simply contributes nothing.
            return [];
        }
    }
}
