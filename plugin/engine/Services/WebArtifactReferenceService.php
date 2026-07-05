<?php

declare(strict_types=1);

namespace NCanvas\Engine\Services;

use NCanvas\Framework\Core\Database\Connection;

/**
 * What was built from a Page Template.
 *
 * Creating a Page copies the template's Component sequence onto it, and the
 * Page stores what its author saved. The `template_id` a Page keeps is more
 * than provenance, though: WebDocumentService::inheritTemplate() merges the
 * template's current nodes into the Page on every read for editing, preview
 * and publication (see Document\TemplateInheritance) — as long as the
 * template exists and belongs to the Page's workspace. A template edit
 * therefore reaches every Page that still inherits; what a Page changed
 * itself stays the Page's.
 *
 * Deleting a template ends that relationship without touching the Pages:
 * each keeps the nodes it stored and follows nothing any more. That is why
 * this service reports usages — so the Builder can say how far a change or a
 * deletion reaches — instead of forbidding deletion the way a live Component
 * dependency does. Moving a website into another workspace moves or copies
 * the templates its pages use, so the relationship survives the move.
 */
final class WebArtifactReferenceService
{
    public function __construct(private readonly Connection $pdo)
    {
    }

    /**
     * Artifacts that were created from this template.
     *
     * @return list<array{type: string, id: string, name: string, status: ?string, website_id: ?string, website_name: ?string, slug: ?string}>
     */
    public function templateProvenance(string $workspaceId, string $templateId): array
    {
        $usages = [];

        // Only pages of a live website: a deleted website's pages are gone for
        // the author even though their rows remain.
        $sql = 'SELECT p.id, p.title AS name, p.slug, p.status, p.website_id, w.name AS website_name FROM web_pages p'
            . ' JOIN web_websites w ON w.id = p.website_id AND w.deleted_at IS NULL'
            . ' WHERE p.workspace_id = :workspace_id AND p.template_id = :artifact_id AND p.deleted_at IS NULL'
            . ' ORDER BY p.title';
        foreach ($this->rows($sql, $workspaceId, $templateId) as $row) {
            $usages[] = [
                'type' => 'page',
                'id' => (string) $row['id'],
                'name' => (string) $row['name'],
                'status' => (string) $row['status'],
                'website_id' => (string) $row['website_id'],
                'website_name' => (string) $row['website_name'],
                'slug' => (string) $row['slug'],
            ];
        }

        // Websites can no longer be created from a template — WebsiteService
        // refuses it outright, Components are the one reuse mechanism — but
        // rows predating that rule still carry the pointer, and they deserve
        // the same "your content is safe" answer as everything else.
        $sql = 'SELECT id, name, status FROM web_websites'
            . ' WHERE workspace_id = :workspace_id AND template_id = :artifact_id AND deleted_at IS NULL'
            . ' ORDER BY name';
        foreach ($this->rows($sql, $workspaceId, $templateId) as $row) {
            $usages[] = [
                'type' => 'website',
                'id' => (string) $row['id'],
                'name' => (string) $row['name'],
                'status' => (string) $row['status'],
                'website_id' => (string) $row['id'],
                'website_name' => (string) $row['name'],
                'slug' => null,
            ];
        }

        return $usages;
    }

    /**
     * How much was started from each template in one pass, for the overview.
     *
     * @return array<string, int>
     */
    public function templateProvenanceCounts(string $workspaceId): array
    {
        $counts = [];
        // The same rows templateProvenance() lists: pages only on a live website.
        $queries = [
            'SELECT p.template_id, COUNT(*) AS total FROM web_pages p'
                . ' JOIN web_websites w ON w.id = p.website_id AND w.deleted_at IS NULL'
                . ' WHERE p.workspace_id = :workspace_id AND p.template_id IS NOT NULL AND p.deleted_at IS NULL'
                . ' GROUP BY p.template_id',
            'SELECT template_id, COUNT(*) AS total FROM web_websites'
                . ' WHERE workspace_id = :workspace_id AND template_id IS NOT NULL AND deleted_at IS NULL'
                . ' GROUP BY template_id',
        ];
        foreach ($queries as $sql) {
            $statement = $this->pdo->prepare($sql);
            $statement->execute(['workspace_id' => $workspaceId]);
            foreach ($statement->fetchAll(Connection::FETCH_ASSOC) ?: [] as $row) {
                $templateId = (string) $row['template_id'];
                $counts[$templateId] = ($counts[$templateId] ?? 0) + (int) $row['total'];
            }
        }

        return $counts;
    }

    /**
     * Forget a deleted template without touching what was built from it.
     *
     * The copies keep their content; only the "created from" note goes away.
     */
    public function clearTemplateProvenance(string $workspaceId, string $templateId): void
    {
        foreach (['web_pages', 'web_websites'] as $table) {
            $statement = $this->pdo->prepare("UPDATE {$table} SET template_id = NULL WHERE workspace_id = :workspace_id AND template_id = :artifact_id");
            $statement->execute(['workspace_id' => $workspaceId, 'artifact_id' => $templateId]);
        }
    }

    /** @return list<array<string, mixed>> */
    private function rows(string $sql, string $workspaceId, string $artifactId): array
    {
        $statement = $this->pdo->prepare($sql);
        $statement->execute(['workspace_id' => $workspaceId, 'artifact_id' => $artifactId]);

        return $statement->fetchAll(Connection::FETCH_ASSOC) ?: [];
    }
}
