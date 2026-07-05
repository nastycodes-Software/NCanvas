<?php

declare(strict_types=1);

namespace NCanvas\Engine\Services;

use NCanvas\Engine\Document\DocumentBindingResolver;
use NCanvas\Engine\Document\DocumentLocalizer;
use NCanvas\Engine\Document\PageDocument;
use NCanvas\Engine\Domain\WebThemeDefinition;
use NCanvas\Engine\Repositories\WebsiteRepositoryContract;
use NCanvas\Engine\Repositories\WebThemeRepositoryContract;
use NCanvas\Engine\Runtime\InteractionRuntime;
use NCanvas\Engine\Support\WebLocalization;

/**
 * One preview for every authorable artifact.
 *
 * A Component, a Page Template and a Page are three authoring contexts over the
 * same document model, so "show me this for real" has to mean the same thing in
 * all three: the production renderer, under a real Theme, with bindings
 * resolved. Pages have their own path because they carry navigation, global
 * chrome and real SEO; a Component or a Page Template has none of those, and
 * everything they *do* share lives here rather than being written twice.
 *
 * A preview is never the published thing: it is always `noindex`, and managed
 * Forms render in preview mode so nothing can be submitted from it.
 */
final class WebArtifactPreviewRenderer
{
    public function __construct(
        private readonly WebDocumentRenderer $renderer,
        private readonly WebThemeRepositoryContract $themes,
        private readonly ?WebThemeFontResolver $fontResolver = null,
        private readonly ?WebsiteRepositoryContract $websites = null,
        private readonly ?\NCanvas\Engine\Repositories\WebDataSetRepositoryContract $dataSets = null,
        private readonly ?\NCanvas\Engine\Repositories\WebWebsiteThemeRepositoryContract $websiteThemes = null,
    ) {
    }

    /**
     * The website an artifact previews *as*: the first one its usages name.
     *
     * A Component or a Page Template belongs to the workspace, but what it
     * shows on a Page depends on that Page's website — its data sets fill the
     * `data.*` bindings, its menus fill the nav elements. Previewing with the
     * website the artifact is actually used by is what makes the preview show
     * what the Pages show; without it every bound value falls back to its
     * authored placeholder and every menu to a notice, and the artifact looks
     * unlike every Page made from it.
     *
     * @param list<array{type: string, id: string, website_id?: ?string}> $usages
     */
    public static function websiteFromUsages(array $usages): ?string
    {
        foreach ($usages as $usage) {
            $candidate = ($usage['type'] ?? null) === 'website' ? ($usage['id'] ?? null) : ($usage['website_id'] ?? null);
            if (is_string($candidate) && $candidate !== '') {
                return $candidate;
            }
        }

        return null;
    }

    /**
     * The `data.*` scope of a website: every data set by identifier.
     *
     * @return array<string, mixed>
     */
    public function dataContext(?string $websiteId): array
    {
        if ($websiteId === null || $this->dataSets === null) {
            return [];
        }
        $context = [];
        foreach ($this->dataSets->findByWebsite($websiteId) as $set) {
            $context[$set->identifier] = $set->data;
        }

        return $context;
    }

    /**
     * @param array<string, mixed> $bindingContext
     * @param string $runtimeContext which authoring surface this preview is for
     * @param string|null $locale the language to preview in; the workspace default when null
     * @param string|null $websiteId the website to preview as — its data fills `data.*`, its menus the nav elements
     * @param WebThemeDefinition|null $theme the Theme themeDefinition() already chose for these arguments — a caller
     *   that merged variant classes under it passes it, so the classes and the CSS come from one and the same Theme
     */
    public function render(
        PageDocument $document,
        string $workspaceId,
        ?string $themeId,
        string $title,
        array $bindingContext = [],
        string $runtimeContext = InteractionRuntime::CONTEXT_PREVIEW,
        ?string $locale = null,
        ?string $websiteId = null,
        bool $still = false,
        ?WebThemeDefinition $theme = null,
    ): string {
        $locales = $this->workspaceLocales($workspaceId);
        $locale = $locale !== null && in_array($locale, $locales, true) ? $locale : $locales[0];
        if ($websiteId !== null && !array_key_exists('data', $bindingContext)) {
            $bindingContext['data'] = $this->dataContext($websiteId);
        }

        // An artifact translates by the same rule as a Page: `$i18n` overlays
        // are applied before its bindings resolve, so a preview shows the words
        // a visitor of that language would read.
        $document = DocumentLocalizer::localize($document, $locale);
        $resolved = DocumentBindingResolver::resolve($document, $bindingContext + self::localeContext($locales, $locale));

        return $this->renderer->renderDocument($resolved, [
            'title' => $title,
            'description' => '',
            'robots' => 'noindex, nofollow',
        ], [
            'theme_definition' => ($theme ?? $this->themeDefinition($workspaceId, $themeId, $websiteId))->toArray(),
            'lang' => $locale,
            'locale' => $locale,
            'locale_default' => $locale === $locales[0],
            'form_preview' => true,
            'runtime_context' => $runtimeContext,
            'website_id' => $websiteId,
            'workspace_id' => $workspaceId,
            // A still ships no runtime: the artifact as a picture, for a library preview.
            'still' => $still,
        ]);
    }

    /**
     * The Theme a preview should use: the one the artifact names, else the
     * Theme of the website it previews as, else the workspace default, else
     * nothing — matching what an unassigned artifact actually gets when it is
     * placed on a Page.
     *
     * A caller that resolves Components for a preview merges their variant
     * classes under this same Theme (WebComponentResolver::resolve()), so it
     * asks here rather than choosing a Theme of its own.
     *
     * The rule is WebDocumentService::loadEffectiveTheme()'s, so a preview
     * wears what the Pages wear: whenever the Theme it ends up with is the one
     * assigned to that website, the website's own overrides (its Theme
     * Settings) apply on top — the colours it renders with and the tokens its
     * variant classes merge under alike.
     *
     * @param string|null $websiteId the website the artifact previews as
     */
    public function themeDefinition(string $workspaceId, ?string $themeId, ?string $websiteId = null): WebThemeDefinition
    {
        $websiteTheme = $websiteId !== null ? $this->websiteThemes?->findByWebsite($websiteId) : null;
        if ($websiteTheme !== null && $websiteTheme->workspaceId !== $workspaceId) {
            $websiteTheme = null;
        }
        // An artifact that names no Theme previews under the Theme of the website
        // it previews as — what it wears on that website's Pages.
        $themeId ??= $websiteTheme?->themeId;
        $theme = $themeId !== null ? $this->themes->findById($themeId) : null;
        if ($theme === null || $theme->workspaceId !== $workspaceId || !$theme->enabled) {
            $theme = $this->themes->findDefaults($workspaceId)[0] ?? null;
        }
        if ($theme === null || !$theme->enabled) {
            return WebThemeDefinition::empty();
        }
        $definition = $theme->definition;
        if ($websiteTheme !== null && $websiteTheme->themeId === $theme->id && $websiteTheme->overrides !== []) {
            $definition = $definition->withOverride($websiteTheme->overrides);
        }

        return $this->fontResolver?->resolve($workspaceId, $definition) ?? $definition;
    }

    /**
     * The languages a workspace's websites offer, default first.
     *
     * A Component or a Page Template belongs to the workspace rather than to one
     * website, so the languages it can be placed into are all of them. Without
     * this the preview would have to invent a single locale, and an artifact
     * that repeats over the locale list — a language switcher does exactly that
     * — would preview as one entry, or as none.
     *
     * @return non-empty-list<string>
     */
    public function workspaceLocales(string $workspaceId): array
    {
        $locales = [];
        foreach ($this->websites?->findByWorkspace($workspaceId) ?? [] as $website) {
            foreach (WebLocalization::locales($website) as $code) {
                if (!in_array($code, $locales, true)) {
                    $locales[] = $code;
                }
            }
        }

        return $locales === [] ? ['en'] : $locales;
    }

    /**
     * Placeholder page facts for an artifact that is not on a Page yet.
     *
     * A Component or Page Template can bind to `page.*`, and a preview that
     * silently dropped those bindings would look nothing like the result. Naming
     * the placeholder after the artifact keeps the preview honest about which
     * values arrive from the Page later.
     *
     * @return array<string, mixed>
     */
    public static function placeholderPageContext(string $title): array
    {
        return [
            'page.title' => $title,
            'page.slug' => 'preview',
            'page.path' => '/preview',
            'page.description' => 'Preview — page values arrive from the Page this is placed on.',
            'page.seo_title' => $title,
            'page.seo_description' => '',
        ];
    }

    /**
     * The locale facts a Page would contribute, in the same shape.
     *
     * `page.locales` is what a language switcher repeats over. It is filled in
     * here rather than by the caller so that every artifact preview has it, and
     * an explicit context from a real Page always wins.
     *
     * @param non-empty-list<string> $locales
     * @return array<string, mixed>
     */
    public static function localeContext(array $locales, string $locale): array
    {
        $entries = [];
        foreach ($locales as $code) {
            $entries[] = [
                'code' => $code,
                'label' => WebLocalization::label($code),
                'name' => WebLocalization::displayName($code),
                'url' => WebLocalization::localizePath('/preview', $code, $locales[0]),
                'current' => $code === $locale,
            ];
        }

        return [
            'page.locale' => $locale,
            'page.url' => WebLocalization::localizePath('/preview', $locale, $locales[0]),
            'page.locales' => $entries,
        ];
    }
}
