<?php

declare(strict_types=1);

// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Messages are sent as JSON and escaped where they are shown.

namespace NCanvas\Engine\Blueprints\Creation;

use NCanvas\Engine\Document\ComponentRegistry;
use NCanvas\Engine\Document\DocumentBindingResolver;
use NCanvas\Engine\Document\DocumentLocalizer;
use NCanvas\Engine\Document\DocumentOperations;
use NCanvas\Engine\Document\PageDocument;
use NCanvas\Engine\Domain\WebForm;
use NCanvas\Engine\Domain\WebThemeDefinition;
use NCanvas\Engine\Forms\FormAction;
use NCanvas\Engine\Forms\FormSchema;
use NCanvas\Engine\Forms\FormSettings;
use NCanvas\Engine\Forms\RenderableForm;
use NCanvas\Engine\Repositories\WebComponentRepositoryContract;
use NCanvas\Engine\Runtime\InteractionRuntime;
use NCanvas\Engine\Services\WebArtifactPreviewRenderer;
use NCanvas\Engine\Services\WebComponentResolver;
use NCanvas\Engine\Services\WebDocumentRenderer;
use NCanvas\Engine\Support\IdGenerator;
use NCanvas\Engine\Support\WebLocalization;

/**
 * Shows a website before it exists.
 *
 * The wizard's live preview, the gallery pictures and the section
 * thumbnails are all real renders: the plan's Components are served from
 * memory to the production resolver, the plan's menus, forms and business
 * data are handed to a renderer of its own, and the plan's theme is compiled
 * like any theme. Nothing is written. What the owner sees in the wizard is
 * therefore what the created website will show — not a mock-up of it.
 */
final class PlanPreviewRenderer
{
    /**
     * @param (\Closure(string, list<int>, list<int>): list<array{family: string, weight: int, style: string, url: string, format: string}>)|null $fontFaces
     *   preview font files for a family (catalogue cache or workspace library): upright weights, italic weights
     * @param (\Closure(): WebDocumentRenderer)|null $rendererFactory a fresh renderer per render (its providers are set per plan)
     */
    public function __construct(
        private readonly IdGenerator $ids,
        private readonly ?WebComponentRepositoryContract $library = null,
        private readonly ?\Closure $fontFaces = null,
        private readonly ?\Closure $rendererFactory = null,
    ) {
    }

    /**
     * A whole page of the plan, with header and footer.
     */
    public function renderPage(CreationPlan $plan, string $pageKey = 'home', ?string $locale = null, string $appearance = 'light', bool $still = false): string
    {
        $page = $plan->page($pageKey) ?? $plan->pages()[0];

        return $this->render($plan, PlanDocuments::composed($plan, $page['key']), $page, $locale, $appearance, $still);
    }

    /**
     * One Component of the plan on its own — for section thumbnails and
     * direction cards. `$props` fill it with a page's words.
     *
     * @param array<string, string> $props
     */
    public function renderComponent(CreationPlan $plan, string $componentKey, ?string $locale = null, string $appearance = 'light', string $variant = 'default', array $props = [], bool $still = true): string
    {
        $component = $plan->component($componentKey) ?? throw new \InvalidArgumentException("The plan has no component [{$componentKey}].");
        $document = PlanDocuments::document('preview-root', [
            PlanDocuments::instance('preview-instance', $componentKey, $variant, (string) $component['name'], $props, []),
        ]);

        return $this->render($plan, $document, $plan->pages()[0], $locale, $appearance, $still);
    }

    /**
     * @param array<string, mixed> $documentArray
     * @param array<string, mixed> $page
     */
    private function render(CreationPlan $plan, array $documentArray, array $page, ?string $locale, string $appearance, bool $still): string
    {
        $locales = $plan->data['locales']['all'];
        $default = $locales[0];
        $locale = $locale !== null && in_array($locale, $locales, true) ? $locale : $default;

        $repository = new PlanComponentRepository('plan', $this->library);
        foreach ($plan->components() as $component) {
            $repository->add(CreationPlan::COMPONENT_REF . $component['key'], $component['identifier'], $component['name'], $component['category'], $component['definition'], $component['metadata']);
        }
        $operations = new DocumentOperations(new ComponentRegistry(), $this->ids);
        $resolver = new WebComponentResolver($repository, $this->ids, $operations);
        $theme = $this->previewTheme($plan);

        // Tone variants use the palette roles of the plan's theme (`bg-slab`,
        // `text-primary-text` …), so they are merged under that theme, as the
        // created website's pages merge them.
        $document = PageDocument::fromArray($documentArray);
        $document = DocumentLocalizer::localize($document, $locale);
        $document = $resolver->resolve($document, 'plan', WebThemeDefinition::fromArray($theme)->toTailwindTheme());
        $document = DocumentLocalizer::localize($document, $locale);

        $data = [];
        foreach ($plan->data['data_sets'] as $set) {
            $data[$set['identifier']] = $set['data'];
        }
        $title = $locale === $default ? (string) $page['title'] : (string) ($page['i18n'][$locale]['title'] ?? $page['title']);
        $localeEntries = [];
        foreach ($locales as $code) {
            $localeEntries[] = [
                'code' => $code,
                'label' => WebLocalization::label($code),
                'name' => WebLocalization::displayName($code),
                'url' => WebLocalization::localizePath((string) $page['path'], $code, $default),
                'current' => $code === $locale,
            ];
        }
        $document = DocumentBindingResolver::resolve($document, [
            'data' => $data,
            'page.title' => $title,
            'page.slug' => (string) $page['slug'],
            'page.path' => (string) $page['path'],
            'page.description' => (string) ($page['seo_description'] ?? ''),
            'page.seo_title' => $title,
            'page.seo_description' => (string) ($page['seo_description'] ?? ''),
            'page.locale' => $locale,
            'page.url' => WebLocalization::localizePath((string) $page['path'], $locale, $default),
            'page.locales' => $localeEntries,
        ]);

        $renderer = $this->rendererFactory !== null ? ($this->rendererFactory)() : new WebDocumentRenderer();
        $menus = $this->menus($plan, $locale);
        $renderer->setMenuProvider(static fn (string $websiteId, string $identifier, ?string $l = null): ?array => $menus[$identifier] ?? null);
        $forms = $this->forms($plan);
        $renderer->setFormProvider(static fn (string $formId, bool $preview): ?RenderableForm => $forms[$formId] ?? null);

        $html = $renderer->renderDocument($document, [
            'title' => $title . ' · ' . $plan->data['website']['name'],
            'description' => '',
            'robots' => 'noindex, nofollow',
        ], [
            'theme_definition' => $theme,
            'lang' => $locale,
            'locale' => $locale,
            'locale_default' => $locale === $default,
            'runtime_context' => InteractionRuntime::CONTEXT_PREVIEW,
            'website_id' => 'plan',
            'current_page_id' => 'plan-page-' . $page['key'],
            'form_preview' => true,
            'still' => $still,
            // A still states its mode itself (no runtime runs in it).
            'theme_mode' => $appearance === 'dark' ? 'dark' : 'light',
        ]);

        return $still ? $html : $this->appearance($html, $appearance, ($theme['tokens']['ui.scheme']['value'] ?? null) === 'dark');
    }

    /**
     * The plan's theme with font files the browser can load now: catalogue
     * preview files or the workspace's own faces, as `url` sources.
     *
     * @return array<string, mixed>
     */
    public function previewTheme(CreationPlan $plan): array
    {
        $definition = $plan->data['theme']['definition'];
        if ($this->fontFaces === null) {
            return $definition;
        }
        $sources = [];
        foreach ($plan->data['fonts'] as $font) {
            // The italic weights ride along as a third argument; a face
            // source that only knows upright faces ignores it.
            foreach (($this->fontFaces)((string) $font['family'], array_map('intval', $font['weights']), array_map('intval', (array) ($font['italic'] ?? []))) as $face) {
                $sources[] = [
                    'family' => $face['family'], 'source' => 'url', 'url' => $face['url'], 'format' => $face['format'] ?? 'woff2',
                    'weight' => (string) $face['weight'], 'style' => $face['style'] ?? 'normal', 'display' => 'swap',
                ];
            }
        }
        $definition['font_sources'] = $sources;

        return $definition;
    }

    /**
     * Force the appearance a preview asks for. The theme's own bootstrap would
     * read the visitor's stored choice, which a preview frame must not do.
     * The browser's own controls are dark under an always dark theme too.
     */
    private function appearance(string $html, string $appearance, bool $darkTheme): string
    {
        $html = (string) preg_replace('~<script data-ncanvas-theme-mode>.*?</script>~s', '', $html);
        $mode = $appearance === 'dark' ? 'dark' : 'light';
        // The runtime reads the mode from the root and marks the matching
        // theme switch; a still has no runtime, so the switch is marked here.
        $html = (string) preg_replace('~(<button\b[^>]*\bdata-nc-theme-mode="' . $mode . '")~', '$1 data-nc-theme-active=""', $html);

        return (string) preg_replace('~<html\b~', '<html class="' . ($mode === 'dark' ? 'dark' : '') . '" data-nc-theme-mode="' . $mode . '" data-nc-theme="' . $mode . '" style="color-scheme:' . ($darkTheme ? 'dark' : $mode) . '"', $html, 1);
    }

    /**
     * The plan's menus in the renderer's shape, links resolved to page paths.
     *
     * @return array<string, array<string, mixed>>
     */
    private function menus(CreationPlan $plan, string $locale): array
    {
        $default = $plan->data['locales']['default'];
        $paths = [];
        foreach ($plan->pages() as $page) {
            $paths[$page['key']] = WebLocalization::localizePath((string) $page['path'], $locale, $default);
        }
        $items = static function (array $list, string $prefix) use (&$items, $paths, $locale, $default): array {
            $out = [];
            foreach ($list as $i => $item) {
                $url = $item['page'] !== null ? ($paths[$item['page']] ?? '#') : WebLocalization::localizePath((string) $item['url'], $locale, $default);
                $out[] = [
                    'id' => $prefix . '-' . $i,
                    'label' => (string) ($item['i18n'][$locale]['label'] ?? $item['label']),
                    'url' => $url,
                    'page_id' => $item['page'] !== null ? 'plan-page-' . $item['page'] : null,
                    'target' => '_self',
                    'css_class' => null,
                    'children' => $items($item['children'] ?? [], $prefix . '-' . $i),
                ];
            }

            return $out;
        };
        $menus = [];
        foreach ($plan->data['menus'] as $menu) {
            $menus[$menu['identifier']] = ['id' => 'plan-menu-' . $menu['identifier'], 'identifier' => $menu['identifier'], 'name' => $menu['name'], 'items' => $items($menu['items'], $menu['identifier'])];
        }

        return $menus;
    }

    /** @return array<string, RenderableForm> placeholder form id => form */
    private function forms(CreationPlan $plan): array
    {
        $forms = [];
        foreach ($plan->data['forms'] as $form) {
            $web = new WebForm(
                id: 'plan-form-' . $form['key'],
                workspaceId: 'plan',
                name: (string) $form['name'],
                identifier: (string) $form['identifier'],
                description: null,
                status: WebForm::STATUS_PUBLISHED,
                schema: FormSchema::fromArray($form['schema']),
                settings: FormSettings::fromArray($form['settings']),
                actions: FormAction::listFromArray($form['actions']),
                revision: 1,
                publishedAt: null,
                submissionCount: 0,
                lastSubmissionAt: null,
                metadata: [],
                createdAt: '2026-01-01T00:00:00+00:00',
                updatedAt: null,
            );
            $forms[CreationPlan::FORM_REF . $form['key']] = $web->toRenderable();
        }

        return $forms;
    }
}
