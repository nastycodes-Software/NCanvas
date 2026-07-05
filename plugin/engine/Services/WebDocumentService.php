<?php

declare(strict_types=1);

// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Messages are sent as JSON and escaped where they are shown.

namespace NCanvas\Engine\Services;

use NCanvas\Framework\Http\UserFacingException;
use NCanvas\Engine\Deployment\DeploymentContext;
use NCanvas\Engine\Document\ComponentRegistry;
use NCanvas\Engine\Document\ArtifactDocumentPolicy;
use NCanvas\Engine\Document\DocumentOperations;
use NCanvas\Engine\Document\DocumentException;
use NCanvas\Engine\Document\DocumentBindingResolver;
use NCanvas\Engine\Document\DocumentLocalizer;
use NCanvas\Engine\Document\DocumentNode;
use NCanvas\Engine\Document\PageDocument;
use NCanvas\Engine\Document\TemplateInheritance;
use NCanvas\Engine\Forms\FormWorkspaceGuard;
use NCanvas\Engine\Repositories\WebPageDocumentRepositoryContract;
use NCanvas\Engine\Repositories\WebPageDocumentRevisionRepositoryContract;
use NCanvas\Engine\Repositories\WebPageRepositoryContract;
use NCanvas\Engine\Repositories\WebThemeRepositoryContract;
use NCanvas\Engine\Repositories\WebWebsiteThemeRepositoryContract;
use NCanvas\Engine\Repositories\WebsiteRepositoryContract;
use NCanvas\Engine\Rendering\BindingScopeProviderContract;
use NCanvas\Engine\Rendering\DynamicPageInstance;
use NCanvas\Engine\Rendering\RuntimeOptionsProviderContract;
use NCanvas\Engine\Rendering\WebDynamicPages;
use NCanvas\Engine\Runtime\InteractionRuntime;
use NCanvas\Engine\Support\IdGenerator;
use NCanvas\Engine\Support\StructuredData;
use NCanvas\Engine\Support\WebLocalization;
use NCanvas\Engine\Tailwind\TailwindTheme;

/**
 * Application service for the Document Engine.
 *
 * Responsibilities:
 * - Load canonical page documents and initialize missing drafts.
 * - Save documents transactionally with optimistic concurrency (revision).
 * - Apply batches of deterministic document operations (shared mutation
 *   surface for the editor, templates and future AI agents).
 * - Render production/preview HTML through WebDocumentRenderer, composing
 *   theme tokens with the Components the document already holds — a header and
 *   a footer among them, placed there by the Page Template.
 */
final class WebDocumentService
{
    public function __construct(
        private readonly WebPageDocumentRepositoryContract $documents,
        private readonly WebPageDocumentRevisionRepositoryContract $revisions,
        private readonly WebPageRepositoryContract $pages,
        private readonly WebWebsiteThemeRepositoryContract $websiteThemes,
        private readonly WebThemeRepositoryContract $themes,
        private readonly DocumentOperations $operations,
        private readonly ComponentRegistry $registry,
        private readonly WebDocumentRenderer $renderer,
        private readonly IdGenerator $ids,
        private readonly ?WebComponentResolver $componentResolver = null,
        private readonly ?WebThemeFontResolver $fontResolver = null,
        private readonly ?WebsiteRepositoryContract $websites = null,
        private readonly ?\NCanvas\Engine\Repositories\WebDataSetRepositoryContract $dataSets = null,
        /** Where a Page's template is read from, so the Page keeps inheriting from it. */
        private readonly ?\NCanvas\Engine\Repositories\WebTemplateRepositoryContract $templates = null,
        /** Where the forms a Page names are looked up, so a Page only ever names its own workspace's. */
        private readonly ?\NCanvas\Engine\Repositories\WebFormRepositoryContract $forms = null,
    ) {
        $this->inheritance = new TemplateInheritance($ids);
    }

    private readonly TemplateInheritance $inheritance;

    /** @var list<BindingScopeProviderContract> */
    private array $scopeProviders = [];

    /** @var list<RuntimeOptionsProviderContract> */
    private array $runtimeOptionsProviders = [];

    private ?WebDynamicPages $dynamicPages = null;

    /**
     * A feature that owns data pages may bind to — the shop — registers its
     * scope here. Every rendering surface reads it from then on.
     */
    public function addScopeProvider(BindingScopeProviderContract $provider): void
    {
        $this->scopeProviders[] = $provider;
    }

    /** A feature that ships a runtime with the page — analytics, the storefront — says so here. */
    public function addRuntimeOptionsProvider(RuntimeOptionsProviderContract $provider): void
    {
        $this->runtimeOptionsProviders[] = $provider;
    }

    public function setDynamicPages(?WebDynamicPages $dynamicPages): void
    {
        $this->dynamicPages = $dynamicPages;
    }

    public function dynamicPages(): ?WebDynamicPages
    {
        return $this->dynamicPages;
    }

    /** The template relationship, for callers that recover or detach it. */
    public function templateInheritance(): TemplateInheritance
    {
        return $this->inheritance;
    }

    /**
     * The Page as it inherits from its template right now.
     *
     * A Page created from a Page Template keeps a live relationship to it: the
     * nodes it inherited follow the template's current state, and only what
     * the Page changed itself stays the Page's (see TemplateInheritance). The
     * merge happens here, on every read for editing, preview or publication,
     * so the template never has to write into pages and a page never stores
     * anything its author did not save.
     */
    private function inheritTemplate(PageDocument $document, \NCanvas\Engine\Domain\WebPage $page): PageDocument
    {
        if ($page->templateId === null || $this->templates === null) {
            return $document;
        }
        $template = $this->templates->findById($page->templateId);
        if ($template === null || $template->workspaceId !== $page->workspaceId || !is_array($template->configuration['document'] ?? null)) {
            return $document;
        }
        $templateDocument = PageDocument::fromArray($template->configuration['document']);
        $inherited = $this->inheritance->apply($document, $templateDocument, $template->id);
        if ($inherited->toArray() === $document->toArray()) {
            return $document;
        }
        ArtifactDocumentPolicy::assertPageOrTemplate($inherited);
        $this->operations->validate($inherited);

        return $inherited;
    }

    /**
     * The `data` scope of a website: every data set by identifier. Bindings
     * address it as `data.<identifier>[.<path>]`, on the site and in the
     * Builder canvas alike, so one edit to a data set changes every page.
     *
     * @return array<string, array<mixed>>
     */
    private function dataContext(string $websiteId): array
    {
        if ($this->dataSets === null) {
            return [];
        }
        $context = [];
        foreach ($this->dataSets->findByWebsite($websiteId) as $set) {
            $context[$set->identifier] = $set->data;
        }

        return $context;
    }

    // ── Loading ─────────────────────────────────────────────────

    /**
     * Load the effective document for a page, initializing an empty canonical
     * draft when the page has no document yet.
     *
     * @return array{document: PageDocument, revision: int, migrated: bool}
     */
    public function getDocument(string $pageId): array
    {
        $row = $this->documents->findByPage($pageId);
        if ($row !== null && ($row['document']['root'] ?? null) !== null) {
            $document = PageDocument::fromArray($row['document']);
            ArtifactDocumentPolicy::assertPageOrTemplate($document);
            $page = $this->pages->findById($pageId);
            if ($page !== null) {
                $document = $this->inheritTemplate($document, $page);
            }

            return [
                'document' => $document,
                'revision' => (int) $row['revision'],
                'migrated' => false,
            ];
        }

        $page = $this->pages->findById($pageId);
        if ($page === null) {
            throw UserFacingException::notFound('web.errors.page_not_found', ['id' => $pageId], 'WEB_PAGE_NOT_FOUND');
        }

        $document = PageDocument::empty($this->ids->generate('node'));
        $this->operations->validate($document);
        $this->documents->upsertForPage($pageId, $page->websiteId, $page->workspaceId, $document->toArray(), 1);

        return ['document' => $document, 'revision' => max(1, (int) ($row['revision'] ?? 1)), 'migrated' => false];
    }

    // ── Saving ──────────────────────────────────────────────────

    /**
     * Persist a full document with optimistic concurrency.
     *
     * @param array<string,mixed> $documentArray
     * @return array{revision: int}
     */
    public function saveDocument(string $pageId, string $websiteId, string $workspaceId, array $documentArray, int $expectedRevision): array
    {
        $page = $this->pages->findById($pageId);
        if ($page === null) {
            throw UserFacingException::notFound('web.errors.page_not_found', ['id' => $pageId], 'WEB_PAGE_NOT_FOUND');
        }
        if ($page->websiteId !== $websiteId || $page->workspaceId !== $workspaceId) {
            throw new DocumentException('The page does not belong to the requested website and workspace.');
        }

        $document = PageDocument::fromArray($documentArray);
        ArtifactDocumentPolicy::assertPageOrTemplate($document);
        $this->resolveComponents($document, $workspaceId);
        $this->operations->validate($document);
        $this->assertOwnForms($document, $workspaceId);

        $current = $this->documents->findByPage($pageId);
        $currentRevision = $current !== null ? (int) $current['revision'] : 0;

        // First write wins regardless; afterwards revisions must match.
        if ($currentRevision > 0 && $expectedRevision !== $currentRevision) {
            throw new DocumentException(\NCanvas\t('web.errors.document_modified_concurrently', ['expected' => $expectedRevision, 'current' => $currentRevision]));
        }

        $nextRevision = $currentRevision + 1;
        $saved = $this->documents->saveForPage(
            $pageId,
            $websiteId,
            $workspaceId,
            $document->toArray(),
            $expectedRevision,
            $nextRevision,
        );
        if (!$saved) {
            throw new DocumentException(\NCanvas\t('web.errors.document_modified_concurrently', ['expected' => $expectedRevision]));
        }

        return ['revision' => $nextRevision];
    }

    /**
     * A Page may name a form of its own workspace only (the rule Page
     * Templates and Components share, {@see FormWorkspaceGuard}).
     */
    private function assertOwnForms(PageDocument $document, string $workspaceId): void
    {
        FormWorkspaceGuard::assertOwn($this->forms, $document->toArray(), $workspaceId);
    }

    // ── Operation application (editor + AI surface) ─────────────

    /**
     * Apply a batch of deterministic operations to a stored document.
     *
     * Each op: {type: string, ...payload}. Supported types mirror
     * DocumentOperations methods. Returns the new document + per-op results,
     * enabling callers (including AI agents) to chain operations safely.
     *
     * @param list<array<string,mixed>> $operations
     * @return array{document: array<string,mixed>, results: list<array<string,mixed>>, revision: int}
     */
    /**
     * @param null|callable(PageDocument, PageDocument): void $guard Sees the stored and the resulting document before anything is saved.
     */
    public function applyOperations(string $pageId, string $websiteId, string $workspaceId, array $operations, ?int $expectedRevision = null, ?callable $guard = null): array
    {
        $loaded = $this->getDocument($pageId);
        $document = $loaded['document'];
        $results = [];

        foreach ($operations as $index => $op) {
            if (!is_array($op) || !is_string($op['type'] ?? null)) {
                throw new DocumentException(sprintf('Operation #%d is malformed: missing "type".', $index));
            }
            try {
                [$document, $result] = $this->applySingle($document, $op, $workspaceId, $pageId);
                $results[] = ['type' => $op['type'], 'ok' => true] + $result;
            } catch (DocumentException $e) {
                throw new DocumentException(sprintf('Operation #%d (%s) failed: %s', $index, $op['type'], $e->getMessage()), 0, $e);
            }
        }

        if ($guard !== null) {
            $guard($loaded['document'], $document);
        }
        $saved = $this->saveDocument($pageId, $websiteId, $workspaceId, $document->toArray(), $expectedRevision ?? $loaded['revision']);

        return [
            'document' => $document->toArray(),
            'results' => $results,
            'revision' => $saved['revision'],
        ];
    }

    /**
     * @param array<string,mixed> $op
     * @return array{0: PageDocument, 1: array<string,mixed>}
     */
    private function applySingle(PageDocument $document, array $op, string $workspaceId, string $pageId): array
    {
        $nodeId = is_string($op['node_id'] ?? null) ? (string) $op['node_id'] : '';
        $parentId = is_string($op['parent_id'] ?? null) ? (string) $op['parent_id'] : '';

        switch ($op['type']) {
            case 'createComponentInstance':
                if ($this->componentResolver === null) {
                    throw new DocumentException('Reusable component resolver is not configured.');
                }
                $instance = $this->componentResolver->createInstance(
                    $workspaceId,
                    (string) ($op['component_id'] ?? ''),
                    is_string($op['variant_id'] ?? null) ? $op['variant_id'] : null,
                );
                [$newDocument, $createdResult] = $this->operations->insertSubtree(
                    $document,
                    $parentId,
                    (int) ($op['index'] ?? PHP_INT_MAX),
                    $instance,
                );

                return [$newDocument, $createdResult];
            case 'detachComponentInstance':
                if ($this->componentResolver === null) {
                    throw new DocumentException('Reusable component resolver is not configured.');
                }

                return [$this->componentResolver->detachInstance($document, $nodeId, $workspaceId, $this->classThemeForPage($pageId)), []];
            case 'detachTemplateNode':
                // Deliberate and one-way: the node keeps everything it shows and
                // stops following the Page Template it came from.
                return [$this->inheritance->detach($document, $nodeId), []];
            case 'createNode':
                [$newDocument, $createdResult] = $this->operations->createNode(
                    $document,
                    $parentId,
                    (int) ($op['index'] ?? PHP_INT_MAX),
                    (string) ($op['node_type'] ?? ''),
                    is_array($op['props'] ?? null) ? $op['props'] : [],
                    is_array($op['styles'] ?? null) ? $op['styles'] : [],
                    isset($op['name']) && is_string($op['name']) ? $op['name'] : null,
                    is_array($op['metadata'] ?? null) ? $op['metadata'] : [],
                );

                return [$newDocument, $createdResult];
            case 'insertSubtree':
                if (!is_array($op['subtree'] ?? null)) {
                    throw new DocumentException('insertSubtree requires a "subtree" object.');
                }
                [$newDocument, $insertedResult] = $this->operations->insertSubtree(
                    $document,
                    $parentId,
                    (int) ($op['index'] ?? PHP_INT_MAX),
                    DocumentNode::fromArray($op['subtree']),
                );

                return [$newDocument, $insertedResult];
            case 'deleteNode':
                return [$this->operations->deleteNode($document, $nodeId), []];
            case 'moveNode':
                [$movedDocument, $movedResult] = $this->operations->moveNode($document, $nodeId, $parentId, (int) ($op['index'] ?? 0));

                return [$movedDocument, $movedResult];
            case 'duplicateNode':
                [$duplicatedDocument, $duplicatedResult] = $this->operations->duplicateNode(
                    $document,
                    $nodeId,
                    isset($op['new_parent_id']) && is_string($op['new_parent_id']) ? $op['new_parent_id'] : null,
                    isset($op['index']) && is_int($op['index']) ? $op['index'] : null,
                );

                return [$duplicatedDocument, $duplicatedResult];
            case 'updateProps':
                return [$this->operations->updateProps($document, $nodeId, is_array($op['props'] ?? null) ? $op['props'] : [], (bool) ($op['replace'] ?? false)), []];
            case 'updateClasses':
                return [$this->operations->updateClasses($document, $nodeId, is_string($op['classes'] ?? null) ? $op['classes'] : ''), []];
            case 'setVisibility':
                return [$this->operations->setVisibility($document, $nodeId, is_array($op['visibility'] ?? null) ? $op['visibility'] : []), []];
            case 'renameNode':
                return [$this->operations->renameNode($document, $nodeId, isset($op['name']) && is_string($op['name']) ? $op['name'] : null), []];
            case 'updateBindings':
                return [$this->operations->updateBindings($document, $nodeId, is_array($op['bindings'] ?? null) ? $op['bindings'] : [], (bool) ($op['replace'] ?? false)), []];
            default:
                throw new DocumentException(sprintf('Unknown operation type "%s".', (string) $op['type']));
        }
    }

    // ── Rendering ───────────────────────────────────────────────

    /**
     * Render production/preview HTML for a page from its document.
     *
     * The optional locale is one of the website's languages; anything else
     * falls back to the website's default locale.
     *
     * @return string complete HTML document
     */
    /**
     * @param DynamicPageInstance|null $instance the entity a dynamic page renders; a draft of a
     *        dynamic page rendered without one shows its provider's sample
     */
    public function renderDraftPageHtml(string $pageId, ?string $locale = null, string $runtimeContext = InteractionRuntime::CONTEXT_PREVIEW, ?DynamicPageInstance $instance = null): string
    {
        $page = $this->requirePage($pageId);

        return $this->renderDocumentForPage($page, $this->getDocument($pageId)['document'], false, false, $locale, $runtimeContext, $instance);
    }

    public function renderPublishedPageHtml(string $pageId, ?string $locale = null, string $runtimeContext = InteractionRuntime::CONTEXT_PUBLIC, ?DynamicPageInstance $instance = null): string
    {
        $page = $this->requirePage($pageId);
        $revision = $this->getPublishedRevision($pageId);

        return $this->renderDocumentForPage($page, PageDocument::fromArray($revision->document), true, false, $locale, $runtimeContext, $instance);
    }

    public function renderEditorPageHtml(string $pageId, ?string $locale = null, string $runtimeContext = InteractionRuntime::CONTEXT_BUILDER): string
    {
        $page = $this->requirePage($pageId);

        return $this->renderDocumentForPage($page, $this->getDocument($pageId)['document'], false, true, $locale, $runtimeContext);
    }

    private function requirePage(string $pageId): \NCanvas\Engine\Domain\WebPage
    {
        $page = $this->pages->findById($pageId);
        if ($page === null) {
            throw UserFacingException::notFound('web.errors.page_not_found', ['id' => $pageId], 'WEB_PAGE_NOT_FOUND');
        }

        return $page;
    }

    public function getPublishedRevision(string $pageId): \NCanvas\Engine\Domain\WebPageDocumentRevision
    {
        $page = $this->pages->findById($pageId);
        $draft = $this->documents->findByPage($pageId);
        $revisionId = is_string($draft['published_revision_id'] ?? null) ? $draft['published_revision_id'] : null;
        if ($page === null || $revisionId === null) {
            throw UserFacingException::badRequest('web.errors.page_not_published', ['id' => $pageId], 'WEB_PAGE_NOT_PUBLISHED');
        }
        $revision = $this->revisions->findById($revisionId);
        if ($revision === null || $revision->pageId !== $pageId || $revision->websiteId !== $page->websiteId || $revision->workspaceId !== $page->workspaceId) {
            throw new \RuntimeException(sprintf('Published revision for page [%s] is invalid.', $pageId));
        }
        return $revision;
    }

    public function freezeForPublication(PageDocument $document, string $workspaceId): PageDocument
    {
        return $this->componentResolver?->freeze($document, $workspaceId) ?? $document;
    }

    private function renderDocumentForPage(\NCanvas\Engine\Domain\WebPage $page, PageDocument $document, bool $published, bool $editor = false, ?string $requestedLocale = null, string $runtimeContext = InteractionRuntime::CONTEXT_PUBLIC, ?DynamicPageInstance $instance = null): string
    {
        ArtifactDocumentPolicy::assertPageOrTemplate($document);

        // The website owns what is the same on every page — its languages, its
        // favicon and a fallback share image — so the document declares them
        // from the website rather than from a constant.
        $website = $this->websites?->findById($page->websiteId);
        $defaultLocale = $website !== null ? WebLocalization::defaultLocale($website) : 'en';
        $locales = $website !== null ? WebLocalization::locales($website) : [$defaultLocale];
        $locale = $website !== null ? WebLocalization::resolve($website, $requestedLocale) : $defaultLocale;

        // A dynamic page rendered without an entity — a draft preview, the
        // Builder — shows a real one when there is one, so the author sees
        // the page as a visitor will.
        if ($instance === null && !$published && $website !== null && $this->dynamicPages !== null) {
            $instance = $this->dynamicPages->sample($website, $page, $locale);
        }
        $context = $this->renderingContextForPage($page, $locale, $locales, $defaultLocale, $instance);
        $themeDefinition = $context['theme_definition'];
        $words = $context['binding_context'];

        // Translations are applied twice around Component resolution: first so
        // an instance's localized public props reach its master, then so the
        // masters' own localized elements are honoured in the resolved tree.
        // Variant classes are merged under the theme the page renders with.
        $classTheme = self::classTheme($themeDefinition);
        $document = DocumentLocalizer::localize($document, $locale);
        $document = $published
            ? ($this->componentResolver?->resolvePublished($document, $page->workspaceId, $classTheme) ?? $document)
            : $this->resolveComponents($document, $page->workspaceId, $classTheme);
        $document = DocumentLocalizer::localize($document, $locale);
        // A header and a footer are Components the Page Template places in the
        // document, so they are already part of the tree here. There is no
        // second, site-level chrome path: what the Builder shows is the page.
        $document = DocumentBindingResolver::resolve($document, $words);

        $seo = $this->seoFor($page, $website, $words, $published, $locales, $defaultLocale, $instance);

        $runtimeOptions = [];
        if ($website !== null) {
            foreach ($this->runtimeOptionsProviders as $provider) {
                $runtimeOptions = $provider->options($website, $page, $locale, $runtimeContext, $published) + $runtimeOptions;
            }
        }

        return $this->renderer->renderDocument($document, $seo, $runtimeOptions + [
            'theme_definition' => $themeDefinition,
            'lang' => $locale,
            'locale' => $locale,
            'locale_default' => $locale === $defaultLocale,
            'runtime_context' => $runtimeContext,
            // Where this document is the same site as itself. An author may
            // link to their own pages by their full address; only with the
            // site's own origin in hand can the runtime tell that apart from a
            // link that really does lead somewhere else.
            'site_origin' => $this->siteOrigin($website),
            'editor' => $editor,
            'current_page_id' => $page->id,
            // Managed forms are live only on a published page; a draft preview
            // renders them as previews so nothing is submitted from a draft.
            'form_preview' => !$published,
            'page_id' => $page->id,
            'website_id' => $page->websiteId,
            // Forms resolve in the page's own workspace only.
            'workspace_id' => $page->workspaceId,
        ]);
    }

    /**
     * The SEO of one page, resolved exactly as the renderer resolves it.
     *
     * The authoring preview shows what a search engine would be handed, so it
     * must not compute that a second time from the raw record: everything here
     * comes from {@see seoFor()}, the same function the rendered document's
     * head is built from. What is added is only what a person reading the
     * values needs and a `<head>` has no room for — where each value came from,
     * and whether the page is actually indexable.
     *
     * Indexability is reported for the page as published, not as previewed: a
     * draft render always says `noindex`, which would be a confusing answer to
     * "will this page be found".
     *
     * @return array<string, mixed>
     */
    public function pageSeo(string $pageId, ?string $requestedLocale = null): array
    {
        $page = $this->requirePage($pageId);
        $website = $this->websites?->findById($page->websiteId);
        $defaultLocale = $website !== null ? WebLocalization::defaultLocale($website) : 'en';
        $locales = $website !== null ? WebLocalization::locales($website) : [$defaultLocale];
        $locale = $website !== null ? WebLocalization::resolve($website, $requestedLocale) : $defaultLocale;

        $instance = $website !== null ? $this->dynamicPages?->sample($website, $page, $locale) : null;
        $words = $this->renderingContextForPage($page, $locale, $locales, $defaultLocale, $instance)['binding_context'];
        $published = ($this->publicationState($pageId)['is_published'] ?? false) === true;
        $seo = $this->seoFor($page, $website, $words, $published, $locales, $defaultLocale, $instance);

        $origin = $this->siteOrigin($website);
        $context = DeploymentContext::forPublicUrl($origin);
        $path = is_string($seo['canonical_url'] ?? null) ? $seo['canonical_url'] : '/';
        $translation = WebLocalization::pageTranslation($page, $locale);
        $filled = static fn (mixed $value): bool => is_string($value) && trim($value) !== '';
        $ownSeoTitle = $filled($translation['seo_title'] ?? null) || $filled($page->seoTitle);
        $ownSeoDescription = $filled($translation['seo_description'] ?? null) || $filled($page->seoDescription);

        return $seo + [
            'page_title' => $words['page.title'],
            'path' => $path,
            'url' => $context->absoluteUrl($path) ?? $path,
            'site_name' => $website?->name,
            'site_origin' => $origin,
            'site_host' => $origin !== null ? (wp_parse_url($origin, PHP_URL_HOST) ?: null) : null,
            'site_indexing' => $website?->seoIndexing ?? true,
            'locale' => $locale,
            'is_published' => $published,
            // Only a published page that the website lets crawlers see is
            // indexable; either switch alone is enough to keep it out.
            'indexable' => $published && ($website?->seoIndexing ?? true),
            'title_source' => $ownSeoTitle ? 'page' : 'page_title',
            'description_source' => $ownSeoDescription
                ? 'page'
                : ($filled($seo['description'] ?? null) ? 'page_description' : 'none'),
            'og_image_source' => match (true) {
                is_string($page->seoMeta['og_image'] ?? null) => 'page',
                is_string($website?->seoMeta['og_image'] ?? null) => 'website',
                default => 'none',
            },
        ];
    }

    /**
     * The head values of a page: title, description, canonical address, social
     * card and the language alternates.
     *
     * @param array<string, mixed> $words the resolved binding context
     * @param list<string> $locales
     * @return array<string, mixed>
     */
    private function seoFor(
        \NCanvas\Engine\Domain\WebPage $page,
        ?\NCanvas\Engine\Domain\Website $website,
        array $words,
        bool $published,
        array $locales,
        string $defaultLocale,
        ?DynamicPageInstance $instance = null,
    ): array {
        // An entity page is about the entity: its own picture is the share
        // image, ahead of what the page or the website would use.
        $ogImage = $instance?->image ?? $page->seoMeta['og_image'] ?? $website?->seoMeta['og_image'] ?? null;
        $path = $page->path ?? '/' . $page->slug;
        if ($instance !== null) {
            $path = $instance->path($path);
        }
        $alternates = [];
        foreach ($locales as $code) {
            $alternates[] = ['locale' => $code, 'url' => WebLocalization::localizePath($path, $code, $defaultLocale)];
        }
        $locale = is_string($words['page.locale'] ?? null) ? $words['page.locale'] : $defaultLocale;
        $meta = static fn (string $key): ?string => is_string($page->seoMeta[$key] ?? null) && trim($page->seoMeta[$key]) !== ''
            ? trim($page->seoMeta[$key])
            : (is_string($website?->seoMeta[$key] ?? null) && trim($website->seoMeta[$key]) !== '' ? trim($website->seoMeta[$key]) : null);
        // A page may ask for less than the default (`noindex, follow` on a
        // thank-you page); it can never ask a draft or a website that is
        // closed to crawlers into the index.
        $robots = 'noindex, nofollow';
        if ($published && ($website?->seoIndexing ?? true)) {
            $robots = $meta('robots') ?? 'index, follow';
        }

        return [
            'title' => $words['page.seo_title'] ?? $words['page.title'],
            'description' => $words['page.seo_description'] ?? $words['page.description'] ?? '',
            'canonical_url' => $words['page.url'],
            'og_title' => $words['page.seo_title'] ?? $words['page.title'],
            'og_description' => $words['page.seo_description'] ?? $words['page.description'] ?? '',
            'og_image' => is_string($ogImage) ? $ogImage : null,
            'og_type' => $meta('og_type') ?? 'website',
            'og_url' => $words['page.url'],
            'og_locale' => WebLocalization::ogLocale($locale),
            'og_locale_alternates' => array_values(array_map(
                static fn (string $code): string => WebLocalization::ogLocale($code),
                array_filter($locales, static fn (string $code): bool => $code !== $locale),
            )),
            'site_name' => $website?->name,
            'twitter_card' => $meta('twitter_card') ?? (is_string($ogImage) ? 'summary_large_image' : 'summary'),
            'favicon_url' => $website?->faviconUrl,
            'apple_touch_icon' => $meta('apple_touch_icon'),
            'theme_color' => $meta('theme_color'),
            'robots' => $robots,
            'alternates' => count($locales) > 1 ? $alternates : [],
            'alternate_default' => count($locales) > 1 ? $path : null,
            'structured_data' => StructuredData::graph(
                StructuredData::authored($website?->seoMeta ?? [], $locale, $defaultLocale),
                StructuredData::authored($page->seoMeta, $locale, $defaultLocale),
                $instance !== null && $instance->structuredData !== [] ? [$instance->structuredData] : [],
            ),
        ];
    }

    /** The origin a website is served from, when it names a domain of its own. */
    private function siteOrigin(?\NCanvas\Engine\Domain\Website $website): ?string
    {
        $domain = trim((string) ($website?->primaryDomain ?? ''));
        if ($domain === '') {
            return null;
        }
        if (!str_starts_with($domain, 'http://') && !str_starts_with($domain, 'https://')) {
            $domain = 'https://' . $domain;
        }
        $parts = wp_parse_url($domain);

        return isset($parts['scheme'], $parts['host'])
            ? $parts['scheme'] . '://' . $parts['host'] . (isset($parts['port']) ? ':' . $parts['port'] : '')
            : null;
    }

    /**
     * Editor fragment: tree HTML with data-node-id attributes + scoped CSS.
     *
     * @return array{html: string, css: string}
     */
    public function renderForEditor(string $pageId): array
    {
        $loaded = $this->getDocument($pageId);

        $page = $this->pages->findById($pageId);
        $context = $page !== null ? $this->renderingContextForPage($page, null, [], null, $this->sampleInstance($page)) : ['theme_definition' => \NCanvas\Engine\Domain\WebThemeDefinition::empty()->toArray(), 'theme_id' => null, 'binding_context' => []];
        $document = $page !== null ? $this->resolveComponents($loaded['document'], $page->workspaceId, self::classTheme($context['theme_definition'])) : $loaded['document'];
        $document = DocumentBindingResolver::resolve($document, $context['binding_context']);

        return $this->renderer->renderFragment($document, [
            'editor' => true,
            'theme_definition' => $context['theme_definition'],
            'workspace_id' => $page?->workspaceId,
        ]);
    }

    /**
     * Canonical render inputs exposed without leaking repository access.
     *
     * @return array{theme_definition: array<string, mixed>, theme_id: ?string, binding_context: array<string, mixed>}
     */
    public function renderingContext(string $pageId): array
    {
        $page = $this->pages->findById($pageId);
        if ($page === null) {
            throw UserFacingException::notFound('web.errors.page_not_found', ['id' => $pageId], 'WEB_PAGE_NOT_FOUND');
        }

        return $this->renderingContextForPage($page, null, [], null, $this->sampleInstance($page));
    }

    /** The entity the Builder shows for a dynamic page, or null for an ordinary one. */
    private function sampleInstance(\NCanvas\Engine\Domain\WebPage $page, ?string $locale = null): ?DynamicPageInstance
    {
        if ($this->dynamicPages === null) {
            return null;
        }
        $website = $this->websites?->findById($page->websiteId);

        return $website !== null ? $this->dynamicPages->sample($website, $page, $locale) : null;
    }

    public function registry(): ComponentRegistry
    {
        return $this->registry;
    }

    private function resolveComponents(PageDocument $document, string $workspaceId, ?TailwindTheme $classTheme = null): PageDocument
    {
        return $this->componentResolver?->resolve($document, $workspaceId, $classTheme) ?? $document;
    }

    /**
     * The Tailwind theme a page's classes compile against — built exactly as
     * WebDocumentRenderer builds it — so Component variants are merged under
     * the same meaning of each class that the stylesheet will give it.
     *
     * @param array<string, mixed> $themeDefinition
     */
    private static function classTheme(array $themeDefinition): TailwindTheme
    {
        return \NCanvas\Engine\Domain\WebThemeDefinition::fromArray($themeDefinition)->toTailwindTheme();
    }

    /** The Tailwind theme of the page a document belongs to, for merges that are stored (detaching an instance). */
    private function classThemeForPage(string $pageId): ?TailwindTheme
    {
        $page = $this->pages->findById($pageId);

        return $page !== null ? self::classTheme($this->loadEffectiveTheme($page)['definition']) : null;
    }

    /** @return array<string, mixed> */
    public function publicationState(string $pageId): array
    {
        $draft = $this->documents->findByPage($pageId);
        if ($draft === null) {
            return [
                'published_revision_id' => null,
                'published_source_revision' => null,
                'is_published' => false,
                'has_unpublished_changes' => true,
            ];
        }
        $publishedId = is_string($draft['published_revision_id'] ?? null) ? $draft['published_revision_id'] : null;
        $published = $publishedId !== null ? $this->revisions->findById($publishedId) : null;
        return [
            'published_revision_id' => $published?->id,
            'published_source_revision' => $published?->sourceRevision,
            'is_published' => $published !== null,
            'has_unpublished_changes' => $published === null || $published->sourceRevision !== (int) $draft['revision'],
        ];
    }

    // ── Internals ───────────────────────────────────────────────

    /**
     * @return array<string,mixed>
     */
    private function loadEffectiveTheme(\NCanvas\Engine\Domain\WebPage $page): array
    {
        $websiteTheme = $this->websiteThemes->findByWebsite($page->websiteId);
        // Page → Website, and nothing else. A Page Template's *theme* is a
        // one-time copy onto the Page at creation, so the Template is not
        // consulted here: changing a Template's theme never re-skins pages that
        // already exist. The template's *nodes* are different — a Page keeps
        // inheriting those (see inheritTemplate()).
        $themeId = $page->themeId ?? $websiteTheme?->themeId;
        $theme = $themeId !== null ? $this->themes->findById($themeId) : null;
        if ($theme === null || $theme->workspaceId !== $page->workspaceId || !$theme->enabled) {
            $theme = $this->themes->findDefaults($page->workspaceId)[0] ?? null;
        }
        if ($theme === null || !$theme->enabled) {
            return ['theme_id' => null, 'definition' => \NCanvas\Engine\Domain\WebThemeDefinition::empty()->toArray()];
        }
        $definition = $theme->definition;
        if ($websiteTheme !== null && $websiteTheme->themeId === $theme->id && $websiteTheme->overrides !== []) {
            $definition = $definition->withOverride($websiteTheme->overrides);
        }
        $definition = $this->fontResolver?->resolve($page->workspaceId, $definition) ?? $definition;
        return ['theme_id' => $theme->id, 'definition' => $definition->toArray()];
    }

    /**
     * Render inputs for a page in one locale.
     *
     * The page's own words come from its record, overlaid with the locale's
     * entry in `metadata.i18n`; `page.locales` lists every locale of the site
     * with the URL of this page in it, which is what a language switcher repeats
     * over.
     *
     * @param list<string> $locales
     * @return array{theme_definition: array<string, mixed>, theme_id: ?string, binding_context: array<string, mixed>}
     */
    private function renderingContextForPage(\NCanvas\Engine\Domain\WebPage $page, ?string $locale = null, array $locales = [], ?string $defaultLocale = null, ?DynamicPageInstance $instance = null): array
    {
        $theme = $this->loadEffectiveTheme($page);
        $website = null;
        // A caller that does not name a locale still gets the website's real
        // languages. The Builder and the editor fragment read this context to
        // resolve `$repeat` bindings, so inventing a single synthetic locale
        // here is what would make a language switcher come out empty or wrong.
        if ($locales === [] || $defaultLocale === null) {
            $website = $this->websites?->findById($page->websiteId);
            if ($website !== null) {
                $defaultLocale ??= WebLocalization::defaultLocale($website);
                $locales = $locales === [] ? WebLocalization::locales($website) : $locales;
            }
        }
        $locale ??= $defaultLocale ?? 'en';
        $defaultLocale ??= $locale;
        $locales = $locales === [] ? [$locale] : $locales;
        $translation = WebLocalization::pageTranslation($page, $locale);
        $path = $page->path ?? '/' . $page->slug;
        $text = static fn (string $key, ?string $fallback): ?string => is_string($translation[$key] ?? null) && trim($translation[$key]) !== '' ? $translation[$key] : $fallback;
        // An entity page speaks for its entity: the path carries the slug,
        // and the title and description are the entity's unless the page
        // states its own.
        $pageTitle = $text('title', $page->title);
        $pageDescription = $text('description', $page->description);
        $seoTitle = $text('seo_title', $page->seoTitle);
        $seoDescription = $text('seo_description', $page->seoDescription);
        if ($instance !== null) {
            $path = $instance->path($path);
            $pageTitle = $instance->title;
            $pageDescription = $instance->description ?? $pageDescription;
            $seoTitle = $instance->seoTitle ?? $instance->title;
            $seoDescription = $instance->seoDescription ?? $instance->description ?? $seoDescription;
        }

        $localeEntries = [];
        foreach ($locales as $code) {
            $localeEntries[] = [
                'code' => $code,
                'label' => WebLocalization::label($code),
                'name' => WebLocalization::displayName($code),
                'url' => WebLocalization::localizePath($path, $code, $defaultLocale),
                'current' => $code === $locale,
            ];
        }

        return [
            'theme_definition' => $theme['definition'],
            'theme_id' => $theme['theme_id'],
            'binding_context' => [
                'page.title' => $pageTitle,
                'page.slug' => $instance?->slug ?? $page->slug,
                'page.path' => $instance !== null ? $path : $page->path,
                'page.url' => WebLocalization::localizePath($path, $locale, $defaultLocale),
                'page.description' => $pageDescription,
                'page.seo_title' => $seoTitle,
                'page.seo_description' => $seoDescription,
                'page.locale' => $locale,
                'page.locales' => $localeEntries,
                'data' => $this->dataContext($page->websiteId),
            ] + $this->providedScopes($page, $website, $locale, $instance),
        ];
    }

    /**
     * The scopes registered features contribute — `shop`, and the entity of
     * a dynamic page under its kind.
     *
     * @return array<string, mixed>
     */
    private function providedScopes(\NCanvas\Engine\Domain\WebPage $page, ?\NCanvas\Engine\Domain\Website $website, string $locale, ?DynamicPageInstance $instance): array
    {
        if ($this->scopeProviders === []) {
            return [];
        }
        $website ??= $this->websites?->findById($page->websiteId);
        if ($website === null) {
            return [];
        }
        $scopes = [];
        foreach ($this->scopeProviders as $provider) {
            $scopes = $provider->scope($website, $page, $locale, $instance) + $scopes;
        }

        return $scopes;
    }

}
