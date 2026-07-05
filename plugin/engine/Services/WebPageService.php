<?php

declare(strict_types=1);

// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Messages are sent as JSON and escaped where they are shown.

namespace NCanvas\Engine\Services;

use NCanvas\Engine\Document\DocumentCloner;
use NCanvas\Engine\Document\PageDocument;
use NCanvas\Engine\Domain\WebPage;
use NCanvas\Engine\Repositories\WebPageDocumentRepositoryContract;
use NCanvas\Engine\Repositories\WebPageRepositoryContract;
use NCanvas\Engine\Repositories\WebsiteRepositoryContract;
use NCanvas\Engine\Repositories\WebThemeRepositoryContract;
use NCanvas\Engine\Support\IdGenerator;
use NCanvas\Framework\Core\Database\Connection;
use NCanvas\Framework\Core\Events\BuildsEventPayloads;
use NCanvas\Framework\Core\Events\EventBusContract;
use NCanvas\Framework\Core\Events\EventContext;
use NCanvas\Framework\Http\UserFacingException;
use NCanvas\Framework\Workspace\WorkspaceContextService;

final class WebPageService
{
    use BuildsEventPayloads;

    public function __construct(
        private readonly WebPageRepositoryContract $pages,
        private readonly WebsiteRepositoryContract $websites,
        private readonly WebPermissionService $permissions,
        private readonly IdGenerator $ids,
        private readonly ?EventBusContract $eventBus = null,
        private readonly ?WorkspaceContextService $workspaceContext = null,
        private readonly ?WebTemplateService $templates = null,
        private readonly ?WebPageDocumentRepositoryContract $documents = null,
        private readonly ?Connection $pdo = null,
        private readonly ?WebThemeRepositoryContract $themes = null,
    ) {
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listPages(string $workspaceId, string $websiteId): array
    {
        $this->permissions->requireWebsite($workspaceId, $websiteId, 'web.pages.view');
        return array_map(static fn(WebPage $page): array => $page->toArray(), $this->pages->findByWebsite($websiteId));
    }

    public function getPage(string $workspaceId, string $websiteId, string $pageId): WebPage
    {
        return $this->permissions->requirePage($workspaceId, $websiteId, $pageId, 'web.pages.view');
    }

    /**
     * @param array<string, mixed> $payload
     */
    public function createPage(string $workspaceId, string $websiteId, array $payload, ?EventContext $context = null): WebPage
    {
        if ($this->pdo === null || $this->pdo->inTransaction()) {
            return $this->createPageRecord($workspaceId, $websiteId, $payload, $context);
        }

        $this->pdo->beginTransaction();
        try {
            $page = $this->createPageRecord($workspaceId, $websiteId, $payload, $context);
            $this->pdo->commit();

            return $page;
        } catch (\Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    /** @param array<string, mixed> $payload */
    private function createPageRecord(string $workspaceId, string $websiteId, array $payload, ?EventContext $context): WebPage
    {
        $this->permissions->requireWebsite($workspaceId, $websiteId, 'web.pages.create');
        $now = $this->now();
        $title = $this->requiredString($payload['title'] ?? '', 'web.errors.page_title_required');
        $slug = isset($payload['slug']) && $payload['slug'] !== ''
            ? sanitize_title($payload['slug'])
            : sanitize_title($title);

        $parentId = $this->nullableString($payload['parent_id'] ?? null);
        $this->assertValidParent($workspaceId, $websiteId, $parentId);
        $path = $this->buildPath($parentId, $slug);
        $position = $this->pages->maxPosition($websiteId, $parentId) + 1;

        // A Page Template is the parent of the Page's surrounding nodes. Its
        // Component sequence is copied onto the Page here with each node's
        // origin recorded, and from then on the Page keeps inheriting: a later
        // change to the template reaches the Page, while values the Page edits
        // itself stay the Page's (see Document\TemplateInheritance). Only the
        // template's Theme is a one-time copy; `template_id` names the parent.
        $templateId = $this->nullableString($payload['template_id'] ?? null);
        $document = null;
        $themeId = $this->themeId($workspaceId, $payload['theme_id'] ?? null);
        if ($templateId !== null) {
            if ($this->templates === null || $this->documents === null) {
                throw new \RuntimeException('Page template instantiation is not configured.');
            }
            $template = $this->templates->findTemplate($workspaceId, $templateId);
            if ($template === null) {
                throw UserFacingException::invalid('web.errors.template_not_found', ['id' => $templateId], 'WEB_TEMPLATE_NOT_FOUND');
            }
            $document = $this->templates->cloneDocumentForInstantiation($workspaceId, $template->id);
            $templateId = $template->id;
            $themeId ??= $template->themeId;
        }

        $page = new WebPage(
            id: $this->ids->generate('page'),
            websiteId: $websiteId,
            workspaceId: $workspaceId,
            parentId: $parentId,
            title: $title,
            slug: $slug,
            path: $path,
            description: $this->nullableString($payload['description'] ?? null),
            templateId: $templateId,
            themeId: $themeId,
            status: 'draft',
            position: (int) ($payload['position'] ?? $position),
            seoTitle: $this->nullableString($payload['seo_title'] ?? null),
            seoDescription: $this->nullableString($payload['seo_description'] ?? null),
            seoMeta: is_array($payload['seo_meta'] ?? null) ? $payload['seo_meta'] : [],
            routingMeta: is_array($payload['routing_meta'] ?? null) ? $payload['routing_meta'] : [],
            publishedAt: null,
            metadata: is_array($payload['metadata'] ?? null) ? $payload['metadata'] : [],
            createdAt: $now,
            updatedAt: $now,
        );

        $created = $this->pages->create($page);
        if ($document !== null) {
            $this->documents->upsertForPage($created->id, $websiteId, $workspaceId, $document->toArray(), 1);
        }
        $this->emit('web.page.created', ['page' => $created->toArray()], $context, $created->id, 'page');

        return $created;
    }

    /**
     * @param array<string, mixed> $payload
     */
    public function updatePage(string $workspaceId, string $websiteId, string $pageId, array $payload, ?EventContext $context = null): WebPage
    {
        $page = $this->permissions->requirePage($workspaceId, $websiteId, $pageId, 'web.pages.update');
        $ownsTransaction = $this->pdo !== null && !$this->pdo->inTransaction();
        if ($ownsTransaction) $this->pdo->beginTransaction();

        try {
        $updates = [];

        // `template_id` records where this Page came from. Re-pointing it would
        // claim a history the Page does not have — and would change nothing
        // about its content, because instantiation copies. Creating a Page is
        // the only moment a template applies.
        if (array_key_exists('template_id', $payload)
            && $this->nullableString($payload['template_id']) !== $page->templateId) {
            throw UserFacingException::invalid('web.errors.page_template_fixed');
        }
        foreach (['title', 'slug', 'description', 'parent_id'] as $field) {
            if (array_key_exists($field, $payload)) {
                $updates[$field] = $payload[$field];
            }
        }
        if (array_key_exists('theme_id', $payload)) {
            $updates['theme_id'] = $this->themeId($workspaceId, $payload['theme_id']);
        }

        if (array_key_exists('position', $payload)) {
            $updates['position'] = (int) $payload['position'];
        }

        if (array_key_exists('seo_meta', $payload) && is_array($payload['seo_meta'])) {
            $updates['seo_meta_json'] = $payload['seo_meta'];
        }

        if (array_key_exists('routing_meta', $payload) && is_array($payload['routing_meta'])) {
            $updates['routing_meta_json'] = $payload['routing_meta'];
        }

        if (array_key_exists('metadata', $payload) && is_array($payload['metadata'])) {
            $updates['metadata_json'] = $payload['metadata'];
        }

        if (array_key_exists('seo_title', $payload)) {
            $updates['seo_title'] = $payload['seo_title'];
        }

        if (array_key_exists('seo_description', $payload)) {
            $updates['seo_description'] = $payload['seo_description'];
        }

        // `path` is the hierarchy written out: parent path + slug, kept in step
        // for every descendant below. Accepting one from a caller would let a
        // page claim a URL its position does not give it, until the next slug or
        // parent change silently took it back.
        if (array_key_exists('path', $payload)) {
            throw UserFacingException::invalid('web.errors.page_path_derived');
        }

        $parentId = array_key_exists('parent_id', $payload) ? $this->nullableString($payload['parent_id']) : $page->parentId;
        $slug = array_key_exists('slug', $payload)
            ? sanitize_title((string) $payload['slug'])
            : $page->slug;
        if (array_key_exists('parent_id', $payload)) {
            $this->assertValidParent($workspaceId, $websiteId, $parentId, $pageId);
            $updates['parent_id'] = $parentId;
        }
        if (array_key_exists('slug', $payload)) {
            $updates['slug'] = $slug;
        }
        if (array_key_exists('parent_id', $payload) || array_key_exists('slug', $payload)) {
            $updates['path'] = $this->buildPath($parentId, $slug);
        }

        $updated = $this->pages->update($pageId, $updates);
        if ($updated->path !== $page->path) {
            $this->updateDescendantPaths($updated);
        }
        if ($ownsTransaction) $this->pdo?->commit();
        } catch (\Throwable $e) {
            if ($ownsTransaction && $this->pdo?->inTransaction()) $this->pdo->rollBack();
            throw $e;
        }
        $this->emit('web.page.updated', ['page' => $updated->toArray()], $context, $pageId, 'page', array_keys($updates));

        return $updated;
    }

    /**
     * Copy a page, its document and its settings into a new draft.
     *
     * The copy is always a draft and always gets its own slug, so duplicating
     * can never overwrite an address that is already live. Only the page's own
     * document is copied — children stay with the original, because a copied
     * subtree would silently claim a whole branch of the site's addresses.
     */
    public function duplicatePage(string $workspaceId, string $websiteId, string $pageId, ?EventContext $context = null): WebPage
    {
        $this->permissions->requireWebsite($workspaceId, $websiteId, 'web.pages.create');
        $source = $this->permissions->requirePage($workspaceId, $websiteId, $pageId, 'web.pages.view');

        $now = $this->now();
        $slug = $this->availableSlug($websiteId, $source->parentId, $source->slug);
        $duplicate = new WebPage(
            id: $this->ids->generate('page'),
            websiteId: $websiteId,
            workspaceId: $workspaceId,
            parentId: $source->parentId,
            title: $source->title . ' (copy)',
            slug: $slug,
            path: $this->buildPath($source->parentId, $slug),
            description: $source->description,
            templateId: $source->templateId,
            themeId: $source->themeId,
            status: 'draft',
            position: $this->pages->maxPosition($websiteId, $source->parentId) + 1,
            seoTitle: $source->seoTitle,
            seoDescription: $source->seoDescription,
            seoMeta: $source->seoMeta,
            routingMeta: $source->routingMeta,
            publishedAt: null,
            metadata: $source->metadata,
            createdAt: $now,
            updatedAt: $now,
        );

        $created = $this->pages->create($duplicate);

        $sourceDocument = $this->documents?->findByPage($pageId);
        if (is_array($sourceDocument['document'] ?? null)) {
            // Node ids are regenerated: two pages must never share them, or an
            // editor operation on one would address a node in the other.
            $document = (new DocumentCloner($this->ids))->clone(PageDocument::fromArray($sourceDocument['document']));
            $this->documents?->upsertForPage($created->id, $websiteId, $workspaceId, $document->toArray(), 1);
        }

        $this->emit('web.page.created', ['page' => $created->toArray(), 'duplicated_from' => $pageId], $context, $created->id, 'page');

        return $created;
    }

    /** A slug that no sibling is using, so a copy never collides with the original. */
    private function availableSlug(string $websiteId, ?string $parentId, string $base): string
    {
        $taken = [];
        foreach ($this->pages->findByWebsite($websiteId) as $sibling) {
            if ($sibling->parentId === $parentId) {
                $taken[$sibling->slug] = true;
            }
        }

        $candidate = $base . '-copy';
        $suffix = 2;
        while (isset($taken[$candidate])) {
            $candidate = $base . '-copy-' . $suffix;
            $suffix++;
        }

        return $candidate;
    }

    public function deletePage(string $workspaceId, string $websiteId, string $pageId, ?EventContext $context = null): void
    {
        $this->permissions->requirePage($workspaceId, $websiteId, $pageId, 'web.pages.delete');
        $this->pages->delete($pageId);
        $this->emit('web.page.deleted', ['page_id' => $pageId], $context, $pageId, 'page');
    }

    public function movePage(string $workspaceId, string $websiteId, string $pageId, ?string $newParentId, int $position, ?EventContext $context = null): WebPage
    {
        $page = $this->permissions->requirePage($workspaceId, $websiteId, $pageId, 'web.pages.update');
        $this->assertValidParent($workspaceId, $websiteId, $newParentId, $pageId);
        $ownsTransaction = $this->pdo !== null && !$this->pdo->inTransaction();
        if ($ownsTransaction) $this->pdo->beginTransaction();

        try {
        $path = $this->buildPath($newParentId, $page->slug);

        $updated = $this->pages->update($pageId, [
            'parent_id' => $newParentId,
            'position' => $position,
            'path' => $path,
        ]);
        $this->updateDescendantPaths($updated);
        if ($ownsTransaction) $this->pdo?->commit();
        } catch (\Throwable $e) {
            if ($ownsTransaction && $this->pdo?->inTransaction()) $this->pdo->rollBack();
            throw $e;
        }

        $this->emit('web.page.updated', ['page' => $updated->toArray()], $context, $pageId, 'page', ['parent_id', 'position', 'path']);

        return $updated;
    }

    private function buildPath(?string $parentId, string $slug): string
    {
        if ($parentId === null) {
            return '/' . $slug;
        }

        $parent = $this->pages->findById($parentId);
        if ($parent === null) {
            return '/' . $slug;
        }

        $parentPath = $parent->path ?? '';
        return rtrim($parentPath, '/') . '/' . $slug;
    }

    private function assertValidParent(string $workspaceId, string $websiteId, ?string $parentId, ?string $pageId = null): void
    {
        if ($parentId === null) return;
        $visited = [];
        $currentId = $parentId;
        while ($currentId !== null) {
            if ($currentId === $pageId || isset($visited[$currentId])) {
                throw UserFacingException::invalid('web.errors.page_hierarchy_cycle');
            }
            $visited[$currentId] = true;
            $parent = $this->pages->findById($currentId);
            if ($parent === null || $parent->workspaceId !== $workspaceId || $parent->websiteId !== $websiteId) {
                throw UserFacingException::invalid('web.errors.parent_page_other_website');
            }
            $currentId = $parent->parentId;
        }
    }

    /** @param array<string, true> $visited */
    private function updateDescendantPaths(WebPage $parent, array $visited = []): void
    {
        if (isset($visited[$parent->id])) {
            throw UserFacingException::invalid('web.errors.page_hierarchy_cycle');
        }
        $visited[$parent->id] = true;
        foreach ($this->pages->findByParent($parent->id) as $child) {
            if ($child->websiteId !== $parent->websiteId || $child->workspaceId !== $parent->workspaceId) {
                throw new \InvalidArgumentException('Page hierarchy crosses website or workspace boundaries.');
            }
            $updated = $this->pages->update($child->id, ['path' => rtrim((string) $parent->path, '/') . '/' . $child->slug]);
            $this->updateDescendantPaths($updated, $visited);
        }
    }

    private function emit(string $event, array $payload, ?EventContext $context, string $entityId, string $entityType, array $changed = []): void
    {
        $this->eventBus?->emit($event, $this->eventPayload($payload, $context, $entityId, $entityType, $changed), $context);
    }

    private function now(): string
    {
        return (new \DateTimeImmutable('now', new \DateTimeZone('UTC')))->format(\DateTimeInterface::ATOM);
    }

    private function requiredString(mixed $value, string $key): string
    {
        $value = trim((string) $value);
        if ($value === '') {
            throw UserFacingException::invalid($key);
        }

        return $value;
    }

    private function nullableString(mixed $value): ?string
    {
        $value = isset($value) ? trim((string) $value) : '';

        return $value !== '' ? $value : null;
    }

    private function themeId(string $workspaceId, mixed $value): ?string
    {
        $themeId = $this->nullableString($value);
        if ($themeId === null) return null;
        $theme = $this->themes?->findById($themeId);
        if ($theme === null || $theme->workspaceId !== $workspaceId || !$theme->enabled) {
            throw UserFacingException::invalid('web.errors.theme_not_found_or_disabled', ['id' => $themeId]);
        }
        return $themeId;
    }

}
