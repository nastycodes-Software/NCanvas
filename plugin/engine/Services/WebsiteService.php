<?php

declare(strict_types=1);

// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Messages are sent as JSON and escaped where they are shown.

namespace NCanvas\Engine\Services;

use NCanvas\Engine\Document\DocumentCloner;
use NCanvas\Engine\Document\PageDocument;
use NCanvas\Engine\Domain\WebMenu;
use NCanvas\Engine\Domain\WebMenuItem;
use NCanvas\Engine\Domain\Website;
use NCanvas\Engine\Entitlements\WebEntitlements;
use NCanvas\Engine\Repositories\WebMenuItemRepositoryContract;
use NCanvas\Engine\Repositories\WebMenuRepositoryContract;
use NCanvas\Engine\Repositories\WebPageDocumentRepositoryContract;
use NCanvas\Engine\Repositories\WebPageRepositoryContract;
use NCanvas\Engine\Repositories\WebsiteRepositoryContract;
use NCanvas\Engine\Repositories\WebWebsiteThemeRepositoryContract;
use NCanvas\Engine\Support\IdGenerator;
use NCanvas\Framework\Core\Database\Connection;
use NCanvas\Framework\Core\Events\BuildsEventPayloads;
use NCanvas\Framework\Core\Events\EventBusContract;
use NCanvas\Framework\Core\Events\EventContext;
use NCanvas\Framework\Http\UserFacingException;
use NCanvas\Framework\Platform\Entitlements\EntitledSubject;
use NCanvas\Framework\Platform\Entitlements\EntitlementResolver;
use NCanvas\Framework\Workspace\WorkspaceContextService;

final class WebsiteService
{
    use BuildsEventPayloads;

    public function __construct(
        private readonly WebsiteRepositoryContract $websites,
        private readonly WebPageRepositoryContract $pages,
        private readonly WebNavigationService $navigation,
        private readonly WebMenuRepositoryContract $menus,
        private readonly WebMenuItemRepositoryContract $menuItems,
        private readonly WebPermissionService $permissions,
        private readonly IdGenerator $ids,
        private readonly ?EventBusContract $eventBus = null,
        private readonly ?WorkspaceContextService $workspaceContext = null,
        private readonly ?WebPageDocumentRepositoryContract $pageDocuments = null,
        private readonly ?Connection $pdo = null,
        private readonly ?WebWebsiteThemeRepositoryContract $websiteThemes = null,
        private readonly ?WebTemplateService $templates = null,
        private readonly ?EntitlementResolver $entitlements = null,
        private readonly ?WebModuleSettingsService $moduleSettings = null,
        private readonly ?WebsitePurger $purger = null,
    ) {
    }

    /**
     * Run a creation under the workspace's website limit. The resolver
     * counts inside the transaction and serialises concurrent creations,
     * so the limit holds against two requests arriving together.
     *
     * @template T
     * @param callable(): T $create
     * @return T
     */
    private function underWebsiteLimit(string $workspaceId, callable $create): mixed
    {
        if ($this->entitlements === null) {
            return $create();
        }

        return $this->entitlements->guardLimit(EntitledSubject::workspace($workspaceId), WebEntitlements::WEBSITES, $create);
    }

    /**
     * Websites with how many pages each holds.
     *
     * The overview shows size per row, so the counts come back with the list
     * rather than as a request per website once a workspace has more than a
     * couple of sites.
     *
     * @return array<int, array<string, mixed>>
     */
    public function listWebsites(string $workspaceId): array
    {
        return array_map(function (Website $website): array {
            $pages = $this->pages->findByWebsite($website->id);
            $published = 0;
            foreach ($pages as $page) {
                if ($page->status === 'published') {
                    $published++;
                }
            }

            return [
                ...$website->toArray(),
                'page_count' => count($pages),
                'published_page_count' => $published,
            ];
        }, $this->websites->findByWorkspace($workspaceId));
    }

    public function getWebsite(string $workspaceId, int $userId, string $websiteId): Website
    {
        return $this->permissions->requireWebsite($workspaceId, $websiteId, 'web.websites.view');
    }

    /**
     * @param array<string, mixed> $payload
     */
    public function createWebsite(string $workspaceId, int $userId, array $payload, ?EventContext $context = null): Website
    {
        if ($this->pdo === null || $this->pdo->inTransaction()) {
            return $this->underWebsiteLimit($workspaceId, fn (): Website => $this->createWebsiteRecord($workspaceId, $userId, $payload, $context));
        }

        $this->pdo->beginTransaction();
        try {
            $website = $this->underWebsiteLimit($workspaceId, fn (): Website => $this->createWebsiteRecord($workspaceId, $userId, $payload, $context));
            $this->pdo->commit();

            return $website;
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function createWebsiteRecord(string $workspaceId, int $userId, array $payload, ?EventContext $context): Website
    {
        $now = $this->now();
        $name = $this->requiredString($payload['name'] ?? '', 'web.errors.website_name_required');
        $slug = isset($payload['slug']) && $payload['slug'] !== ''
            ? strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $payload['slug']), '-'))
            : strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $name), '-'));

        $status = $this->validateStatus($payload['status'] ?? 'draft');
        if ($this->nullableString($payload['template_id'] ?? null) !== null) {
            throw new \InvalidArgumentException('Website templates are not supported. Create pages from visual templates instead.');
        }

        // A website is created from a name, and optionally from a Page Template
        // that becomes its home page. That template is resolved before the
        // website row is written so an unknown id fails the whole creation
        // rather than leaving a website whose home page silently came out blank.
        $homeTemplateId = $this->nullableString($payload['home_template_id'] ?? null);
        if ($homeTemplateId !== null) {
            if ($this->templates === null) {
                throw new \RuntimeException('Page template instantiation is not configured.');
            }
            $template = $this->templates->findTemplate($workspaceId, $homeTemplateId);
            if ($template === null) {
                throw UserFacingException::invalid('web.errors.template_not_found', ['id' => $homeTemplateId], 'WEB_TEMPLATE_NOT_FOUND');
            }
            $homeTemplateId = $template->id;
        }

        // What the workspace decided a new website starts with (Web →
        // Settings); a request that names its own value wins.
        $defaults = $this->moduleSettings?->websiteDefaults($workspaceId)
            ?? WebModuleSettingsService::DEFAULTS['website_defaults'];

        $website = new Website(
            id: $this->ids->generate('site'),
            workspaceId: $workspaceId,
            ownerId: $userId,
            name: $name,
            slug: $slug,
            description: $this->nullableString($payload['description'] ?? null),
            logoUrl: $this->nullableString($payload['logo_url'] ?? null),
            faviconUrl: $this->nullableString($payload['favicon_url'] ?? null),
            status: $status,
            primaryDomain: $this->nullableString($payload['primary_domain'] ?? null),
            defaultLanguage: (string) ($payload['default_language'] ?? $defaults['default_language']),
            supportedLanguages: is_array($payload['supported_languages'] ?? null) ? $payload['supported_languages'] : $defaults['supported_languages'],
            seoTitle: $this->nullableString($payload['seo_title'] ?? null),
            seoDescription: $this->nullableString($payload['seo_description'] ?? null),
            seoMeta: is_array($payload['seo_meta'] ?? null) ? $payload['seo_meta'] : [],
            seoIndexing: (bool) ($payload['seo_indexing'] ?? $defaults['seo_indexing']),
            templateId: null,
            currentVersion: '0.1.0',
            deploymentStatus: 'none',
            lastDeployedAt: null,
            buildConfig: is_array($payload['build_config'] ?? null) ? $payload['build_config'] : [],
            metadata: is_array($payload['metadata'] ?? null) ? $payload['metadata'] : [],
            createdAt: $now,
            updatedAt: $now,
        );

        $created = $this->websites->create($website);
        $this->emit('web.website.created', ['website' => $created->toArray()], $context, $created->id, 'website');

        $this->createHomePage($workspaceId, $created, $homeTemplateId);

        return $created;
    }

    /**
     * @param array<string, mixed> $payload
     */
    public function updateWebsite(string $workspaceId, int $userId, string $websiteId, array $payload, ?EventContext $context = null): Website
    {
        $website = $this->permissions->requireWebsite($workspaceId, $websiteId, 'web.websites.update');
        $updates = [];

        foreach (['name', 'slug', 'description', 'logo_url', 'favicon_url', 'primary_domain', 'default_language', 'seo_title', 'seo_description'] as $field) {
            if (array_key_exists($field, $payload)) {
                $updates[$field] = $payload[$field];
            }
        }

        if (array_key_exists('status', $payload)) {
            $updates['status'] = $this->validateStatus($payload['status']);
        }

        if (array_key_exists('supported_languages', $payload) && is_array($payload['supported_languages'])) {
            $updates['supported_languages_json'] = $payload['supported_languages'];
        }

        if (array_key_exists('seo_meta', $payload) && is_array($payload['seo_meta'])) {
            $updates['seo_meta_json'] = $payload['seo_meta'];
        }

        if (array_key_exists('seo_indexing', $payload)) {
            $updates['seo_indexing'] = (bool) $payload['seo_indexing'];
        }

        if (array_key_exists('build_config', $payload) && is_array($payload['build_config'])) {
            $updates['build_config_json'] = $payload['build_config'];
        }

        if (array_key_exists('metadata', $payload) && is_array($payload['metadata'])) {
            $updates['metadata_json'] = $payload['metadata'];
        }

        $updated = $this->websites->update($websiteId, $updates);
        $this->emit('web.website.updated', ['website' => $updated->toArray()], $context, $websiteId, 'website', array_keys($updates));

        return $updated;
    }

    /**
     * Deletes the website with everything that belongs to it — pages, menus,
     * assets and the theme, template, components and forms made for it alone
     * ({@see WebsitePurger}). A website whose shop has orders or invoices is
     * only marked as deleted: business records do not go with a click.
     */
    public function deleteWebsite(string $workspaceId, int $userId, string $websiteId, ?EventContext $context = null): void
    {
        $this->permissions->requireWebsite($workspaceId, $websiteId, 'web.websites.delete');
        if ($this->purger !== null && !$this->purger->hasBusinessRecords($websiteId)) {
            $this->purger->purge($workspaceId, $websiteId);
        } else {
            $this->websites->delete($websiteId);
        }
        $this->emit('web.website.deleted', ['website_id' => $websiteId], $context, $websiteId, 'website');
    }

    public function duplicateWebsite(string $workspaceId, int $userId, string $websiteId, ?EventContext $context = null): Website
    {
        $original = $this->permissions->requireWebsite($workspaceId, $websiteId, 'web.websites.view');
        $ownsTransaction = $this->pdo !== null && !$this->pdo->inTransaction();
        if ($ownsTransaction) {
            $this->pdo->beginTransaction();
        }

        try {
        // A copy is one more website: the same limit applies as to creating one.
        $this->underWebsiteLimit($workspaceId, static fn (): bool => true);
        $now = $this->now();
        $newName = $original->name . ' (Copy)';
        $newSlug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $newName), '-'));

        $duplicate = new Website(
            id: $this->ids->generate('site'),
            workspaceId: $workspaceId,
            ownerId: $userId,
            name: $newName,
            slug: $newSlug,
            description: $original->description,
            logoUrl: $original->logoUrl,
            faviconUrl: $original->faviconUrl,
            status: 'draft',
            primaryDomain: null,
            defaultLanguage: $original->defaultLanguage,
            supportedLanguages: $original->supportedLanguages,
            seoTitle: $original->seoTitle,
            seoDescription: $original->seoDescription,
            seoMeta: $original->seoMeta,
            seoIndexing: $original->seoIndexing,
            templateId: $original->templateId,
            currentVersion: '0.1.0',
            deploymentStatus: 'none',
            lastDeployedAt: null,
            buildConfig: $original->buildConfig,
            metadata: $original->metadata,
            createdAt: $now,
            updatedAt: $now,
        );

        $created = $this->websites->create($duplicate);

        $oldPageIdToNew = [];
        foreach ($this->pages->findByWebsite($websiteId) as $page) {
            $pageNow = $this->now();
            $newPage = new \NCanvas\Engine\Domain\WebPage(
                id: $this->ids->generate('page'),
                websiteId: $created->id,
                workspaceId: $workspaceId,
                parentId: null,
                title: $page->title,
                slug: $page->slug,
                path: $page->path,
                description: $page->description,
                templateId: $page->templateId,
                themeId: $page->themeId,
                status: 'draft',
                position: $page->position,
                seoTitle: $page->seoTitle,
                seoDescription: $page->seoDescription,
                seoMeta: $page->seoMeta,
                routingMeta: $page->routingMeta,
                publishedAt: null,
                metadata: $page->metadata,
                createdAt: $pageNow,
                updatedAt: $pageNow,
            );
            $this->pages->create($newPage);
            $oldPageIdToNew[$page->id] = $newPage->id;
        }

        foreach ($oldPageIdToNew as $oldPageId => $newPageId) {
            $sourceDocument = $this->pageDocuments?->findByPage($oldPageId);
            if (is_array($sourceDocument['document'] ?? null)) {
                $document = (new DocumentCloner($this->ids))->clone(PageDocument::fromArray($sourceDocument['document']));
                $this->pageDocuments?->upsertForPage($newPageId, $created->id, $workspaceId, $document->toArray(), 1);
            }
        }

        foreach ($this->pages->findByWebsite($websiteId) as $sourcePage) {
            if ($sourcePage->parentId !== null && isset($oldPageIdToNew[$sourcePage->parentId], $oldPageIdToNew[$sourcePage->id])) {
                $this->pages->update($oldPageIdToNew[$sourcePage->id], ['parent_id' => $oldPageIdToNew[$sourcePage->parentId]]);
            }
        }

        $originalMenus = $this->menus->findByWebsite($websiteId);
        foreach ($originalMenus as $menu) {
            $menuNow = $this->now();
            $newMenu = new WebMenu(
                id: $this->ids->generate('menu'),
                websiteId: $created->id,
                workspaceId: $workspaceId,
                name: $menu->name,
                identifier: $menu->identifier,
                description: $menu->description,
                metadata: $menu->metadata,
                createdAt: $menuNow,
                updatedAt: null,
            );
            $this->menus->create($newMenu);

            $originalItems = $this->menuItems->findByMenu($menu->id);
            $oldItemIdToNew = [];

            foreach ($originalItems as $item) {
                $itemNow = $this->now();
                $newPageId = $item->pageId !== null ? ($oldPageIdToNew[$item->pageId] ?? null) : null;

                $newItem = new WebMenuItem(
                    id: $this->ids->generate('mi'),
                    menuId: $newMenu->id,
                    websiteId: $created->id,
                    workspaceId: $workspaceId,
                    parentId: null,
                    label: $item->label,
                    url: $item->url,
                    pageId: $newPageId,
                    position: $item->position,
                    target: $item->target,
                    cssClass: $item->cssClass,
                    isActive: $item->isActive,
                    metadata: $item->metadata,
                    createdAt: $itemNow,
                    updatedAt: null,
                );
                $this->menuItems->create($newItem);
                $oldItemIdToNew[$item->id] = $newItem->id;
            }

            foreach ($originalItems as $item) {
                if ($item->parentId !== null && isset($oldItemIdToNew[$item->parentId])) {
                    $newItemId = $oldItemIdToNew[$item->id];
                    $this->menuItems->update($newItemId, [
                        'parent_id' => $oldItemIdToNew[$item->parentId],
                    ]);
                }
            }
        }

        $themeAssignment = $this->websiteThemes?->findByWebsite($websiteId);
        if ($themeAssignment !== null) {
            if ($themeAssignment->workspaceId !== $workspaceId) {
                throw new \RuntimeException('Website theme assignment is outside the requested workspace.');
            }
            $this->websiteThemes?->create(new \NCanvas\Engine\Domain\WebWebsiteTheme(
                id: $this->ids->generate('wtheme'),
                websiteId: $created->id,
                workspaceId: $workspaceId,
                themeId: $themeAssignment->themeId,
                overrides: $themeAssignment->overrides,
                metadata: $themeAssignment->metadata,
                createdAt: $this->now(),
                updatedAt: null,
            ));
        }

        if ($ownsTransaction) {
            $this->pdo?->commit();
        }
        } catch (\Throwable $e) {
            if ($ownsTransaction && $this->pdo?->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }

        $this->emit('web.website.duplicated', ['website' => $created->toArray(), 'source_id' => $websiteId], $context, $created->id, 'website');

        return $created;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function search(string $workspaceId, string $query, int $limit = 25): array
    {
        return array_map(static fn(Website $website): array => $website->toArray(), $this->websites->search($workspaceId, $query, $limit));
    }

    /**
     * Give a new website its home page.
     *
     * Every website has a page at `/` — that is what the renderer, the sitemap
     * and the generated menu all assume — so it is created here rather than
     * left as the first chore after creation. With a Page Template chosen, the
     * template's document is copied onto it; the copy is why editing that
     * template later never reaches back into this website.
     */
    private function createHomePage(string $workspaceId, Website $website, ?string $templateId): void
    {
        $document = null;
        $themeId = null;
        if ($templateId !== null && $this->templates !== null) {
            $document = $this->templates->cloneDocumentForInstantiation($workspaceId, $templateId);
            $themeId = $this->templates->findTemplate($workspaceId, $templateId)?->themeId;
        }

        $now = $this->now();
        $page = new \NCanvas\Engine\Domain\WebPage(
            id: $this->ids->generate('page'),
            websiteId: $website->id,
            workspaceId: $workspaceId,
            parentId: null,
            title: 'Home',
            slug: 'home',
            path: '/',
            description: null,
            templateId: $templateId,
            themeId: $themeId,
            status: 'draft',
            position: 0,
            seoTitle: null,
            seoDescription: null,
            seoMeta: [],
            routingMeta: [],
            publishedAt: null,
            metadata: [],
            createdAt: $now,
            updatedAt: $now,
        );

        $created = $this->pages->create($page);
        $this->pageDocuments?->upsertForPage(
            $created->id,
            $website->id,
            $workspaceId,
            ($document ?? PageDocument::empty($this->ids->generate('node')))->toArray(),
            1,
        );

        $this->navigation->generateFromPages($workspaceId, $website->id, 'main');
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

    private function validateStatus(mixed $value): string
    {
        $status = strtolower(trim((string) ($value ?? 'draft')));
        if (!in_array($status, ['draft', 'active', 'archived'], true)) {
            throw UserFacingException::invalid('web.errors.website_status_invalid');
        }

        return $status;
    }
}
