<?php

declare(strict_types=1);

namespace NCanvas\Engine\Services;

use NCanvas\Engine\Document\DocumentNode;
use NCanvas\Engine\Document\PageDocument;
use NCanvas\Engine\Domain\WebThemeDefinition;
use NCanvas\Engine\Flowbite\FlowbiteRuntime;
use NCanvas\Engine\Forms\FormRenderer;
use NCanvas\Engine\Forms\FormRuntime;
use NCanvas\Engine\Forms\RenderableForm;
use NCanvas\Engine\Runtime\AnalyticsRuntime;
use NCanvas\Engine\Runtime\ConsentRuntime;
use NCanvas\Engine\Runtime\InteractionRuntime;
use NCanvas\Engine\Runtime\LiveRuntime;
use NCanvas\Engine\Runtime\MotionRuntime;
use NCanvas\Engine\Support\WebAssetUrlResolver;
use NCanvas\Engine\Tailwind\ComponentClasses;
use NCanvas\Engine\Tailwind\StyleToTailwindMigrator;
use NCanvas\Engine\Tailwind\TailwindCompiler;
use NCanvas\Engine\Tailwind\TailwindTheme;

/**
 * Production renderer for hierarchical page documents.
 *
 * Renders a PageDocument into semantic HTML plus its stylesheet.
 *
 * Design decisions:
 * - Styling is Tailwind, and only Tailwind. A node's `classes` string is the
 *   authoritative representation; component presentation comes from the shared
 *   resources/tailwind/components.json map; the stylesheet is produced by
 *   TailwindCompiler from exactly the classes this render emitted. There are no
 *   per-node generated classes, no inline styles and no hand-written CSS.
 * - Documents still carrying the pre-Tailwind `styles` maps are migrated on the
 *   way in, so legacy pages render through the same single path. The migrated
 *   classes are persisted the next time the document is saved.
 * - Every text output is escaped; every URL is scheme-whitelisted; class tokens
 *   are normalized by DocumentNode and can only reach CSS through the compiler.
 * - Editor mode adds stable data-node-id attributes for canvas targeting.
 */
final class WebDocumentRenderer
{
    /**
     * Device visibility expressed with native Tailwind variants, so hiding a
     * node uses the same breakpoint model as every other responsive decision.
     */
    private const VISIBILITY_CLASSES = [
        'desktop' => 'lg:hidden',
        'tablet' => 'md:max-lg:hidden',
        'mobile' => 'max-md:hidden',
    ];

    private WebThemeCompiler $themeCompiler;

    /**
     * Resolves a managed form reference into something renderable.
     *
     * Injected rather than looked up so the renderer keeps no repository
     * dependency, and so preview surfaces can resolve draft forms while the
     * production pipeline resolves only published ones. The third argument
     * is the workspace the rendered document belongs to (the `workspace_id`
     * render option), so a form of another workspace never renders.
     *
     * @var \Closure(string, bool, ?string): ?RenderableForm|null
     */
    private ?\Closure $formProvider = null;

    private FormRenderer $formRenderer;

    /** Set while rendering a tree; decides whether the form runtime is emitted. */
    private bool $renderedManagedForm = false;

    /** @var array{preview: bool, page_id: ?string, website_id: ?string, workspace_id: ?string} */
    private array $formContext = ['preview' => false, 'page_id' => null, 'website_id' => null, 'workspace_id' => null];

    /**
     * Resolves a nav element's menu identifier into its renderable items.
     *
     * Injected for the same reason the form provider is: the renderer stays
     * free of repositories, and every surface — canvas, preview, published page
     * — goes through the one resolution. The third argument is the locale being
     * rendered, so a menu can localize its labels and links.
     *
     * @var \Closure(string, string, ?string): ?array<string, mixed>|null
     */
    private ?\Closure $menuProvider = null;

    /** Languages written from right to left, with or without a region. */
    private const RTL_LANGUAGES = '~^(?:ar|arc|azb|ckb|dv|fa|he|ps|sd|ug|ur|yi)(?:[-_]|$)~i';

    /** Prop on a nav element that names the website menu it renders. */
    public const MENU_REFERENCE_PROP = 'menu';

    /**
     * Optional nav props through which the Component showing a menu styles it,
     * so one menu reads as a header bar, a mobile list and a footer column:
     * classes for every top-level link, for the links inside submenus (empty:
     * the link classes), for the submenu list itself, and how submenus open.
     */
    public const MENU_LINK_CLASS_PROP = 'menu_link_class';
    public const MENU_SUBLINK_CLASS_PROP = 'menu_sublink_class';
    public const MENU_SUBMENU_CLASS_PROP = 'menu_submenu_class';
    public const MENU_SUBMENU_PROP = 'menu_submenu';

    /**
     * `''` is the original presentation (every submenu listed and always
     * visible); `dropdown` opens a submenu while its link is hovered or
     * focused, CSS only; `inline` lists it indented under its link.
     */
    public const MENU_SUBMENU_STYLES = ['', 'dropdown', 'inline'];

    /** The chevron a dropdown link carries after its label; the opening tag's class is added per render. */
    private const MENU_CHEVRON = ' viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m4 6 4 4 4-4"/></svg>';

    /** Website whose menus a nav element resolves against. */
    private ?string $menuWebsiteId = null;

    /** Page currently being rendered, so a menu can mark its own link. */
    private ?string $currentPageId = null;

    /** Locale being rendered, so a menu can localize its labels and links. */
    private ?string $locale = null;

    /**
     * The theme mode a still shows (light, dark or system), so its theme
     * switches carry the marks the mode runtime would set; null for anything
     * that runs the runtime. See stillThemeMode().
     */
    private ?string $stillThemeSetting = null;

    /** Every class emitted during the current render, fed to the compiler. */
    private ComponentClasses $componentClasses;

    /** @var array<string, true> */
    private array $usedClasses = [];

    /**
     * The runtime context of the tree being rendered, which decides how a
     * stored asset reference is written out ({@see WebAssetUrlResolver}).
     */
    private string $assetContext = InteractionRuntime::CONTEXT_PUBLIC;

    /**
     * Whether the tree being rendered marks its nodes for behaviour analytics.
     * Set for a page that carries the analytics runtime, and only there: a
     * page without analytics ships no node identities.
     */
    private bool $analyticsNodes = false;

    /**
     * The node types behaviour events are attributed to: what a visitor
     * reads, clicks, submits or scrolls past. A click inside one of these is
     * reported against it; text and decoration inside carry no identity of
     * their own.
     *
     * @var list<string>
     */
    private const ANALYTICS_NODE_TYPES = [
        'section', 'container', 'card', 'carousel', 'heading', 'link', 'button', 'image', 'video', 'embed', 'list',
        'accordion', 'faq', 'tabs', 'testimonial', 'pricing', 'cta', 'stats', 'logo-cloud',
    ];

    /** @var list<string> */
    private const ANALYTICS_ELEMENT_TAGS = [
        'a', 'button', 'form', 'input', 'select', 'textarea', 'section', 'header', 'footer', 'nav', 'main', 'article', 'aside',
        'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'img', 'video', 'details', 'summary', 'dialog', 'label',
    ];

    public function __construct(
        ?WebThemeCompiler $themeCompiler = null,
        ?FormRenderer $formRenderer = null,
        private readonly ?\NCanvas\Engine\Support\WebAssetStorage $assetStorage = null,
        private readonly ?WebAssetUrlResolver $assetUrls = null,
    ) {
        $this->themeCompiler = $themeCompiler ?? new WebThemeCompiler();
        $this->formRenderer = $formRenderer ?? new FormRenderer();
        $this->componentClasses = ComponentClasses::instance();
    }

    /**
     * A stored asset reference as the current render context must emit it.
     *
     * Every `src`, `poster`, `srcset` candidate, share image and stylesheet
     * `url()` passes through here; the renderer itself never decides whether a
     * URL is relative or absolute.
     */
    private function assetUrl(string $reference): string
    {
        return $this->assetUrls?->resolve($reference, $this->assetContext) ?? $reference;
    }

    private function assetSrcset(string $srcset): string
    {
        return $this->assetUrls?->resolveSrcset($srcset, $this->assetContext) ?? $srcset;
    }

    /**
     * Responsive attributes for an authored `<img>` whose `src` is a managed
     * asset: the width variants the storage keeps beside the original become
     * a `srcset`, the original's dimensions become `width`/`height` so the
     * layout is stable before the picture arrives, and a picture that is not
     * marked as urgent decodes asynchronously and loads lazily.
     *
     * Everything the author wrote wins: an authored `srcset`, `sizes`,
     * `width`, `height`, `loading` or `decoding` is never overridden.
     *
     * @param array<string, mixed> $attributes
     */
    private function responsiveImageAttributes(array $attributes): string
    {
        $src = trim((string) ($attributes['src'] ?? ''));
        $has = static fn (string $name): bool => isset($attributes[$name]) && trim((string) $attributes[$name]) !== '';
        $extra = '';
        $candidates = $this->assetStorage !== null && $src !== '' && !$has('srcset') ? $this->assetStorage->responsiveCandidates($src) : null;
        if ($candidates !== null && count($candidates['candidates']) > 1) {
            $srcset = implode(', ', array_map(fn (array $c): string => $this->assetUrl($c['url']) . ' ' . $c['width'] . 'w', $candidates['candidates']));
            $extra .= ' srcset="' . $this->escape($srcset) . '"';
            if (!$has('sizes')) {
                $extra .= ' sizes="100vw"';
            }
        }
        if ($candidates !== null && !$has('width') && !$has('height')) {
            $extra .= ' width="' . $candidates['width'] . '" height="' . $candidates['height'] . '"';
        }
        $urgent = strtolower(trim((string) ($attributes['fetchpriority'] ?? ''))) === 'high';
        if (!$has('loading') && !$urgent) {
            $extra .= ' loading="lazy"';
        }
        if (!$has('decoding')) {
            $extra .= ' decoding="async"';
        }

        return $extra;
    }

    /**
     * Record classes so the compiler emits their CSS.
     *
     * Collecting at render time is what makes the "authored class always has
     * CSS" invariant hold for database documents: the document is the class
     * source, and nothing can be rendered without passing through here.
     */
    private function collect(string $classes): string
    {
        foreach (preg_split('/\s+/', trim($classes)) ?: [] as $token) {
            if ($token !== '') {
                $this->usedClasses[$token] = true;
            }
        }

        return $classes;
    }

    /** Classes for a named sub-element, recorded in one step. */
    private function part(string $type, string $part): string
    {
        return $this->collect($this->componentClasses->part($type, $part));
    }

    /** @param (\Closure(string, bool, ?string): ?RenderableForm)|null $provider */
    public function setFormProvider(?\Closure $provider): void
    {
        $this->formProvider = $provider;
    }

    /** @param (\Closure(string, string, ?string): ?array<string, mixed>)|null $provider */
    public function setMenuProvider(?\Closure $provider): void
    {
        $this->menuProvider = $provider;
    }

    /**
     * Render options.
     *
     * @param array<string,mixed> $options {
     *   editor: bool add data-node-id attributes (default false)
     *   theme_definition: array<string,mixed> canonical resolved theme definition
     *   website_id: ?string website whose menus nav elements resolve against
     *   workspace_id: ?string workspace the document belongs to; managed forms resolve in it only
     *   current_page_id: ?string page being rendered, so a menu can mark its link
     *   locale: ?string locale being rendered, so menus and the runtime can localize
     *   lang: string document language
     *   analytics: ?array the analytics runtime's configuration; present means the page ships it
     *   commerce: ?array the storefront runtime's configuration; shipped when the page carries a shop hook
     *   still: bool a picture — no runtime at all, its theme mode stated in the markup
     *   theme_mode: ?string the mode a still shows (light, dark, system); the theme's default when absent
     * }
     * @return array{html: string, css: string}
     */
    public function renderFragment(PageDocument $document, array $options = []): array
    {
        $editor = (bool) ($options['editor'] ?? false);
        $this->stillThemeSetting = $editor ? null : (self::stillThemeMode($options)['setting'] ?? null);

        // The context is stated by the caller; an editor fragment that states
        // none is a Builder surface, everything else defaults to the public page.
        $this->assetContext = isset($options['runtime_context'])
            ? InteractionRuntime::context($options['runtime_context'])
            : ($editor ? InteractionRuntime::CONTEXT_BUILDER : InteractionRuntime::CONTEXT_PUBLIC);

        $this->renderedManagedForm = false;
        $this->usedClasses = [];
        $this->analyticsNodes = !$editor && is_array($options['analytics'] ?? null);
        $this->formContext = [
            'preview' => (bool) ($options['form_preview'] ?? $editor),
            'page_id' => is_string($options['page_id'] ?? null) ? $options['page_id'] : null,
            'website_id' => is_string($options['website_id'] ?? null) ? $options['website_id'] : null,
            'workspace_id' => is_string($options['workspace_id'] ?? null) && $options['workspace_id'] !== '' ? $options['workspace_id'] : null,
        ];
        $this->menuWebsiteId = is_string($options['website_id'] ?? null) ? $options['website_id'] : null;
        $this->currentPageId = is_string($options['current_page_id'] ?? null) ? $options['current_page_id'] : null;
        $this->locale = is_string($options['locale'] ?? null) && $options['locale'] !== '' ? $options['locale'] : null;

        $definition = WebThemeDefinition::fromArray(is_array($options['theme_definition'] ?? null)
            ? $options['theme_definition']
            : WebThemeDefinition::empty()->toArray());
        $theme = $definition->toTailwindTheme();
        $compiler = new TailwindCompiler($theme);

        $document = self::ensureTailwind($document, $theme);
        $body = $this->renderNode($document->root, $editor);
        // A *still* is the document as a picture — the Component library's
        // previews — so it ships no runtime at all: nothing to scroll, reveal
        // or open, and nothing a sandboxed frame would refuse to run. The
        // Builder canvas brings its own runtime and ships none either.
        $scripts = !$editor && !(bool) ($options['still'] ?? false);
        if ($this->renderedManagedForm && $scripts) {
            // Emitted once per rendered tree, after the markup it drives.
            $body .= FormRuntime::script();
        }
        // Flowbite's own vanilla runtime, and only when the page actually uses a
        // behaviour hook — so a page of plain content ships no interaction JS.
        if ($scripts && FlowbiteRuntime::isNeededFor($body)) {
            $body .= '<script data-ncanvas-flowbite>' . FlowbiteRuntime::script() . '</script>';
        }
        // The motion runtime (scroll choreography with Lenis) ships
        // only for a page that carries a `data-nc-motion*` hook, and before the
        // interaction runtime: when it owns the page's scrolling, the
        // interaction runtime's own inertia and anchor easing stand down.
        $motion = $scripts && MotionRuntime::isNeededFor($body);
        if ($motion) {
            $body .= '<script data-ncanvas-motion-vendor>' . MotionRuntime::libraries() . '</script>'
                . '<script data-ncanvas-motion>' . MotionRuntime::script() . '</script>';
        }
        // The live runtime (running system graphs, the assembly pass, the
        // inspect layer, stage bars) ships only for a page that carries a
        // `data-nc-live*` hook. It depends on neither of its neighbours.
        $live = $scripts && LiveRuntime::isNeededFor($body);
        if ($live) {
            $body .= '<script ' . LiveRuntime::SCRIPT_MARKER . '>' . LiveRuntime::script() . '</script>';
        }
        // The declarative interaction runtime (reveals, scroll state, inertia
        // scrolling, theme-mode and locale switches) follows the same rule: it
        // ships only when an element carries one of its `data-nc-*` hooks.
        $interactions = $scripts && InteractionRuntime::isNeededFor($body);
        if ($interactions) {
            $body .= '<script data-ncanvas-interactions>' . InteractionRuntime::script() . '</script>';
        }
        // The consent runtime (analytics opt-in) ships only for a page that
        // carries a `data-nc-consent` host, after the runtimes it may consult.
        $consent = $scripts && ConsentRuntime::isNeededFor($body);
        if ($consent) {
            $body .= '<script data-ncanvas-consent>' . ConsentRuntime::script() . '</script>';
        }
        // Analytics is not keyed on the markup: a website that records gets
        // the runtime on every page. It comes last, after the runtimes whose
        // events it listens to.
        if ($this->analyticsNodes && $scripts) {
            $body .= AnalyticsRuntime::script($options['analytics']);
        }

        // Cascade order is the whole contract:
        //   fonts → theme variables → base layer → theme global rules → utilities
        // Theme rules and utilities have equal specificity, so utilities coming
        // last is what lets an authored class beat a theme rule without
        // !important — the same way an authored class beats a component default.
        $themeCss = $this->themeCompiler->compile($definition);
        $css = $themeCss['fonts']
            . $theme->toCss()
            . TailwindCompiler::baseLayer()
            . $themeCss['rules']
            . $themeCss['responsive']
            . (str_contains($body, 'nc-wordpress') ? file_get_contents(dirname(__DIR__, 2) . '/resources/wordpress.css') : '')
            . $compiler->compileUtilities(array_keys($this->usedClasses))
            . ($interactions ? InteractionRuntime::styles() : '')
            . ($motion ? MotionRuntime::styles() : '')
            . ($live ? LiveRuntime::styles() : '')
            . ($consent ? ConsentRuntime::styles() : '');
        // Theme fonts and `url()` backgrounds are asset references like any
        // other and resolve for the same context the markup did.
        $css = $this->assetUrls?->resolveCss($css, $this->assetContext) ?? $css;

        return ['html' => $body, 'css' => $css];
    }

    /**
     * Migrate a document that still carries the pre-Tailwind style maps.
     *
     * Rendering is the point every surface passes through, so migrating here
     * means a legacy page renders through the canonical path immediately
     * instead of waiting for someone to open and re-save it. The result is not
     * written back from the renderer; WebDocumentService persists it on the
     * next save, and `web:tailwind:migrate` converts stored documents in bulk.
     */
    public static function ensureTailwind(PageDocument $document, ?TailwindTheme $theme = null): PageDocument
    {
        if (!self::needsMigration($document->root)) {
            return $document;
        }

        return (new StyleToTailwindMigrator($theme))->migrateDocument($document);
    }

    public static function needsMigration(DocumentNode $node): bool
    {
        if ($node->styles !== [] || $node->responsiveStyles !== []) {
            return true;
        }
        foreach ($node->children as $child) {
            if (self::needsMigration($child)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Full standalone HTML document (production or preview).
     *
     * @param array<string,mixed> $seo {title, description, canonical_url, og_title, og_description, og_image, robots, favicon_url, apple_touch_icon, theme_color}
     * @param array<string,mixed> $options see renderFragment
     */
    public function renderDocument(PageDocument $document, array $seo, array $options = []): string
    {
        $fragment = $this->renderFragment($document, $options);
        $lang = is_string($options['lang'] ?? null) && $options['lang'] !== '' ? htmlspecialchars((string) $options['lang'], ENT_QUOTES) : 'en';

        $title = $this->escape((string) ($seo['title'] ?? 'Untitled'));
        $head = '<meta charset="utf-8">'
            . '<meta name="viewport" content="width=device-width, initial-scale=1">';
        if (($seo['description'] ?? '') !== '' && ($seo['description'] ?? null) !== null) {
            $head .= '<meta name="description" content="' . $this->escape((string) $seo['description']) . '">';
        }
        if (($seo['canonical_url'] ?? '') !== '' && ($seo['canonical_url'] ?? null) !== null) {
            $head .= '<link rel="canonical" href="' . $this->escapeUrl((string) $seo['canonical_url']) . '">';
        }
        if (($seo['robots'] ?? '') !== '') {
            $head .= '<meta name="robots" content="' . $this->escape((string) $seo['robots']) . '">';
        }
        foreach ([['og:title', $seo['og_title'] ?? null], ['og:description', $seo['og_description'] ?? null]] as [$property, $value]) {
            if (is_string($value) && $value !== '') {
                $head .= '<meta property="' . $property . '" content="' . $this->escape($value) . '">';
            }
        }
        if (is_string($seo['og_image'] ?? null) && $seo['og_image'] !== '') {
            $head .= '<meta property="og:image" content="' . $this->escapeUrl($this->assetUrl($seo['og_image'])) . '">';
        }
        // The rest of the card: what it is, where it lives, in which language
        // and under which name. `og:url` is the canonical address, made
        // absolute by the deployment like the canonical link itself.
        if (is_string($seo['og_type'] ?? null) && $seo['og_type'] !== '') {
            $head .= '<meta property="og:type" content="' . $this->escape($seo['og_type']) . '">';
        }
        if (is_string($seo['og_url'] ?? null) && $seo['og_url'] !== '') {
            $head .= '<meta property="og:url" content="' . $this->escapeUrl($seo['og_url']) . '">';
        }
        if (is_string($seo['site_name'] ?? null) && $seo['site_name'] !== '') {
            $head .= '<meta property="og:site_name" content="' . $this->escape($seo['site_name']) . '">';
        }
        if (is_string($seo['og_locale'] ?? null) && $seo['og_locale'] !== '') {
            $head .= '<meta property="og:locale" content="' . $this->escape($seo['og_locale']) . '">';
            foreach (is_array($seo['og_locale_alternates'] ?? null) ? $seo['og_locale_alternates'] : [] as $alternateLocale) {
                if (is_string($alternateLocale) && $alternateLocale !== '') {
                    $head .= '<meta property="og:locale:alternate" content="' . $this->escape($alternateLocale) . '">';
                }
            }
        }
        if (is_string($seo['twitter_card'] ?? null) && $seo['twitter_card'] !== '') {
            $head .= '<meta name="twitter:card" content="' . $this->escape($seo['twitter_card']) . '">';
        }
        if (is_string($seo['favicon_url'] ?? null) && $seo['favicon_url'] !== '') {
            $head .= '<link rel="icon" href="' . $this->escapeUrl($this->assetUrl($seo['favicon_url'])) . '">';
        }
        // The icon a phone puts on its home screen (a square PNG, 180 px), and
        // the colour its browser paints the address bar in.
        if (is_string($seo['apple_touch_icon'] ?? null) && $seo['apple_touch_icon'] !== '') {
            $head .= '<link rel="apple-touch-icon" href="' . $this->escapeUrl($this->assetUrl($seo['apple_touch_icon'])) . '">';
        }
        if (is_string($seo['theme_color'] ?? null) && preg_match('/^#[0-9a-fA-F]{3,8}$/', $seo['theme_color']) === 1) {
            $head .= '<meta name="theme-color" content="' . $seo['theme_color'] . '">';
        }
        // Every locale a page exists in is announced, so search engines pair the
        // translations instead of treating them as duplicates.
        foreach (is_array($seo['alternates'] ?? null) ? $seo['alternates'] : [] as $alternate) {
            if (is_array($alternate) && is_string($alternate['locale'] ?? null) && is_string($alternate['url'] ?? null)) {
                $head .= '<link rel="alternate" hreflang="' . $this->escape($alternate['locale']) . '" href="' . $this->escapeUrl($alternate['url']) . '">';
            }
        }
        if (is_string($seo['alternate_default'] ?? null) && $seo['alternate_default'] !== '') {
            $head .= '<link rel="alternate" hreflang="x-default" href="' . $this->escapeUrl($seo['alternate_default']) . '">';
        }
        // What a search engine reads about the site, the page and the entity
        // of a dynamic page (a product and its offer) — one node or a
        // `@graph`. JSON_HEX_TAG keeps "</script>" in a text inert.
        if (is_array($seo['structured_data'] ?? null) && $seo['structured_data'] !== []) {
            $data = $seo['structured_data'];
            $withAsset = function (array $node): array {
                if (is_string($node['image'] ?? null) && $node['image'] !== '') {
                    $node['image'] = $this->assetUrl($node['image']);
                }

                return $node;
            };
            $data = $withAsset($data);
            if (is_array($data['@graph'] ?? null)) {
                $data['@graph'] = array_map(static fn (mixed $node): mixed => is_array($node) ? $withAsset($node) : $node, $data['@graph']);
            }
            $json = json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP);
            if (is_string($json)) {
                $head .= '<script type="application/ld+json">' . $json . '</script>';
            }
        }

        // A theme with modes applies the visitor's choice before the first paint.
        $themeDefinition = is_array($options['theme_definition'] ?? null) ? $options['theme_definition'] : [];
        // A still runs no script, so it shows its mode as the markup states it
        // instead of shipping the bootstrap a sandbox refuses.
        $still = self::stillThemeMode($options);
        if (is_array($themeDefinition['modes'] ?? null)) {
            $head .= '<meta name="color-scheme" content="light dark">';
            if ($still === null) {
                $head .= InteractionRuntime::themeModeBootstrap((string) ($themeDefinition['modes']['default'] ?? 'light'));
            }
        } elseif (($themeDefinition['tokens']['ui.scheme']['value'] ?? null) === 'dark') {
            // A theme that is dark and nothing else: the browser draws its own controls (a date picker, a scrollbar) for it.
            $head .= '<meta name="color-scheme" content="dark">';
        }

        $htmlAttributes = ' lang="' . $lang . '"' . (preg_match(self::RTL_LANGUAGES, $lang) === 1 ? ' dir="rtl"' : '');
        if ($still !== null) {
            $htmlAttributes .= ($still['effective'] === 'dark' ? ' class="dark"' : '')
                . ' data-nc-theme="' . $still['effective'] . '" style="color-scheme:' . $still['effective'] . '" data-nc-theme-mode="' . $still['setting'] . '"';
        }
        // The environment this document renders into decides its navigation
        // policy; the runtime reads it from here and nowhere else.
        $htmlAttributes .= ' ' . InteractionRuntime::CONTEXT_ATTRIBUTE . '="'
            . InteractionRuntime::context($options['runtime_context'] ?? null) . '"';
        // The website's own origin, so that a link written as a full address to
        // this very site is recognised as an internal one wherever the document
        // is rendered — a preview does not serve the site's domain.
        if (is_string($options['site_origin'] ?? null) && $options['site_origin'] !== '') {
            $htmlAttributes .= ' ' . InteractionRuntime::SITE_ORIGIN_ATTRIBUTE . '="'
                . $this->escape((string) $options['site_origin']) . '"';
        }
        if (is_string($options['locale'] ?? null) && $options['locale'] !== '') {
            $htmlAttributes .= ' data-nc-locale="' . $this->escape($options['locale']) . '"';
            if (($options['locale_default'] ?? false) === true) {
                $htmlAttributes .= ' data-nc-locale-default';
            }
        }

        // Header, navigation and footer are ordinary nodes in the document by
        // the time they get here — the website's chrome Components are composed
        // into the tree, not injected around it — so the body is exactly what
        // the document renders and nothing else.
        return \NCanvas\WordPressElement::withAssets('<!DOCTYPE html>'
            . '<html' . $htmlAttributes . '>'
            . '<head>' . $head . '<title>' . $title . '</title>'
            . '<style data-ncanvas-document>' . $fragment['css'] . '</style>'
            . '</head>'
            . '<body>'
            . '<main data-page-main>' . $fragment['html'] . '</main>'
            . '</body></html>');
    }

    /**
     * The theme mode a still states instead of running the mode runtime.
     *
     * A still ships no script, so what the runtime does on load is written
     * into the markup: `<html>` carries the mode, and each theme switch the
     * `data-nc-theme-active` mark and `aria-pressed` state of the one that
     * matches — the mark a switch hides or highlights itself by
     * (`data-[nc-theme-active]:hidden`). The mode is the caller's `theme_mode`
     * when it asks for one (the wizard pictures a plan in either appearance),
     * else the theme's default; `system` shows light, as there is no visitor.
     *
     * @param array<string, mixed> $options
     * @return array{setting: string, effective: string}|null null unless this is a still of a theme with modes
     */
    private static function stillThemeMode(array $options): ?array
    {
        $definition = is_array($options['theme_definition'] ?? null) ? $options['theme_definition'] : [];
        if (!(bool) ($options['still'] ?? false) || !is_array($definition['modes'] ?? null)) {
            return null;
        }
        $setting = $options['theme_mode'] ?? $definition['modes']['default'] ?? 'light';
        $setting = in_array($setting, ['light', 'dark', 'system'], true) ? $setting : 'light';

        return ['setting' => $setting, 'effective' => $setting === 'dark' ? 'dark' : 'light'];
    }

    // ── Node rendering ──────────────────────────────────────────

    private function renderNode(DocumentNode $node, bool $editor): string
    {
        if ($node->type === 'page') {
            $children = '';
            foreach ($node->children as $child) {
                $children .= $this->renderNode($child, $editor);
            }

            return $children;
        }

        $attrs = $editor ? ' data-node-id="' . $this->escape($node->id) . '"' . $this->selectionAttributes($node) : '';
        if ($this->analyticsNodes && $this->carriesAnalyticsIdentity($node)) {
            $attrs .= ' ' . AnalyticsRuntime::NODE_ATTRIBUTE . '="' . $this->escape($node->id) . '"';
        }
        $visibilityClasses = '';
        foreach (['desktop', 'tablet', 'mobile'] as $device) {
            if (($node->visibility[$device] ?? true) === false) {
                $visibilityClasses .= ' ' . self::VISIBILITY_CLASSES[$device];
            }
        }


        // Hook classes carry no styling of their own; they exist so themes and
        // integrations can target a node by type, tag or component identity.
        $hooks = 'nc nc-' . $this->sanitizeToken($node->type);
        if ($node->type === 'element') {
            $hooks .= ' nc-html-' . $this->sanitizeToken((string) ($node->props['tag'] ?? 'div'));
        }
        if (is_string($node->metadata['component_identifier'] ?? null) && $node->metadata['component_identifier'] !== '') {
            $hooks .= ' nc-component nc-component--' . $this->sanitizeToken($node->metadata['component_identifier']);
        }

        // Component defaults first, the author's classes last: same-slot
        // conflicts resolve in the author's favour without !important.
        $classes = trim($hooks
            . ' ' . $this->componentClasses->forNode($node)
            . $visibilityClasses
            . ' ' . $node->classes);
        $classes = $this->collect((string) preg_replace('/\s+/', ' ', $classes));

        $inner = '';
        foreach ($node->children as $child) {
            $inner .= $this->renderNode($child, $editor);
        }

        return match ($node->type) {
            'element' => $this->renderElement($node, $classes, $attrs, $inner),
            'section' => '<section class="' . $classes . '"' . $attrs . '>' . $inner . '</section>',
            'container', 'stack', 'grid', 'card', 'carousel' => '<div class="' . $classes . '"' . $attrs . '>' . $inner . '</div>',
            'heading' => $this->renderHeading($node, $classes, $attrs),
            'text' => $this->paragraph('<p class="' . $classes . '"' . $attrs . '>', $this->text($node), 'p'),
            'link' => '<a class="' . $classes . '" href="' . $this->escapeUrl((string) ($node->props['url'] ?? '#')) . '"' . $attrs . '>' . $this->text($node) . '</a>',
            'list' => $this->renderList($node, $classes, $attrs),
            'image' => $this->renderImage($node, $classes, $attrs),
            'video' => $this->renderVideo($node, $classes, $attrs),
            'embed' => $this->renderEmbed($node, $classes, $attrs),
            'wordpress' => '<div class="' . $classes . '"' . $attrs . '>' . \NCanvas\WordPressElement::render((string) ($node->props['kind'] ?? 'html'), (string) ($node->props['code'] ?? '')) . '</div>',
            'icon' => $this->renderIcon($node, $classes, $attrs),
            'button' => '<a class="' . $classes . '" href="' . $this->escapeUrl((string) ($node->props['url'] ?? '#')) . '"' . $attrs . '>' . $this->text($node) . '</a>',
            'divider' => '<hr class="' . $classes . '"' . $attrs . '>',
            'spacer' => '<div class="' . $classes . '" aria-hidden="true"' . $attrs . '></div>',
            'accordion', 'faq' => $this->renderAccordion($node, $classes, $attrs, $inner),
            'tabs' => '<div class="' . $classes . '"' . $attrs . '>' . $inner . '</div>',
            'testimonial' => $this->renderTestimonial($node, $classes, $attrs),
            'pricing' => $this->renderPricing($node, $classes, $attrs),
            'cta' => $this->renderCta($node, $classes, $attrs),
            'stats' => $this->renderStats($node, $classes, $attrs),
            'logo-cloud' => $this->renderLogoCloud($node, $classes, $attrs),
            // A Page Template's content position. It is editor chrome, not
            // content: outside the Builder it renders nothing at all, so a Page
            // or a template preview shows exactly what a visitor would get.
            \NCanvas\Engine\Document\ArtifactDocumentPolicy::TEMPLATE_CONTENT_TYPE => $editor
                ? '<div class="' . $classes . '"' . $attrs . ' data-part="template-content"><span class="'
                    . $this->part(\NCanvas\Engine\Document\ArtifactDocumentPolicy::TEMPLATE_CONTENT_TYPE, 'label')
                    . '">Page Content</span></div>'
                : '',
            default => $inner !== '' ? '<div class="' . $classes . '"' . $attrs . '>' . $inner . '</div>' : '',
        };
    }

    /**
     * Whether a node is one behaviour analytics attributes events to.
     *
     * The identity is the node's own id, which is stable across renders and
     * across publishes as long as the author keeps the node — so a heatmap
     * recorded last month still lands on the same button today.
     */
    private function carriesAnalyticsIdentity(DocumentNode $node): bool
    {
        if ($node->type === 'element') {
            return in_array(strtolower(trim((string) ($node->props['tag'] ?? 'div'))), self::ANALYTICS_ELEMENT_TAGS, true)
                || isset($node->props['form_id']);
        }

        return in_array($node->type, self::ANALYTICS_NODE_TYPES, true);
    }

    /**
     * Selection metadata a resolved node carries, so an editor can trace a DOM
     * element back to the Component and master node it came from. Emitted in
     * editor mode only: a published page carries none of it.
     */
    private function selectionAttributes(DocumentNode $node): string
    {
        $attrs = '';
        $identifier = $node->metadata['component_identifier'] ?? null;
        if (is_string($identifier) && $identifier !== '') {
            $attrs .= ' data-nc-component="' . $this->escape($identifier) . '"';
        }
        $master = $node->metadata['master_node_id'] ?? null;
        if (is_string($master) && $master !== '' && $master !== $node->id) {
            $attrs .= ' data-nc-master-node="' . $this->escape($master) . '"';
        }

        return $attrs;
    }

    private function text(DocumentNode $node): string
    {
        $text = (string) ($node->props['text'] ?? '');

        return isset($node->metadata['foreign_text'])
            ? str_replace('[', '&#91;', $this->escape($text))
            : \NCanvas\WordPressElement::text($text);
    }

    /** A browser ends a paragraph at the first block inside it, and a shortcode may bring one. */
    private function paragraph(string $open, string $inner, string $tag): string
    {
        if ($tag === 'p' && preg_match('~<(?:address|article|aside|blockquote|div|dl|fieldset|figure|footer|form|h[1-6]|header|hr|main|nav|ol|p|pre|section|table|ul)\b~i', $inner) === 1) {
            return '<div' . substr($open, 2) . $inner . '</div>';
        }

        return $open . $inner . '</' . $tag . '>';
    }

    private function renderElement(DocumentNode $node, string $classes, string $editorAttributes, string $inner): string
    {
        $tag = strtolower(trim((string) ($node->props['tag'] ?? 'div')));
        if (!\NCanvas\Engine\Document\HtmlElementCatalog::supports($tag)) {
            $tag = 'div';
        }

        // A <form> element bound to a managed form is the native behavioural
        // capability that lets a Component render an NCanvas Form: the element
        // stays an ordinary authored element, but its body is owned by the form.
        if ($tag === 'form') {
            $managed = $this->renderManagedForm($node, $classes, $editorAttributes);
            if ($managed !== null) {
                return $managed;
            }
        }

        // A <nav> element naming a website menu is filled in by Navigation, for
        // the same reason a <form> naming a Form is: the element stays authored
        // and styleable, but what it lists is owned elsewhere.
        if ($tag === 'nav') {
            $menu = $this->renderNavMenu($node, $classes, $editorAttributes);
            if ($menu !== null) {
                return $menu;
            }
        }

        $attributes = is_array($node->props['attributes'] ?? null) ? $node->props['attributes'] : [];
        $rendered = '';
        $targetBlank = false;
        $hasRel = false;
        // A still marks its theme switches the way the runtime would on load.
        $themeSwitchActive = false;
        if ($this->stillThemeSetting !== null) {
            $switchMode = null;
            foreach ($attributes as $name => $value) {
                if (is_string($name) && strtolower(trim($name)) === 'data-nc-theme-mode' && is_scalar($value)) {
                    $switchMode = (string) $value;
                }
            }
            if ($switchMode !== null) {
                $themeSwitchActive = $switchMode === $this->stillThemeSetting;
                $attributes = array_filter($attributes, static fn (mixed $key): bool => !is_string($key) || strtolower(trim($key)) !== 'aria-pressed', ARRAY_FILTER_USE_KEY);
                $attributes['aria-pressed'] = $themeSwitchActive ? 'true' : 'false';
            }
        }
        foreach ($attributes as $name => $value) {
            if (!is_string($name)) {
                continue;
            }
            $name = strtolower(trim($name));
            if (!\NCanvas\Engine\Document\HtmlElementCatalog::allowsAttribute($tag, $name)) {
                continue;
            }
            if ($name === 'target' && (string) $value === '_blank') {
                $targetBlank = true;
            }
            if ($name === 'rel') {
                $hasRel = true;
            }
            if (\NCanvas\Engine\Document\HtmlElementCatalog::isBooleanAttribute($name)) {
                if ($value === true || $value === 1 || $value === '1' || $value === $name) {
                    $rendered .= ' ' . $name;
                }
                continue;
            }
            // A bound value may be structured — a product's variants on the
            // storefront host — and a `data-*` attribute is where a runtime
            // reads such a thing as JSON. Nowhere else is a structure an attribute.
            if (is_array($value)) {
                if (!str_starts_with($name, 'data-')) {
                    continue;
                }
                $value = json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: '';
            }
            if ($value === null || $value === '') {
                // An empty alt is the decorative-image marker and must stay; every other empty attribute renders nothing.
                if ($tag === 'img' && $name === 'alt') {
                    $rendered .= ' alt=""';
                }
                continue;
            }
            $safeValue = (string) $value;
            if (\NCanvas\Engine\Document\HtmlElementCatalog::isUrlAttribute($name)) {
                $safeValue = $this->assetUrl($this->sanitizeUrl($safeValue));
            } elseif ($name === 'srcset') {
                $safeValue = $this->sanitizeSrcset($safeValue);
                if ($safeValue === '') {
                    continue;
                }
                $safeValue = $this->assetSrcset($safeValue);
            }
            $rendered .= ' ' . $name . '="' . $this->escape($safeValue) . '"';
        }
        if ($tag === 'a' && $targetBlank && !$hasRel) {
            $rendered .= ' rel="noopener noreferrer"';
        }
        if ($tag === 'img') {
            // A post without a featured image, for one: visitors get no empty frame.
            if ($editorAttributes === '' && trim((string) ($attributes['src'] ?? '')) === '') {
                return '';
            }
            $rendered .= $this->responsiveImageAttributes($attributes);
        }
        if ($themeSwitchActive) {
            $rendered .= ' data-nc-theme-active=""';
        }

        // The `nc-html-<tag>` hook is already part of $classes; adding it again
        // here would duplicate it on every authored element.
        $classAttribute = ' class="' . $classes . '"';
        if (\NCanvas\Engine\Document\HtmlElementCatalog::isVoid($tag)) {
            return '<' . $tag . $classAttribute . $rendered . $editorAttributes . '>';
        }
        $text = $this->text($node);

        return $this->paragraph('<' . $tag . $classAttribute . $rendered . $editorAttributes . '>', $text . $inner, $tag);
    }

    /**
     * Render the managed form a `form` element references, or null when the node
     * carries no reference and should render as a plain authored element.
     */
    private function renderManagedForm(DocumentNode $node, string $classes, string $editorAttributes): ?string
    {
        $formId = $node->props[\NCanvas\Engine\Services\WebFormUsageService::REFERENCE_PROP] ?? null;
        if (!is_string($formId) || $formId === '') {
            return null;
        }

        $form = $this->formProvider === null ? null : ($this->formProvider)($formId, $this->formContext['preview'], $this->formContext['workspace_id']);
        if ($form === null) {
            // A missing or unpublished form must never fail the page. It leaves a
            // visible, non-submittable placeholder so the gap is obvious in the
            // editor and harmless in production.
            $this->renderedManagedForm = true;

            return '<div class="' . $classes . ' nc-form-placeholder ' . $this->collect(\NCanvas\Engine\Tailwind\FormClasses::get('placeholder')) . '" data-part="form-placeholder" data-nc-missing-form="'
                . $this->escape($formId) . '"' . $editorAttributes . '>'
                . $this->escape(\NCanvas\t('web.forms.submit.placeholder', locale: $this->locale)) . '</div>';
        }

        $this->renderedManagedForm = true;
        // A form's class surface is finite and known, so the whole set is
        // collected in one step rather than threading a collector through the
        // form renderer.
        foreach (\NCanvas\Engine\Tailwind\FormClasses::allClasses() as $formClass) {
            $this->usedClasses[$formClass] = true;
        }

        return $this->formRenderer->render($form, [
            'preview' => $this->formContext['preview'],
            'locale' => $this->locale,
            'page_id' => $this->formContext['page_id'],
            'website_id' => $this->formContext['website_id'],
            'node_classes' => $classes,
            'node_attributes' => $editorAttributes,
        ]);
    }

    private function sanitizeSrcset(string $srcset): string
    {
        $safe = [];
        foreach (explode(',', $srcset) as $candidate) {
            $parts = preg_split('/\s+/', trim($candidate), 2);
            $url = $this->sanitizeUrl((string) ($parts[0] ?? ''));
            if ($url === '#' || $url === '') {
                continue;
            }
            $descriptor = trim((string) ($parts[1] ?? ''));
            if ($descriptor !== '' && preg_match('/^\d+(?:\.\d+)?[wx]$/', $descriptor) !== 1) {
                continue;
            }
            $safe[] = $url . ($descriptor !== '' ? ' ' . $descriptor : '');
        }

        return implode(', ', $safe);
    }

    private function renderHeading(DocumentNode $node, string $classes, string $attrs): string
    {
        $level = max(1, min(6, (int) ($node->props['level'] ?? 2)));

        return '<h' . $level . ' class="' . $classes . '"' . $attrs . '>' . $this->text($node) . '</h' . $level . '>';
    }

    private function renderImage(DocumentNode $node, string $classes, string $attrs): string
    {
        $src = trim((string) ($node->props['src'] ?? ''));
        $alt = $this->escape((string) ($node->props['alt'] ?? ''));
        if ($src === '') {
            return '<span class="' . $classes . ' ' . $this->part('image', 'placeholder') . '" role="img" aria-label="' . $alt . '"' . $attrs . '></span>';
        }

        return '<img class="' . $classes . '" src="' . $this->escapeUrl($this->assetUrl($src)) . '" alt="' . $alt . '" loading="lazy"' . $attrs . '>';
    }

    private function renderVideo(DocumentNode $node, string $classes, string $attrs): string
    {
        $src = trim((string) ($node->props['src'] ?? ''));
        if ($src === '') {
            return '<div class="' . $classes . ' ' . $this->part('image', 'placeholder') . '" role="img" aria-label="Video placeholder"' . $attrs . '></div>';
        }
        $poster = trim((string) ($node->props['poster'] ?? ''));
        $autoplay = !empty($node->props['autoplay']) ? ' autoplay' : '';
        $loop = !empty($node->props['loop']) ? ' loop' : '';
        $muted = !empty($node->props['muted']) ? ' muted' : '';
        $controls = !empty($node->props['controls']) ? ' controls' : '';
        $posterAttr = $poster !== '' ? ' poster="' . $this->escapeUrl($this->assetUrl($poster)) . '"' : '';

        return '<video class="' . $classes . '"' . $attrs . $posterAttr . $autoplay . $loop . $muted . $controls . '>'
            . '<source src="' . $this->escapeUrl($this->assetUrl($src)) . '">'
            . '</video>';
    }

    private function renderEmbed(DocumentNode $node, string $classes, string $attrs): string
    {
        $url = trim((string) ($node->props['url'] ?? ''));
        if ($url === '') {
            return '<div class="' . $classes . ' ' . $this->part('image', 'placeholder') . '" role="img" aria-label="Embed placeholder"' . $attrs . '></div>';
        }
        $title = $this->escape((string) ($node->props['title'] ?? 'Embedded content'));

        // The aspect ratio comes from the component class map, so an author can
        // override it with an ordinary `aspect-*` utility.
        return '<div class="' . $classes . '"' . $attrs . '>'
            . '<iframe class="' . $this->part('embed', 'frame') . '" src="' . $this->escapeUrl($url) . '" allowfullscreen title="' . $title . '"></iframe>'
            . '</div>';
    }

    private function renderIcon(DocumentNode $node, string $classes, string $attrs): string
    {
        $name = strtolower(trim((string) ($node->props['name'] ?? 'star')));
        $paths = [
            'star' => 'M12 2.5l2.9 5.88 6.49.94-4.7 4.58 1.11 6.47L12 17.32l-5.8 3.05 1.11-6.47-4.7-4.58 6.49-.94L12 2.5z',
            'check' => 'M9.2 16.2L4.8 11.8l-1.6 1.6 6 6L21 7.6 19.4 6z',
            'heart' => 'M12 21s-8-4.7-8-11a4.5 4.5 0 018-2.8A4.5 4.5 0 0120 10c0 6.3-8 11-8 11z',
        ];
        $path = $paths[$name] ?? $paths['star'];

        return '<span class="' . $classes . '"' . $attrs . ' role="img" aria-label="' . $this->escape($name) . '">'
            . '<svg viewBox="0 0 24 24" fill="currentColor" width="100%" height="100%" aria-hidden="true"><path d="' . $path . '"/></svg>'
            . '</span>';
    }

    private function renderList(DocumentNode $node, string $classes, string $attrs): string
    {
        $items = is_array($node->props['items'] ?? null) ? $node->props['items'] : [];
        $style = $this->safeEnum((string) ($node->props['style'] ?? 'checkmark'), ['checkmark', 'bullet', 'numbered'], 'checkmark');
        $tag = $style === 'numbered' ? 'ol' : 'ul';

        // The checkmark is a real element rather than a `::before`, which is
        // what lets the whole list be expressed in utilities.
        $itemClass = $style === 'checkmark' ? $this->part('list', 'checkItem') : $this->part('list', 'item');
        $markerClass = $this->part('list', 'checkMarker');

        $listHtml = '';
        foreach ($items as $item) {
            $marker = $style === 'checkmark' ? '<span class="' . $markerClass . '" aria-hidden="true">&#10003;</span>' : '';
            $listHtml .= '<li' . ($itemClass !== '' ? ' class="' . $itemClass . '"' : '') . '>' . $marker . '<span>' . $this->escape((string) $item) . '</span></li>';
        }

        return '<' . $tag . ' class="' . $classes . '"' . $attrs . '>' . $listHtml . '</' . $tag . '>';
    }

    private function renderAccordion(DocumentNode $node, string $classes, string $attrs, string $inner): string
    {
        $open = !empty($node->props['open']) ? ' open' : '';
        $title = $this->escape((string) ($node->props['title'] ?? $node->props['question'] ?? 'Accordion item'));
        $type = $node->type === 'faq' ? 'faq' : 'accordion';

        // `group` + `group-open:` gives the chevron its rotation with native
        // Tailwind variants — no component stylesheet and no JavaScript.
        return '<details class="' . $classes . ' ' . $this->collect('group') . '"' . $attrs . $open . '>'
            . '<summary class="' . $this->part($type, 'summary') . '">'
            . '<span>' . $title . '</span>'
            . '<span class="' . $this->part($type, 'chevron') . '" aria-hidden="true">&#9656;</span>'
            . '</summary>'
            . '<div class="' . $this->part($type, 'panel') . '">' . $inner . '</div>'
            . '</details>';
    }

    private function renderTestimonial(DocumentNode $node, string $classes, string $attrs): string
    {
        $quote = $this->escape((string) ($node->props['quote'] ?? ''));
        $author = $this->escape((string) ($node->props['author'] ?? ''));
        $role = $this->escape((string) ($node->props['role'] ?? ''));
        $avatar = trim((string) ($node->props['avatar'] ?? ''));
        $avatarHtml = $avatar !== ''
            ? '<img class="' . $this->part('testimonial', 'avatar') . '" src="' . $this->escapeUrl($this->assetUrl($avatar)) . '" alt="' . $author . '">'
            : '<div class="' . $this->part('testimonial', 'avatarFallback') . '">' . ($author !== '' ? $this->escape(mb_substr((string) ($node->props['author'] ?? ''), 0, 1)) : '?') . '</div>';

        return '<div class="' . $classes . '"' . $attrs . '>'
            . '<blockquote class="' . $this->part('testimonial', 'quote') . '">&ldquo;' . $quote . '&rdquo;</blockquote>'
            . '<div class="' . $this->part('testimonial', 'byline') . '">'
            . $avatarHtml
            . '<div><div class="' . $this->part('testimonial', 'author') . '">' . $author . '</div>'
            . ($role !== '' ? '<div class="' . $this->part('testimonial', 'role') . '">' . $role . '</div>' : '')
            . '</div></div></div>';
    }

    private function renderPricing(DocumentNode $node, string $classes, string $attrs): string
    {
        $plan = $this->escape((string) ($node->props['plan'] ?? 'Pro'));
        $price = $this->escape((string) ($node->props['price'] ?? '$49'));
        $period = $this->escape((string) ($node->props['period'] ?? '/month'));
        $features = is_array($node->props['features'] ?? null) ? $node->props['features'] : [];
        $buttonText = $this->escape((string) ($node->props['button_text'] ?? 'Get started'));
        $buttonUrl = $this->escapeUrl((string) ($node->props['button_url'] ?? '#'));
        $highlight = !empty($node->props['highlighted']) ? ' ' . $this->part('pricing', 'highlighted') : '';

        $featuresHtml = '';
        foreach ($features as $feature) {
            $featuresHtml .= '<li class="' . $this->part('pricing', 'feature') . '">'
                . '<span class="' . $this->part('pricing', 'featureMarker') . '" aria-hidden="true">&#10003;</span>'
                . '<span>' . $this->escape((string) $feature) . '</span></li>';
        }

        return '<div class="' . $classes . $highlight . '"' . $attrs . '>'
            . '<div class="' . $this->part('pricing', 'plan') . '">' . $plan . '</div>'
            . '<div class="' . $this->part('pricing', 'price') . '">' . $price
            . '<span class="' . $this->part('pricing', 'period') . '">' . $period . '</span></div>'
            . '<ul class="' . $this->part('pricing', 'features') . '">' . $featuresHtml . '</ul>'
            . '<a class="' . $this->part('pricing', 'action') . '" href="' . $buttonUrl . '">' . $buttonText . '</a>'
            . '</div>';
    }

    private function renderCta(DocumentNode $node, string $classes, string $attrs): string
    {
        $heading = $this->escape((string) ($node->props['heading'] ?? 'Ready to get started?'));
        $subheading = $this->escape((string) ($node->props['subheading'] ?? ''));
        $buttonText = $this->escape((string) ($node->props['button_text'] ?? 'Start free trial'));
        $buttonUrl = $this->escapeUrl((string) ($node->props['button_url'] ?? '#'));

        return '<div class="' . $classes . '"' . $attrs . '>'
            . '<h2 class="' . $this->part('cta', 'heading') . '">' . $heading . '</h2>'
            . ($subheading !== '' ? '<p class="' . $this->part('cta', 'subheading') . '">' . $subheading . '</p>' : '')
            . '<a class="' . $this->part('cta', 'action') . '" href="' . $buttonUrl . '">' . $buttonText . '</a>'
            . '</div>';
    }

    private function renderStats(DocumentNode $node, string $classes, string $attrs): string
    {
        $items = is_array($node->props['items'] ?? null) ? $node->props['items'] : [];
        $itemsHtml = '';
        foreach ($items as $item) {
            if (!is_array($item)) {
                continue;
            }
            $itemsHtml .= '<div><div class="' . $this->part('stats', 'value') . '">' . $this->escape((string) ($item['value'] ?? '')) . '</div>'
                . '<div class="' . $this->part('stats', 'label') . '">' . $this->escape((string) ($item['label'] ?? '')) . '</div></div>';
        }

        return '<div class="' . $classes . '"' . $attrs . '>' . $itemsHtml . '</div>';
    }

    private function renderLogoCloud(DocumentNode $node, string $classes, string $attrs): string
    {
        $heading = $this->escape((string) ($node->props['heading'] ?? ''));
        $logos = is_array($node->props['logos'] ?? null) ? $node->props['logos'] : [];

        $headingHtml = $heading !== '' ? '<div class="' . $this->part('logo-cloud', 'heading') . '">' . $heading . '</div>' : '';
        $logosHtml = '';
        foreach ($logos as $logo) {
            if (!is_array($logo)) {
                continue;
            }
            $src = trim((string) ($logo['src'] ?? ''));
            $alt = $this->escape((string) ($logo['alt'] ?? ''));
            $logosHtml .= $src !== ''
                ? '<img class="' . $this->part('logo-cloud', 'logo') . '" src="' . $this->escapeUrl($this->assetUrl($src)) . '" alt="' . $alt . '" loading="lazy">'
                : '<div class="' . $this->part('logo-cloud', 'logoFallback') . '">' . $alt . '</div>';
        }

        return '<div class="' . $classes . '"' . $attrs . '>' . $headingHtml . $logosHtml . '</div>';
    }

    /**
     * Render the website menu a `nav` element names, or null when it names none
     * and should stay an ordinary authored element.
     *
     * A menu that does not exist leaves a visible but harmless note instead of
     * failing the page, so the gap is obvious in the Builder and silent for a
     * visitor. Nothing about the items is authored in the document: labels,
     * order and destinations come from Navigation every render, which is what
     * makes one menu edit reach every page that shows it.
     */
    private function renderNavMenu(DocumentNode $node, string $classes, string $attrs): ?string
    {
        $identifier = trim((string) ($node->props[self::MENU_REFERENCE_PROP] ?? ''));
        if ($identifier === '') {
            return null;
        }
        $depth = max(1, min(5, (int) ($node->props['menu_depth'] ?? 2)));
        $presentation = self::menuPresentation($node->props);

        $menu = $this->menuProvider !== null && $this->menuWebsiteId !== null
            ? ($this->menuProvider)($this->menuWebsiteId, $identifier, $this->locale)
            : null;

        $body = $menu === null
            ? '<span class="' . $this->part('nav-menu', 'empty') . '">'
                . $this->escape(sprintf('Menu "%s" is not defined for this website.', $identifier))
                . '</span>'
            : $this->renderNavItems(is_array($menu['items'] ?? null) ? $menu['items'] : [], $depth, 1, $presentation);

        $label = $this->escape(self::navLabel($node) ?? (string) ($menu['name'] ?? 'Navigation'));

        return '<nav class="' . $classes . '" aria-label="' . $label . '" data-menu="' . $this->escape($identifier) . '"' . $attrs . '>' . $body . '</nav>';
    }

    /**
     * The landmark name the nav element gives itself (its own `aria-label`,
     * already in the page's language — a generated site names its menus per
     * language), or null: the menu's name then names the landmark, as it
     * always has.
     */
    private static function navLabel(DocumentNode $node): ?string
    {
        foreach (is_array($node->props['attributes'] ?? null) ? $node->props['attributes'] : [] as $name => $value) {
            if (is_string($name) && strtolower(trim($name)) === 'aria-label' && is_scalar($value) && trim((string) $value) !== '') {
                return trim((string) $value);
            }
        }

        return null;
    }

    /**
     * How the Component showing a menu presents it, read from its nav element.
     *
     * Every prop is optional. A nav element that sets none keeps the original
     * presentation — links styled only by their menu item's own class,
     * submenus always open — so a document written before these props
     * existed renders exactly as it did.
     *
     * @param array<string, mixed> $props
     * @return array{submenu: string, link: string, sublink: string, panel: string}
     */
    private static function menuPresentation(array $props): array
    {
        $submenu = is_string($props[self::MENU_SUBMENU_PROP] ?? null) ? strtolower(trim($props[self::MENU_SUBMENU_PROP])) : '';
        $link = self::menuClassList($props[self::MENU_LINK_CLASS_PROP] ?? null);
        $sublink = self::menuClassList($props[self::MENU_SUBLINK_CLASS_PROP] ?? null);

        return [
            'submenu' => in_array($submenu, self::MENU_SUBMENU_STYLES, true) ? $submenu : '',
            'link' => $link,
            'sublink' => $sublink !== '' ? $sublink : $link,
            'panel' => self::menuClassList($props[self::MENU_SUBMENU_CLASS_PROP] ?? null),
        ];
    }

    /**
     * A class string from a nav prop or a menu item, held to the rule a node's
     * own `classes` follow (DocumentNode::normalizeClasses): a token that
     * could leave the `class` attribute is dropped, never escaped into it.
     */
    private static function menuClassList(mixed $value): string
    {
        if (!is_string($value)) {
            return '';
        }
        $tokens = [];
        foreach (preg_split('/\s+/', trim($value)) ?: [] as $token) {
            if ($token !== '' && strlen($token) <= 200 && preg_match('~["\'<>{};\\\\]~', $token) !== 1) {
                $tokens[] = $token;
            }
        }

        return implode(' ', array_slice($tokens, 0, 200));
    }

    /**
     * A menu item's own CSS class. Kept exactly as Navigation stores it unless
     * it carries a character that could leave the `class` attribute.
     */
    private static function menuItemClasses(mixed $value): string
    {
        $classes = is_scalar($value) ? trim((string) $value) : '';

        return preg_match('~["\'<>{};\\\\]~', $classes) === 1 ? self::menuClassList($classes) : $classes;
    }

    /**
     * @param list<mixed> $items
     * @param array{submenu: string, link: string, sublink: string, panel: string} $presentation
     */
    private function renderNavItems(array $items, int $maxDepth, int $depth, array $presentation): string
    {
        $html = $this->renderNavEntries($items, $maxDepth, $depth, $presentation);

        return $html === '' ? '' : '<ul class="' . $this->part('nav-menu', 'list') . '">' . $html . '</ul>';
    }

    /**
     * The `<li>` entries of one menu level.
     *
     * Link classes are layered: the `nav-menu` parts, then the classes the
     * Component gives every link of this level, then the item's own class.
     * A Component that styles the links owns all of their states, the current
     * page included (`aria-[current=page]:…`): the default current marker is
     * left out then, because its colour would compete with the Component's in
     * an order no author can see.
     *
     * @param list<mixed> $items
     * @param array{submenu: string, link: string, sublink: string, panel: string} $presentation
     */
    private function renderNavEntries(array $items, int $maxDepth, int $depth, array $presentation): string
    {
        if ($items === [] || $depth > $maxDepth) {
            return '';
        }

        $componentLink = $depth === 1 ? $presentation['link'] : $presentation['sublink'];
        $html = '';
        foreach ($items as $item) {
            if (!is_array($item)) {
                continue;
            }
            $childItems = is_array($item['children'] ?? null) ? $item['children'] : [];
            // Only the first level opens as a dropdown; a deeper level lists
            // indented inside the open panel instead of flying out again.
            $opens = $presentation['submenu'] === 'dropdown' && $depth === 1 && $depth < $maxDepth
                && array_filter($childItems, 'is_array') !== [];
            $isCurrent = $this->currentPageId !== null && ($item['page_id'] ?? null) === $this->currentPageId;
            $linkClasses = $this->part('nav-menu', 'link')
                . ($opens ? ' ' . $this->part('nav-menu', 'link-dropdown') : '')
                . ($isCurrent && $componentLink === '' ? ' ' . $this->part('nav-menu', 'current') : '');
            if ($componentLink !== '') {
                $linkClasses .= ' ' . $this->collect($componentLink);
            }
            $authored = self::menuItemClasses($item['css_class'] ?? '');
            if ($authored !== '') {
                $linkClasses .= ' ' . $this->collect($authored);
            }
            $target = (string) ($item['target'] ?? '_self') === '_blank' ? ' target="_blank" rel="noopener noreferrer"' : '';
            $link = '<a class="' . trim($linkClasses) . '" href="' . $this->escapeUrl((string) ($item['url'] ?? '#')) . '"' . $target
                . ($isCurrent ? ' aria-current="page"' : '') . '>' . $this->escape((string) ($item['label'] ?? ''))
                . ($opens ? '<svg class="' . $this->part('nav-menu', 'chevron') . '"' . self::MENU_CHEVRON : '')
                . '</a>';

            if ($presentation['submenu'] === '') {
                // The original presentation, byte for byte: every submenu is
                // an always-open list positioned by the `submenu` part.
                $children = $this->renderNavItems($childItems, $maxDepth, $depth + 1, $presentation);
                $html .= '<li class="' . $this->part('nav-menu', 'item') . '">' . $link
                    . ($children !== '' ? '<ul class="' . $this->part('nav-menu', 'submenu') . '">' . $children . '</ul>' : '')
                    . '</li>';
                continue;
            }

            $children = $this->renderNavEntries($childItems, $maxDepth, $depth + 1, $presentation);
            $html .= '<li class="' . self::classNames($this->part('nav-menu', 'item'), $opens ? $this->part('nav-menu', 'item-dropdown') : '') . '">'
                . $link
                . ($children !== '' ? $this->renderSubmenu($children, $opens, $presentation) : '')
                . '</li>';
        }

        return $html;
    }

    /**
     * The list a submenu's entries sit in, for the `dropdown` and `inline`
     * presentations.
     *
     * A dropdown panel hangs from a wrapper whose top padding bridges the gap
     * to its link, so the pointer never crosses a strip that belongs to
     * neither and the panel stays open on the way down. The wrapper is shrunk
     * to nothing rather than removed while closed, so its links stay in the
     * tab order and the accessibility tree: tabbing into one opens the panel
     * (`focus-within`), and a closed panel can neither widen the page nor
     * catch the pointer.
     *
     * The Component's submenu classes replace the default look of the panel
     * (dropdown) or of the indented list (inline); a deeper level inside an
     * open panel keeps the default indent.
     *
     * @param array{submenu: string, link: string, sublink: string, panel: string} $presentation
     */
    private function renderSubmenu(string $entries, bool $opens, array $presentation): string
    {
        if ($opens) {
            return '<div class="' . $this->part('nav-menu', 'dropdown') . '">'
                . '<ul class="' . self::classNames(
                    $this->part('nav-menu', 'submenu-dropdown'),
                    $presentation['panel'] !== '' ? $this->collect($presentation['panel']) : $this->part('nav-menu', 'submenu-panel'),
                ) . '">' . $entries . '</ul></div>';
        }

        $look = $presentation['submenu'] === 'inline' && $presentation['panel'] !== ''
            ? $this->collect($presentation['panel'])
            : $this->part('nav-menu', 'submenu-indent');

        return '<ul class="' . self::classNames($this->part('nav-menu', 'submenu-inline'), $look) . '">' . $entries . '</ul>';
    }

    private static function classNames(string ...$lists): string
    {
        return implode(' ', array_filter(array_map('trim', $lists), static fn (string $list): bool => $list !== ''));
    }



    /**
     * Scheme-whitelist URLs. Returns "#" for anything unsafe.
     */
    private function sanitizeUrl(string $url): string
    {
        $url = trim($url);
        if ($url === '') {
            return '#';
        }
        $lower = strtolower($url);
        foreach (['javascript:', 'data:', 'vbscript:', 'file:', 'blob:', 'about:'] as $scheme) {
            if (str_starts_with($lower, $scheme)) {
                return '#';
            }
        }
        if (str_starts_with($url, '/') || str_starts_with($url, '#') || str_starts_with($url, '?')) {
            return $url;
        }
        if (preg_match('#^https?://#i', $url) === 1 || preg_match('#^(mailto|tel):#i', $url) === 1) {
            return $url;
        }

        return '#';
    }

    /** @param list<string> $allowed */
    private function safeEnum(string $value, array $allowed, string $fallback): string
    {
        return in_array($value, $allowed, true) ? $value : $fallback;
    }

    private function sanitizeToken(string $type): string
    {
        return preg_replace('/[^a-z0-9-]/', '', strtolower($type)) ?: 'unknown';
    }

    private function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    private function escapeUrl(string $url): string
    {
        return htmlspecialchars($this->sanitizeUrl($url), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
