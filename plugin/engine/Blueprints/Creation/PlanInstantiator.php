<?php

declare(strict_types=1);

namespace NCanvas\Engine\Blueprints\Creation;

use NCanvas\Engine\Repositories\WebComponentRepositoryContract;
use NCanvas\Engine\Repositories\WebTemplateRepositoryContract;
use NCanvas\Engine\Repositories\WebThemeRepositoryContract;
use NCanvas\Engine\Services\WebComponentService;
use NCanvas\Engine\Services\WebDataService;
use NCanvas\Engine\Services\WebDocumentService;
use NCanvas\Engine\Services\WebFormService;
use NCanvas\Engine\Services\WebNavigationService;
use NCanvas\Engine\Services\WebPageService;
use NCanvas\Engine\Services\WebsiteService;
use NCanvas\Engine\Services\WebTemplateService;
use NCanvas\Engine\Services\WebThemeService;
use NCanvas\Framework\Core\Database\Connection;
use NCanvas\Framework\Core\Events\EventBufferContract;
use NCanvas\Framework\Core\Events\EventBusContract;
use NCanvas\Framework\Core\Events\EventContext;
use NCanvas\Framework\Platform\Entitlements\EntitlementException;

/**
 * Writes a plan as a real website, through the services an owner uses.
 *
 * Every artifact is created the ordinary way — a theme through the theme
 * service, Components through the Component service, the Page Template, the
 * website, its pages, documents, menus, forms and data set through theirs —
 * so what comes out is indistinguishable from a website built by hand and is
 * edited with the same tools. It all happens in one database transaction:
 * if the ninth step fails, the first eight are rolled back and nothing of the
 * website remains. The domain events those services emit are held until the
 * commit (when an event buffer is given), so no listener — a flow, a webhook —
 * acts on a website that is then rolled back; after a rollback they are dropped.
 *
 * Everything is the new website's own: its theme, its Components (named and
 * grouped after the website), its template, forms, menus and data. Where
 * it came from is recorded in metadata (`blueprint`: the studio's version and
 * look, and the creation).
 */
final class PlanInstantiator
{
    public function __construct(
        private readonly Connection $pdo,
        private readonly WebThemeService $themes,
        private readonly WebComponentService $components,
        private readonly WebTemplateService $templates,
        private readonly WebsiteService $websites,
        private readonly WebPageService $pages,
        private readonly WebDocumentService $documents,
        private readonly WebNavigationService $navigation,
        private readonly WebDataService $data,
        private readonly NodeIds $nodeIds,
        private readonly WebThemeRepositoryContract $themeRepository,
        private readonly WebComponentRepositoryContract $componentRepository,
        private readonly WebTemplateRepositoryContract $templateRepository,
        private readonly ?WebFormService $forms = null,
        private readonly ?EventBusContract $events = null,
    ) {
    }

    /**
     * @param list<array{source: string, face_id: string, display: string}> $fontSources managed faces prepared by the FontInstaller
     * @param array<string, mixed> $provenance recorded on the website and its artifacts: `creation_id`
     * @param (\Closure(string): void)|null $step progress callback, for tests that fail a step on purpose
     * @return array{website_id: string, home_page_id: string, pages: array<string, string>, components: array<string, string>, forms: array<string, string>, theme_id: string, template_id: string, warnings: list<array{code: string, params: array<string, mixed>}>}
     */
    public function instantiate(CreationPlan $plan, string $workspaceId, int $userId, array $fontSources = [], array $provenance = [], ?EventContext $context = null, ?\Closure $step = null): array
    {
        $step ??= static function (string $name): void {
        };
        $warnings = [];
        $ownsTransaction = !$this->pdo->inTransaction();
        // Events wait for the commit — on a bus that can hold them (the
        // services emit on the same one); inside someone else's transaction,
        // its owner decides when they go out.
        $buffer = $ownsTransaction && $this->events instanceof EventBufferContract ? $this->events : null;
        $buffer?->buffer();

        try {
            if ($ownsTransaction) {
                $this->pdo->beginTransaction();
            }
            $data = $plan->data;
            $blueprint = $data['starter'] + ['planner' => $data['planner_version']];
            $stamp = ['blueprint' => $blueprint, 'created_by' => 'website_wizard'] + array_intersect_key($provenance, array_flip(['creation_id']));

            // 1. Theme: the website's own, never a shared one.
            $step('theme');
            $definition = $data['theme']['definition'];
            $definition['font_sources'] = $fontSources;
            $theme = $this->themes->createTheme($workspaceId, [
                'name' => $data['theme']['name'],
                'identifier' => $this->freeIdentifier($data['theme']['identifier'], fn (string $id): bool => $this->themeRepository->findByIdentifier($workspaceId, $id) !== null),
                'description' => $data['theme']['description'],
                'definition' => $definition,
                'metadata' => $stamp + ['palette' => $data['theme']['palette'] ?? null, 'appearance' => $data['theme']['appearance']],
            ], $context);

            // 2. Components: masters named and grouped after the website.
            $componentIds = [];
            foreach ($plan->components() as $component) {
                $step('component:' . $component['key']);
                $created = $this->components->createComponent($workspaceId, [
                    'name' => $component['name'],
                    'identifier' => $this->freeIdentifier($component['identifier'], fn (string $id): bool => $this->componentRepository->findByIdentifier($workspaceId, $id) !== null),
                    'category' => $component['category'],
                    'description' => $component['description'],
                    'metadata' => $component['metadata'] + ['created_by' => 'website_wizard'],
                ], $context);
                $definitionIds = $this->nodeIds->component($component['definition']);
                $this->components->saveDefinition($workspaceId, $created->id, $definitionIds['document'], $definitionIds['public_props'], $definitionIds['slots'], $definitionIds['variants'], $created->revision, $context);
                $componentIds[$component['key']] = $created->id;
            }

            // 3. Forms: one per language, published so the pages can use them.
            $formIds = [];
            if ($this->forms !== null) {
                foreach ($data['forms'] as $form) {
                    $step('form:' . $form['key']);
                    try {
                        $created = $this->forms->createForm($workspaceId, [
                            'name' => $form['name'],
                            'identifier' => $form['identifier'],
                            'blueprint' => 'enquiry',
                            'metadata' => $stamp + ['locale' => $form['locale']],
                        ], $context);
                    } catch (EntitlementException $e) {
                        // The plan's form allowance is used up: the website is
                        // still created, its contact section keeps its call to
                        // action instead of a form.
                        $warnings[] = ['code' => 'form_limit_reached', 'params' => ['form' => $form['name']]];
                        continue;
                    }
                    $this->forms->saveDefinition($workspaceId, $created->id, [
                        'schema' => $form['schema'],
                        'settings' => $form['settings'],
                        'actions' => $form['actions'],
                        'expected_revision' => $created->revision,
                    ], $context);
                    $this->forms->publish($workspaceId, $created->id, $context);
                    $formIds[$form['key']] = $created->id;
                }
            }

            // 4. The Page Template: header and footer around the content.
            $step('template');
            $templateIds = [];
            foreach ($data['templates'] as $template) {
                $document = $this->nodeIds->document(PlanDocuments::bind(PlanDocuments::template($template), $componentIds, $formIds));
                $created = $this->templates->createTemplate($workspaceId, [
                    'name' => $template['name'],
                    'identifier' => $this->freeIdentifier($template['identifier'], fn (string $id): bool => $this->templateRepository->findByIdentifier($workspaceId, $id) !== null),
                    'description' => $template['description'],
                    'metadata' => $stamp,
                ]);
                $this->templates->saveDocument($workspaceId, $created->id, $document, $created->revision);
                $templateIds[$template['key']] = $created->id;
            }
            $templateId = $templateIds['standard'] ?? reset($templateIds);

            // 5. The website, its home page born from the template.
            $step('website');
            $site = $data['website'];
            $website = $this->websites->createWebsite($workspaceId, $userId, [
                'name' => $site['name'],
                'slug' => $site['slug'],
                'description' => $site['description'],
                'default_language' => $site['default_language'],
                'supported_languages' => $site['supported_languages'],
                'seo_title' => $site['seo_title'],
                'seo_description' => $site['seo_description'],
                'favicon_url' => $site['favicon_url'],
                'logo_url' => $site['logo_url'],
                'home_template_id' => $templateId,
                'metadata' => ['blueprint' => $blueprint + ['created_at' => gmdate(DATE_ATOM)] + array_intersect_key($provenance, array_flip(['creation_id']))],
            ], $context);
            $this->themes->applyTheme($website->id, $workspaceId, $theme->id, [], $context);
            foreach ($formIds as $formId) {
                $this->forms?->updateForm($workspaceId, $formId, ['website_id' => $website->id], $context);
            }

            // 6. Business facts, bound by header, footer and contact sections.
            $step('data');
            foreach ($data['data_sets'] as $set) {
                $this->data->createDataSet($workspaceId, $website->id, ['identifier' => $set['identifier'], 'name' => $set['name'], 'data' => $set['data']], $context);
            }

            // 7. Pages, parents first, then their content.
            $pageIds = [];
            $homeId = null;
            foreach ($this->pages->listPages($workspaceId, $website->id) as $existing) {
                if (($existing['path'] ?? null) === \NCanvas\site_path(home_url('/')) && $existing['status'] === 'draft') {
                    $homeId = (string) $existing['id'];
                }
            }
            if ($homeId === null) {
                throw new \RuntimeException('The new website has no home page.');
            }
            foreach ($plan->pages() as $page) {
                $step('page:' . $page['key']);
                $metadata = ['blueprint' => ['page_type' => $page['type']]];
                $i18n = [];
                foreach ($page['i18n'] as $locale => $values) {
                    $i18n[$locale] = array_filter(['title' => $values['title'] ?? null, 'seo_title' => $values['seo_title'] ?? null, 'seo_description' => $values['seo_description'] ?? null]);
                }
                if ($i18n !== []) {
                    $metadata['i18n'] = $i18n;
                }
                if ($page['type'] === 'home' && !isset($pageIds['__home__'])) {
                    $this->pages->updatePage($workspaceId, $website->id, $homeId, [
                        'title' => $page['title'],
                        'seo_title' => $page['seo_title'],
                        'seo_description' => $page['seo_description'],
                        'metadata' => $metadata,
                    ], $context);
                    $pageIds[$page['key']] = $homeId;
                    $pageIds['__home__'] = $homeId;
                    continue;
                }
                $created = $this->pages->createPage($workspaceId, $website->id, [
                    'title' => $page['title'],
                    'slug' => $page['slug'],
                    'parent_id' => $page['parent'] !== null ? ($pageIds[$page['parent']] ?? null) : null,
                    'template_id' => $templateIds[$page['template'] ?? 'standard'] ?? $templateId,
                    'position' => (int) $page['position'],
                    'seo_title' => $page['seo_title'],
                    'seo_description' => $page['seo_description'],
                    'metadata' => $metadata,
                ], $context);
                $pageIds[$page['key']] = $created->id;
            }
            unset($pageIds['__home__']);
            foreach ($plan->pages() as $page) {
                $step('content:' . $page['key']);
                $this->writeContent($workspaceId, $website->id, $pageIds[$page['key']], $page, $componentIds, $formIds);
            }

            // 8. Navigation, authored — not regenerated on publish.
            $step('menus');
            $this->menus($workspaceId, $website->id, $data['menus'], $pageIds, $stamp);

            $step('commit');
            if ($ownsTransaction) {
                $this->pdo->commit();
            }
        } catch (\Throwable $e) {
            if ($ownsTransaction && $this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            $buffer?->discard();
            throw $e;
        }
        if ($buffer !== null) {
            try {
                $buffer->release();
            } catch (\Throwable $e) {
                // The website exists; a listener that failed on its news
                // does not undo that.
                $warnings[] = ['code' => 'event_delivery_failed', 'params' => ['reason' => $e->getMessage()]];
            }
        }

        return [
            'website_id' => $website->id,
            'home_page_id' => $homeId,
            'pages' => $pageIds,
            'components' => $componentIds,
            'forms' => $formIds,
            'theme_id' => $theme->id,
            'template_id' => (string) $templateId,
            'warnings' => $warnings,
        ];
    }

    /**
     * Insert the page's sections between the template's header and footer.
     *
     * @param array<string, mixed> $page
     * @param array<string, string> $componentIds
     * @param array<string, string> $formIds
     */
    private function writeContent(string $workspaceId, string $websiteId, string $pageId, array $page, array $componentIds, array $formIds): void
    {
        if ($page['sections'] === []) {
            return;
        }
        $current = $this->documents->getDocument($pageId);
        $document = $current['document'];
        $document = is_array($document) ? $document : $document->toArray();
        $children = $document['root']['children'] ?? [];
        $sections = $this->nodeIds->nodes(PlanDocuments::bind(['nodes' => PlanDocuments::sections($page)], $componentIds, $formIds)['nodes']);
        $index = count($children);
        foreach ($children as $i => $child) {
            if (($child['metadata']['template_origin']['region'] ?? null) === 'after') {
                $index = $i;
                break;
            }
        }
        array_splice($children, $index, 0, $sections);
        $document['root']['children'] = $children;
        $this->documents->saveDocument($pageId, $websiteId, $workspaceId, $document, (int) $current['revision']);
    }

    /**
     * @param list<array<string, mixed>> $menus
     * @param array<string, string> $pageIds
     * @param array<string, mixed> $stamp
     */
    private function menus(string $workspaceId, string $websiteId, array $menus, array $pageIds, array $stamp): void
    {
        $existing = [];
        foreach ($this->navigation->listMenus($workspaceId, $websiteId) as $menu) {
            $existing[(string) $menu['identifier']] = $menu;
        }
        foreach ($menus as $menu) {
            $metadata = ['auto_generated' => false] + $stamp;
            if (isset($existing[$menu['identifier']])) {
                $menuId = (string) $existing[$menu['identifier']]['id'];
                $this->navigation->updateMenu($workspaceId, $menuId, ['name' => $menu['name'], 'metadata' => $metadata]);
                foreach ($this->navigation->listMenuItems($workspaceId, $menuId) as $item) {
                    if (($item['parent_id'] ?? null) === null) {
                        $this->navigation->deleteMenuItem($workspaceId, (string) $item['id']);
                    }
                }
            } else {
                $menuId = $this->navigation->createMenu($workspaceId, $websiteId, ['name' => $menu['name'], 'identifier' => $menu['identifier'], 'metadata' => $metadata])->id;
            }
            $this->items($workspaceId, $menuId, $menu['items'], null, $pageIds);
        }
    }

    /**
     * @param list<array<string, mixed>> $items
     * @param array<string, string> $pageIds
     */
    private function items(string $workspaceId, string $menuId, array $items, ?string $parentId, array $pageIds): void
    {
        foreach ($items as $i => $item) {
            $payload = ['label' => $item['label'], 'position' => $i + 1, 'parent_id' => $parentId];
            if ($item['page'] !== null && isset($pageIds[$item['page']])) {
                $payload['page_id'] = $pageIds[$item['page']];
            } else {
                $payload['url'] = (string) ($item['url'] ?? '/');
            }
            $i18n = array_filter($item['i18n'] ?? []);
            if ($i18n !== []) {
                $payload['metadata'] = ['i18n' => $i18n];
            }
            $created = $this->navigation->createMenuItem($workspaceId, $menuId, $payload);
            if (($item['children'] ?? []) !== []) {
                $this->items($workspaceId, $menuId, $item['children'], $created->id, $pageIds);
            }
        }
    }

    /** The identifier, or the first free `-2`, `-3` … variant of it. */
    private function freeIdentifier(string $identifier, \Closure $taken): string
    {
        $candidate = $identifier;
        for ($n = 2; $taken($candidate); $n++) {
            $candidate = $identifier . '-' . $n;
        }

        return $candidate;
    }
}
