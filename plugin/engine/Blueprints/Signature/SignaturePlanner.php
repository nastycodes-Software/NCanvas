<?php

declare(strict_types=1);

namespace NCanvas\Engine\Blueprints\Signature;

use NCanvas\Engine\Blueprints\Content\Catalog;
use NCanvas\Engine\Blueprints\Creation\CreationBrief;
use NCanvas\Engine\Blueprints\Creation\CreationPlan;
use NCanvas\Engine\Blueprints\Creation\FontDirectory;
use NCanvas\Engine\Blueprints\Kit\Labels;
use NCanvas\Engine\Blueprints\Kit\Node;
use NCanvas\Engine\Support\WebLocalization;

/**
 * Plans a website of the Signature engine.
 *
 * A look composes the pages, a trade fills them with finished wording and
 * pictures, and the owner's decisions overrule both, place by place. The
 * previews, the permissions and the instantiator read the plan that results.
 *
 * A plan is a pure function of its brief: the same brief always yields the
 * same website, and `seed` is the only source of variation.
 */
final class SignaturePlanner
{
    public const ID = 'signature';
    private const VERSION = '1.0.0';

    /** Sections that show nothing but what the owner told. */
    private const OWNER = ['stats', 'quotes', 'team', 'prices', 'history', 'projects', 'dates', 'jobs', 'area'];
    /** Lists that are the whole content of the page named after them. */
    private const OWN_PAGE = ['prices', 'projects', 'dates', 'team', 'jobs', 'faq'];
    /** How many entries the home page shows of a list that has its own page. */
    private const TEASER = ['projects' => 4, 'dates' => 3, 'prices' => 6];
    /** Entries in the main navigation; the rest is in the full menu and the footer. */
    private const MENU = 6;

    /** Pictures any trade may show once its own are used up. */
    private const MORE_SCENES = ['arches', 'plant', 'stairs', 'water', 'folds', 'layers', 'room', 'spheres', 'ribbons', 'stones', 'desk', 'shelf'];

    /** Services that have a picture of their own (matched against the title, any language). */
    private const SERVICE_SCENES = [
        'solar' => '/photovolt|solar/iu', 'lamps' => '/\blicht|beleucht|lighting|\blamps?\b/iu', 'copper' => '/heizung|wärmepumpe|heating|heat pump|wärmevers/iu', 'towels' => '/\bbad|bathroom|sauna|massage/iu',
        'stairs' => '/treppe|staircase/iu', 'door' => '/türen|doors/iu', 'roof' => '/dacheindeckung|dachsanierung|roofing/iu', 'swatches' => '/farbe|farbberatung|colour/iu', 'timber' => '/holzbau|timber/iu',
        'bridge' => '/brücken|bridges/iu', 'servers' => '/datennetz|netzwerk|server|network|datensicherung|backup/iu', 'glasses' => '/wein|klassiker|wine|cocktail/iu', 'coffee' => '/kaffee|coffee/iu', 'bread' => '/brot|bread|frühstück|breakfast/iu',
        'bed' => '/zimmer|rooms/iu', 'bottles' => '/pflegeprodukt|gesichts|facial/iu', 'mat-roll' => '/yoga|krankengym|physiotherap/iu', 'weights' => '/krafttraining|strength/iu', 'robot' => '/robot/iu', 'phone' => '/\bapp\b|ios|social media|soziale medien/iu',
        'leaves' => '/pflanz|planting|bepflanz|acker|gemüse|kräuter|arable|vegetable|herbs/iu', 'bowl' => '/tiere\b|hunde|katzen|animals|dogs|cats/iu', 'lens' => '/fotograf|foto|photo|filmprod/iu', 'water' => '/wasser|water|bewässer/iu', 'parcels' => '/versand|verpack|umzug|umzüge|einlager|shipping|packag|removal|storage/iu', 'furniture' => '/möbel|furniture/iu', 'books' => '/verlag|editorial|bücher|books/iu', 'laptop' => '/website|webanwend|web app|online-kurs|online course|digital/iu',
    ];

    /** Layouts whose words stand on the picture: it has to be a night one. */
    private const NIGHT = ['hero.cinema', 'hero.night', 'cta.image', 'services.bento', 'services.rail', 'services.pile', 'hero.step', 'statement.picture'];

    /** Layouts that are a stage of their own: dark on every website. */
    private const STAGED = ['hero.step', 'hero.night', 'hero.glow', 'hero.field', 'hero.cinema', 'cta.glow', 'cta.image', 'pagehero.glow', 'statement.picture'];

    public function __construct(private readonly FontDirectory $fonts)
    {
    }

    /** @param bool $editable marks every text and picture, so the wizard's canvas can edit it in place */
    public function plan(CreationBrief $brief, bool $editable = false): CreationPlan
    {
        /** @var array<string, mixed> $choice */
        $choice = $brief->get('signature');
        $locales = $brief->locales();
        $locale = $locales[0];
        $industry = $brief->get('project.industry');
        $sub = $brief->get('project.subindustry');
        $trade = Trades::key(is_string($industry) ? $industry : null, is_string($sub) ? $sub : null);
        $seed = (int) $choice['seed'];
        $look = Looks::get((string) ($choice['look'] ?? Taste::rank((array) $choice['taste'], $trade)[$choice['taste'] === [] ? $seed % 4 : 0]));
        $brand = $brief->brand();
        $name = $brief->websiteName();
        $slug = self::slug($name);
        $de = str_starts_with($locale, 'de');
        $onepager = (bool) (Catalog::WEBSITE_TYPES[(string) $brief->get('project.website_type', 'other')]['onepager'] ?? false) || array_column($choice['pages'] ?? [], 'type') === ['home'];
        $brandColors = (array) $brief->get('colors.brand', []) ?: (array) $brief->get('branding.colors', []);
        $palettes = Trades::palettes($trade, $look['id']);
        $paletteId = (string) ($choice['palette'] ?? ($brandColors !== [] ? 'brand' : $palettes[$seed % min(4, count($palettes))]));
        if ($paletteId === 'brand' && $brandColors === []) {
            $paletteId = $palettes[0];
        }
        $scheme = (string) ($choice['scheme'] ?? $look['scheme']);
        $dark = $scheme === 'dark';
        $motion = ($choice['motion'] ?? 'calm') !== 'none';
        $hasForm = (bool) $brief->get('options.contact_form', true);

        $facts = array_values(array_filter(['phone', 'email', 'address', 'hours'], static fn (string $f): bool => trim((string) $brief->get('facts.' . ($f === 'address' ? 'street' : $f), '')) !== '' || ($f === 'address' && trim((string) $brief->get('facts.city', '')) !== '')));
        $logo = (string) ($brief->get($dark ? 'branding.logo_dark' : 'branding.logo') ?? $brief->get('branding.logo') ?? '');
        $copy = [];
        foreach ($locales as $l) {
            $copy[$l] = $this->copy($trade, $brief, $choice, $l, $l === $locale);
        }
        $sections = new Sections([
            'icons' => array_map(ServiceIcons::for(...), array_column($copy[$locale]['items'], 0), array_keys($copy[$locale]['items'])), 'mark' => $look['mark'] ?? null, 'split' => $look['split'] ?? false, 'arrow' => $look['btn2'] === 'arrow', 'ornament' => $look['ornament'] ?? false, 'words' => $look['words'] ?? false,
            'motion' => $motion, 'logo' => $logo !== '', 'languages' => count($locales) > 1, 'themes' => $scheme === 'both', 'facts' => $facts]);


        // ── Pages ─────────────────────────────────────────────
        $own = array_values((array) $brief->get('branding.images', []));
        $pages = $this->pages($choice, $look, $locales, $brand, $copy, $onepager, $seed, count($own), $facts, $brief, $dark);
        $paths = array_column($pages, 'path', 'key');
        $home = $pages[0];

        // ── Theme ─────────────────────────────────────────────
        $headline = $this->opening($choice, $home, $copy[$locale], $locale);
        $theme = (new SignatureTheme($this->fonts))->compose($look, [
            'palette' => $paletteId, 'brand' => $brandColors, 'scheme' => $scheme, 'font' => (string) ($choice['font'] ?? $look['fonts']),
            'shape' => $choice['shape'], 'headline' => $headline, 'name' => $brand,
        ]);

        // ── Masters and the pages that use them ───────────────
        $components = [];
        $counts = [];
        $master = function (string $kind, string $layout, string $tone, int $n, array $has, array $defaults) use (&$components, &$counts, $sections, $look, $locales, $locale, $slug, $name, $de, $editable, $dark): array {
            $flags = implode('-', array_keys(array_filter($has)));
            $flags = strlen($flags) > 60 ? substr(md5($flags), 0, 10) : $flags;
            $key = $kind . '.' . $layout . ($n > 0 ? '-' . $n : '') . ($tone !== 'paper' ? '-' . $tone : '') . ($flags !== '' ? '-' . $flags : '');
            if (isset($components[$key])) {
                return $components[$key];
            }
            $node = new Node(
                str_replace('.', '-', $key),
                array_values(array_slice($locales, 1)),
                static fn (string $ui, string $l): string => Wording::ui($ui, $l === '' ? $locale : $l),
                static fn (string $prop): string => Labels::for($prop, $locale),
            );
            $html = $sections->markup($kind, $layout, $n, $has);
            if (isset($has['h1'])) {
                $html = (string) preg_replace('~<h2\b(.*?)</h2>~s', '<h1$1</h1>', $html, 1);
                $html = (string) preg_replace('~<section p:id="anchor" class="~', '$0pt-28 lg:pt-36 ', $html, 1);
            }
            if ($editable) {
                $html = self::marked($html);
            }
            $root = (new Markup($node, Looks::classes($look, $tone, $dark), $defaults))->parse($html);
            $counts[$kind] = ($counts[$kind] ?? 0) + 1;
            $label = Sections::KINDS[$kind][$de ? 'de' : 'en'];
            $layoutName = Sections::LAYOUTS[$kind][$layout][$de ? 'de' : 'en'];
            $toneName = ['paper' => '', 'soft' => $de ? 'getönt' : 'tinted', 'slab' => $de ? 'dunkel' : 'dark', 'brand' => $de ? 'Farbe' : 'colour'][$tone];
            $frame = in_array($kind, ['header', 'footer'], true);

            return $components[$key] = [
                'key' => $key, 'kind' => $kind, 'variant' => $layout,
                'identifier' => $slug . '-' . str_replace('.', '-', $key),
                'name' => $label . ($layoutName !== $label ? ' · ' . $layoutName : '') . ($toneName !== '' ? " ({$toneName})" : '') . ($n > 0 && $kind !== 'text' ? ' · ' . $n : ''),
                'category' => $name . ' / ' . ($frame ? ($de ? 'Seitenrahmen' : 'Page frame') : ($de ? 'Sektionen' : 'Sections')),
                'description' => $label . ': ' . $layoutName,
                'base_tone' => $tone, 'used' => true,
                'definition' => [
                    'document' => ['version' => 2, 'root' => [
                        'id' => str_replace('.', '-', $key) . '-root', 'type' => 'page', 'name' => $label, 'children' => [$root], 'props' => [], 'classes' => '', 'styles' => [], 'responsiveStyles' => [],
                        'visibility' => ['desktop' => true, 'tablet' => true, 'mobile' => true], 'bindings' => [], 'metadata' => ['role' => 'root'],
                    ]],
                    'public_props' => $node->props(), 'slots' => $node->slots(),
                    'variants' => [['id' => 'default', 'name' => 'Standard', 'node_overrides' => []]],
                ],
                'metadata' => ['order' => (array_search($kind, array_keys(Sections::LAYOUTS), true) + 1) * 10 + $counts[$kind], 'blueprint' => ['id' => self::ID, 'version' => self::VERSION, 'kind' => $kind, 'variant' => $layout, 'look' => $look['id']]],
            ];
        };

        $forms = $hasForm ? $this->forms($brief, $locales, $slug, $name, $trade, $copy) : [];
        $formPlaced = false;
        $texts = (array) $choice['texts'];
        $pictures = (array) $choice['pictures'];
        $rotated = Trades::scenes($trade);
        $shift = $seed % 3;
        $rotated = [...array_slice($rotated, $shift), ...array_slice($rotated, 0, $shift)];
        $planPages = [];
        foreach ($pages as $page) {
            $pool = new Pictures($own, [...$rotated, ...Trades::moreScenes($trade), ...self::MORE_SCENES], $page['key'] === 'home' ? 0 : (int) array_search($page['key'], SignatureBrief::PAGES, true));
            $planned = [];
            $chapter = 0;
            foreach ($page['sections'] as $i => $section) {
                ['id' => $id, 'kind' => $kind, 'layout' => $layout, 'tone' => $tone] = $section;
                $place = $page['key'] . '/' . $id . '/';
                $words = [];
                foreach ($locales as $l) {
                    $words[$l] = $this->words($section, $page, $copy[$l], $l, $locale, $paths, $brief, $onepager, $home['sections'], $own !== [], $page['legal'] ? $name : null);
                }
                $n = $this->count($kind, $words[$locale]);
                // A layout with fewer items than it was drawn for falls back to one that has no such need.
                $night = ($dark && $tone !== 'slab') || (!$dark && $tone === 'slab') || in_array("{$kind}.{$layout}", self::NIGHT, true);
                $wishes = [];
                foreach ($this->pictureProps($kind, $layout, $n) as $prop) {
                    $title = $kind === 'services' ? (string) ($words[$locale][$prop === 'image' ? 'item_1_title' : str_replace('_image', '_title', $prop)] ?? '') : '';
                    $wishes[$prop] = $title !== '' ? $this->sceneFor($title) : null;
                }
                // Services that name their picture choose before those that take any.
                uasort($wishes, static fn (?string $a, ?string $b): int => ($a === null ? 1 : 0) <=> ($b === null ? 1 : 0));
                foreach ($wishes as $prop => $wish) {
                    $given = $pictures[$place . $prop] ?? null;
                    $given = is_string($given) ? $given : ((string) ($words[$locale][$prop] ?? '') ?: null);
                    [$url, $scene] = $pool->take($given, $night, $wish);
                    foreach ($locales as $l) {
                        $words[$l][$prop] = $url;
                        $words[$l][$prop . '_alt'] = $scene !== null ? Trades::alt($scene, $l) : '';
                    }
                }
                $has = $kind === 'team' ? ['image' => ($words[$locale]['item_1_image'] ?? '') !== ''] : ($kind === 'contact' ? ['form' => $forms !== []] : []);
                if ($page['key'] === $kind && $i > 0 && in_array($kind, self::OWN_PAGE, true)) {
                    $has['bare'] = true;
                    // Below a picture or a lit stage the list needs its own air.
                    $has['below'] = $page['sections'][$i - 1]['kind'] !== 'pagehero' || in_array($page['sections'][$i - 1]['layout'], ['image', 'glow'], true);
                }
                if ($kind === 'prices') {
                    for ($k = 1, $group = ''; $k <= $n; $k++) {
                        $now = $words[$locale]["item_{$k}_group"] ?? '';
                        $has['group_' . $k] = $now !== '' && $now !== $group;
                        $group = $now;
                    }
                }
                if ($kind === 'history' || $kind === 'projects') {
                    for ($k = 1; $k <= $n; $k++) {
                        // Only the owner's own picture belongs to a year or a project.
                        $has['image_' . $k] = ($words[$locale]["item_{$k}_image"] ?? '') !== '';
                    }
                }
                if ($i === 0 && !in_array($kind, ['hero', 'pagehero'], true)) {
                    $has['h1'] = true;
                }
                $chapter += in_array($kind, ['pagehero', 'text', 'call', 'band', 'statement'], true) ? 0 : 1;
                foreach ($locales as $l) {
                    if ($choice['action'] === 'call' && in_array('phone', $facts, true) && isset($words[$l]['primary_href'])) {
                        $words[$l]['primary_href'] = 'tel:' . preg_replace('/[^0-9+]/', '', (string) $brief->get('facts.phone'));
                    }
                    $words[$l]['label'] = ($look['mark'] ?? null) === 'number' ? sprintf('%02d', $chapter) : self::label($kind, $l, $trade);
                    if (($look['split'] ?? false) && !isset($words[$l]['accent']) && isset($words[$l]['heading']) && $kind !== 'pagehero') {
                        [$words[$l]['heading'], $words[$l]['accent']] = self::voices((string) $words[$l]['heading'], str_word_count((string) $words[$l]['heading']) > 1);
                    }
                    foreach (array_keys($words[$l]) as $prop) {
                        $text = $texts[$place . $prop][$l] ?? null;
                        if (is_string($text)) {
                            $words[$l][$prop] = $text;
                        }
                    }
                    if ($words[$l]['label'] !== '' && $words[$l]['label'] === ($words[$l]['heading'] ?? null)) {
                        // The heading says it already.
                        $words[$l]['label'] = '';
                    }
                }
                $component = $master($kind, $layout, $tone, $n, $has, $words[$locale]);
                $names = array_column($component['definition']['public_props'], 'name');
                $anchor = $i === 0 ? 'inhalt' : self::slug(Sections::KINDS[$kind][$de ? 'de' : 'en']) . (preg_match('/-(\d+)$/', $id, $m) === 1 ? '-' . $m[1] : '');
                $props = ['anchor' => $anchor] + array_intersect_key($words[$locale], array_flip($names));
                if ($editable) {
                    $props['sig'] = $page['key'] . '/' . $id;
                }
                $i18n = [];
                foreach (array_slice($locales, 1) as $l) {
                    foreach (array_intersect_key($words[$l], array_flip($names)) as $prop => $text) {
                        if ($text !== ($props[$prop] ?? null)) {
                            $i18n[$l]['public_props.' . $prop] = $text;
                        }
                    }
                }
                $slots = [];
                if ($kind === 'contact' && $forms !== []) {
                    $slots['form'] = [self::formNode($page['key'] . '-' . $id . '-form', $locales)];
                    $formPlaced = true;
                }
                $planned[] = [
                    'key' => $page['key'] . '.' . ($i + 1) . '-' . $kind, 'id' => $id, 'kind' => $kind, 'variant' => $layout, 'role' => 'default', 'purpose' => $kind, 'tone' => $tone,
                    'component' => $component['key'], 'component_variant' => 'default', 'name' => Sections::KINDS[$kind][$de ? 'de' : 'en'],
                    'props' => $props, 'i18n' => $i18n, 'slots' => $slots,
                ];
            }
            $page['sections'] = $planned;
            $planPages[] = $page;
        }

        // ── Header, footer, menus ─────────────────────────────
        $frame = function (string $kind, string $layout, string $tone) use ($master, $copy, $locales, $locale, $brand, $logo, $paths, $brief, $onepager, $texts, $editable): array {
            $words = [];
            foreach ($locales as $l) {
                $words[$l] = [
                    'brand' => $brand, 'logo' => $logo, 'cta_label' => $copy[$l]['primary'], 'cta_href' => $this->contactHref($paths, $onepager, $l, $locale, true),
                    'tagline' => $l === $locale ? (string) $brief->get('project.tagline', '') : '', 'copyright' => '© ' . $brand,
                ];
                foreach (array_keys($words[$l]) as $prop) {
                    $text = $texts["frame/{$kind}/{$prop}"][$l] ?? null;
                    $words[$l][$prop] = is_string($text) ? $text : $words[$l][$prop];
                }
            }
            $component = $master($kind, $layout, $tone, 0, [], $words[$locale]);
            $names = array_flip(array_column($component['definition']['public_props'], 'name'));
            $i18n = [];
            foreach (array_slice($locales, 1) as $l) {
                foreach (array_intersect_key($words[$l], $names) as $prop => $text) {
                    if ($text !== $words[$locale][$prop]) {
                        $i18n[$l]['public_props.' . $prop] = $text;
                    }
                }
            }

            return ['component' => $component['key'], 'variant' => 'default', 'props' => array_intersect_key($words[$locale], $names) + ($editable ? ['sig' => 'frame/' . $kind] : []), 'i18n' => $i18n];
        };
        $headerLayout = (string) ($choice['header'] ?? $look['layouts']['header'][$seed % count($look['layouts']['header'])]);
        $firstTone = (string) ($home['sections'][0]['tone'] ?? 'paper');
        // Over the picture only where every page opens on a surface the header's colour reads on.
        $headerTone = in_array($headerLayout, ['overlay', 'stage', 'topbar'], true) ? ($dark ? 'paper' : 'slab') : ($firstTone === 'brand' && count($pages) - count(array_filter($pages, static fn (array $p): bool => $p['legal'])) === 1 ? 'brand' : (!$dark && isset($look['frame']) ? $look['frame'] : 'paper'));
        $lastTones = array_map(static fn (array $p): string => (string) ($p['sections'][array_key_last($p['sections'])]['tone'] ?? 'paper'), array_filter($planPages, static fn (array $p): bool => !$p['legal']));
        $footerTone = $dark ? 'paper' : (isset($look['frame']) ? $look['frame'] : (array_intersect($lastTones, ['slab', 'brand']) !== [] ? 'paper' : (in_array($look['id'], ['klar', 'ruhe'], true) ? 'soft' : 'slab')));
        $footerLayout = (string) ($choice['footer'] ?? $look['layouts']['footer'][intdiv($seed, 2) % count($look['layouts']['footer'])]);
        $header = $frame('header', $headerLayout, $headerTone);
        $footer = $frame('footer', $footerLayout, $footerTone);

        $warnings = [];
        foreach ($locales as $l) {
            if (!in_array(substr($l, 0, 2), ['de', 'en'], true)) {
                $warnings[] = ['code' => 'content_language_fallback', 'params' => ['locale' => $l]];
            }
        }
        if (!in_array('phone', $facts, true) && !in_array('email', $facts, true)) {
            $warnings[] = ['code' => 'contact_details_missing', 'params' => []];
        }
        usort($components, static fn (array $a, array $b): int => $a['metadata']['order'] <=> $b['metadata']['order']);

        $description = trim((string) $brief->get('project.description', ''));
        $seoName = $copy[$locale]['kicker'] !== '' ? $brand . ' · ' . $copy[$locale]['kicker'] : $brand;

        return new CreationPlan([
            'plan_version' => CreationPlan::VERSION,
            'planner_version' => self::VERSION,
            'starter' => ['id' => self::ID, 'version' => self::VERSION, 'variant' => $look['id'], 'direction' => $look['id'], 'source' => 'built_in'],
            'signature' => [
                'look' => $look['id'], 'seed' => $seed, 'trade' => $trade, 'palette' => $paletteId, 'scheme' => $scheme, 'font' => (string) ($choice['font'] ?? $look['fonts']),
                'shape' => $choice['shape'], 'motion' => $motion ? 'calm' : 'none', 'header' => $headerLayout, 'footer' => $footerLayout, 'palettes' => $palettes,
            ],
            'context' => ['archetype' => Catalog::archetypeFor(is_string($industry) ? $industry : null, $brief->get('project.website_type')), 'website_type' => $brief->get('project.website_type'), 'industry' => $industry, 'goals' => (array) $brief->get('goals', []), 'onepager' => $onepager],
            'locales' => ['default' => $locale, 'all' => $locales],
            'website' => [
                'name' => $name, 'slug' => $slug, 'description' => $description !== '' ? $description : null,
                'default_language' => $locale, 'supported_languages' => $locales,
                'seo_title' => $seoName, 'seo_description' => mb_substr($description !== '' ? $description : $copy[$locale]['lead'], 0, 300),
                'favicon_url' => $brief->get('branding.favicon'), 'logo_url' => $brief->get('branding.logo'),
            ],
            'theme' => [
                'name' => $name . ' · Theme', 'identifier' => $slug . '-theme', 'description' => $look['summary'][$de ? 'de' : 'en'],
                'appearance' => $scheme === 'both' ? 'light-dark' : 'light',
                'palette' => ['mode' => $paletteId === 'brand' ? 'brand' : 'preset', 'preset' => $paletteId === 'brand' ? null : $paletteId, 'moods' => [], 'brand' => $paletteId === 'brand' ? $brandColors : []],
                'colors' => $theme['palette'], 'definition' => $theme['definition'],
            ],
            'fonts' => $theme['fonts'],
            'data_sets' => [['identifier' => 'business', 'name' => $de ? 'Unternehmensdaten' : 'Business details', 'data' => $this->business($brief, $brand)]],
            'components' => array_values($components),
            'forms' => $formPlaced ? $forms : [],
            'templates' => [[
                'key' => 'standard', 'identifier' => $slug . '-standard', 'name' => $name . ' · Standard',
                'description' => $de ? 'Kopf- und Fußzeile der Website um den Seiteninhalt.' : 'The website\'s header and footer around the page content.',
                'header' => $header, 'footer' => $footer,
            ]],
            'pages' => $planPages,
            'menus' => $this->menus($planPages, $locales, $onepager),
            'warnings' => $warnings,
        ]);
    }

    // ── Wording ──────────────────────────────────────────────

    /** @param array<string, mixed> $choice @return array<string, mixed> */
    private function copy(string $trade, CreationBrief $brief, array $choice, string $locale, bool $main): array
    {
        $copy = Trades::copy($trade, $locale);
        $industry = $brief->get('project.industry');
        $sub = $brief->get('project.subindustry');
        $city = trim((string) $brief->get('facts.city', ''));
        $kicker = Trades::name(is_string($industry) ? $industry : null, is_string($sub) ? $sub : null, $locale);
        $copy['trade'] = $kicker;
        $copy['kicker'] = $kicker !== '' && $city !== '' ? $kicker . ' in ' . $city : ($kicker !== '' ? $kicker : $city);
        $de = str_starts_with($locale, 'de');
        $copy['primary'] = match ($choice['action']) {
            'offer' => $de ? 'Angebot anfragen' : 'Request a quote',
            'appointment' => $de ? 'Termin vereinbaren' : 'Book an appointment',
            'call' => $de ? 'Jetzt anrufen' : 'Call us now',
            'visit' => $de ? 'So finden Sie uns' : 'Find us',
            default => $copy['primary'],
        };
        $tagline = trim((string) $brief->get('project.tagline', ''));
        $description = trim((string) $brief->get('project.description', ''));
        $copy['headline'] = $main && $tagline !== '' ? $tagline : $copy['headlines'][intdiv((int) $choice['seed'], 2) % count($copy['headlines'])];
        if ($main && $description !== '') {
            $copy['lead'] = $description;
        }
        foreach (['services' => ['title', 'text']] as $key => $fields) {
            if ($main && $choice[$key] !== []) {
                $copy['items'] = array_map(static fn (array $item): array => [$item[$fields[0]], $item[$fields[1]]], $choice[$key]);
            }
        }
        if ($main && $choice['faq'] !== []) {
            $copy['faq'][1] = array_map(static fn (array $item): string => str_replace('|', '/', $item['question']) . '|' . $item['answer'], $choice['faq']);
        }
        foreach (self::OWNER as $key) {
            $copy['own'][$key] = $choice[$key];
        }
        // Prices of one group stand together, in the order the groups first appear.
        $groups = array_values(array_unique(array_column($copy['own']['prices'], 'group')));
        usort($copy['own']['prices'], static fn (array $a, array $b): int => array_search($a['group'], $groups, true) <=> array_search($b['group'], $groups, true));
        $copy['key'] = $trade;

        return $copy;
    }

    /** @param array<string, mixed> $choice @param array<string, mixed> $home @param array<string, mixed> $copy */
    private function opening(array $choice, array $home, array $copy, string $locale): string
    {
        $id = (string) ($home['sections'][0]['id'] ?? 'hero');

        [$first, $second] = self::voices($copy['headline']);

        return trim(($choice['texts']["home/{$id}/heading"][$locale] ?? $first) . "\n" . ($choice['texts']["home/{$id}/accent"][$locale] ?? $second));
    }

    /**
     * The props of one section in one language.
     *
     * @param array<string, mixed> $section
     * @param array<string, mixed> $page
     * @param array<string, mixed> $copy
     * @param array<string, string> $paths
     * @param list<array<string, mixed>> $homeSections
     * @return array<string, string>
     */
    private function words(array $section, array $page, array $copy, string $l, string $default, array $paths, CreationBrief $brief, bool $onepager, array $homeSections, bool $ownPictures, ?string $legal): array
    {
        $de = str_starts_with($l, 'de');
        $to = static fn (string $type): ?string => isset($paths[$type]) ? WebLocalization::localizePath($paths[$type], $l, $default) : null;
        $contact = $this->contactHref($paths, $onepager, $l, $default);
        $title = (string) ($page['i18n'][$l]['title'] ?? $page['title']);
        $trade = $copy['key'];
        // The home page shows the first few of a list that has a page of its own, and leads there.
        $own = static function (string $kind) use ($copy, $page, $to, $de, $trade, $l): array {
            $more = $page['key'] === 'home' ? $to($kind) : null;
            $entries = $more !== null ? array_slice($copy['own'][$kind], 0, self::TEASER[$kind]) : $copy['own'][$kind];
            return [$entries, ['heading' => (string) Offer::heading($kind, $trade, $l), 'intro' => '', 'link_label' => $more === null ? '' : ($de ? 'Alle ansehen' : 'See all'), 'link_href' => $more ?? '#']];
        };
        $items = static function (array $lines, string $a = 'title', string $b = 'text'): array {
            $out = [];
            foreach (array_values($lines) as $i => $line) {
                [$one, $two] = is_array($line) ? $line : Trades::pair($line);
                $out['item_' . ($i + 1) . '_' . $a] = $one;
                $out['item_' . ($i + 1) . '_' . $b] = $two;
            }

            return $out;
        };
        $rows = static function (array $entries): array {
            $out = [];
            foreach ($entries as $i => $entry) {
                foreach ($entry as $field => $value) {
                    $out['item_' . ($i + 1) . '_' . $field] = $field === 'image' && str_starts_with($value, 'lib:') ? Imagery::url(substr($value, 4)) : $value;
                }
            }

            return $out;
        };
        $home = $page['key'] === 'home';
        $servicesNav = null;
        if (isset($paths['services'])) {
            $servicesNav = self::title('services', $trade, $l);
        }

        switch ($section['kind']) {
            case 'hero':
                $second = $to('services') ?? ($onepager && in_array('services', array_column($homeSections, 'kind'), true) ? '#' . self::slug(Sections::KINDS['services'][str_starts_with($default, 'de') ? 'de' : 'en']) : null);

                return [
                    'kicker' => $copy['kicker'], 'ghost' => $copy['trade'], 'heading' => self::voices($copy['headline'])[0], 'accent' => self::voices($copy['headline'])[1], 'lead' => $copy['lead'], 'primary_label' => $copy['primary'], 'primary_href' => $contact,
                    'secondary_label' => $second !== null ? ($servicesNav !== null ? ($de ? "{$servicesNav} ansehen" : 'See ' . lcfirst($servicesNav)) : ($de ? 'Mehr erfahren' : 'Learn more')) : '', 'secondary_href' => $second ?? '#',
                ];
            case 'pagehero':
                $lead = match ($page['key']) {
                    'services' => $copy['services_lead'], 'about' => $copy['about_lead'], 'contact' => $copy['contact_lead'], 'gallery' => $copy['gallery_lead'], 'prices' => $copy['prices'][1], default => self::lead($page['key'], $l),
                };

                return ['heading' => $title, 'lead' => $lead];
            case 'services':
                return ['heading' => $copy['services'][0], 'intro' => $home ? $copy['services'][1] : '', 'link_label' => $home && $to('services') !== null ? ($de ? 'Mehr dazu' : 'Find out more') : '', 'link_href' => $to('services') ?? '#',
                    'more_heading' => $copy['cta'][0], 'more_label' => $copy['primary'], 'more_href' => $contact] + $items($copy['items']);
            case 'statement':
                return ['text' => $copy['statement']];
            case 'about':
                return ['heading' => $copy['about'][0], 'text_1' => $copy['about'][1], 'text_2' => $copy['about'][2] ?? '', 'link_label' => $home && $to('about') !== null ? ($de ? 'Mehr über uns' : 'More about us') : '', 'link_href' => $to('about') ?? '#'];
            case 'values':
            case 'process':
                return ['heading' => $copy[$section['kind']][0], 'intro' => $copy[$section['kind']][1]] + $items($copy[$section['kind']][2]);
            case 'faq':
                return ['heading' => $copy['faq'][0]] + $items($copy['faq'][1], 'question', 'answer');
            case 'gallery':
                // The library shows a mood, not the business: only the owner's own pictures may say "our rooms".
                return ['heading' => $ownPictures ? $copy['gallery'] : ($de ? 'Eindrücke' : 'Impressions')];
            case 'stats':
                return $rows($copy['own']['stats']);
            case 'quotes':
                return ['heading' => $copy['quotes']] + $rows($copy['own']['quotes']);
            case 'team':
                return ['heading' => $copy['team'][0], 'intro' => $copy['team'][1]] + $rows($copy['own']['team']);
            case 'history':
                return ['heading' => $de ? 'Unsere Geschichte' : 'Our history', 'intro' => ''] + $rows($copy['own']['history']);
            case 'prices':
            case 'projects':
            case 'dates':
                [$entries, $frame] = $own($section['kind']);

                return $frame + $rows($entries);
            case 'jobs':
                return ['heading' => (string) Offer::heading('jobs', $trade, $l), 'intro' => $page['key'] === 'jobs' ? '' : self::lead('jobs', $l), 'apply_label' => $de ? 'Schreiben Sie uns' : 'Write to us', 'apply_href' => $contact] + $rows($copy['own']['jobs']);
            case 'area':
                return ['heading' => (string) Offer::heading('area', $trade, $l), 'intro' => ''] + $rows($copy['own']['area']);
            case 'cta':
                $phone = trim((string) $brief->get('facts.phone', ''));

                return ['heading' => self::voices($copy['cta'][0], false)[0], 'accent' => self::voices($copy['cta'][0], false)[1], 'intro' => $copy['cta'][1], 'primary_label' => $copy['primary'], 'primary_href' => $contact, 'secondary_label' => $phone, 'secondary_href' => $phone !== '' ? 'tel:' . preg_replace('/[^0-9+]/', '', $phone) : '#'];
            case 'contact':
                return ['heading' => $home ? $copy['cta'][0] : $title, 'intro' => $copy['contact_lead']];
            case 'visit':
                return ['heading' => $copy['visit']];
            case 'band':
                return $items(array_map(static fn (array $item): array => [$item[0], ''], $copy['items']));
            case 'call':
                return ['heading' => $de ? 'Rufen Sie uns an.' : 'Give us a call.', 'intro' => $de ? 'Am schnellsten geht es am Telefon. Wir nehmen uns Zeit für Ihre Frage.' : 'The phone is quickest. We take time for your question.', 'heading_2' => $de ? 'Schreiben Sie uns.' : 'Write to us.', 'intro_2' => $copy['contact_lead'], 'primary_label' => $copy['primary'], 'primary_href' => $contact];
            case 'text':
                return $this->legal($page['key'], $de, $brief);
            default:
                return [];
        }
    }

    /**
     * The legal pages' structure with everything the owner already told filled in.
     *
     * @return array<string, string>
     */
    private function legal(string $type, bool $de, CreationBrief $brief): array
    {
        $paragraphs = Wording::legal($type, $de);
        $fact = static fn (string $key): string => trim((string) $brief->get('facts.' . $key, ''));
        $place = trim($fact('postal_code') . ' ' . $fact('city'));
        $known = array_filter([
            '[Firmenname] [Rechtsform]' => $brief->brand(), '[Company name] [legal form]' => $brief->brand(),
            '[Straße Hausnummer]' => $fact('street'), '[Street and number]' => $fact('street'), '[PLZ Ort]' => $place, '[Postcode and city]' => $place, '[postcode and city]' => $place, '[Country]' => $fact('country'),
            '[Telefonnummer]' => $fact('phone'), '[Phone number]' => $fact('phone'), '[E-Mail-Adresse]' => $fact('email'), '[E-mail address]' => $fact('email'),
        ], static fn (string $v): bool => $v !== '');
        $out = [];
        for ($i = 1; $i <= 4; $i++) {
            $out['text_' . $i] = strtr($paragraphs[$i - 1] ?? '', $known);
        }

        return $out;
    }

    /** @param array<string, string> $words */
    private function count(string $kind, array $words): int
    {
        if ($kind === 'text') {
            return 4;
        }
        if ($kind === 'gallery') {
            return 4;
        }
        $n = 0;
        while (array_filter(array_keys($words), static fn (string $k): bool => str_starts_with($k, 'item_' . ($n + 1) . '_')) !== []) {
            $n++;
        }

        return $n;
    }

    /** The props of a layout that show a picture. @return list<string> */
    private function pictureProps(string $kind, string $layout, int $n): array
    {
        $need = Sections::LAYOUTS[$kind][$layout];
        if ($kind === 'team' || $kind === 'projects') {
            return [];
        }
        $props = [];
        for ($i = 1; $i <= ($need['image'] ?? 0); $i++) {
            $props[] = $i === 1 ? 'image' : 'image_' . $i;
        }
        for ($i = 1; $i <= min($need['items'] ?? 0, $kind === 'gallery' ? 99 : $n); $i++) {
            $props[] = "item_{$i}_image";
        }

        return $props;
    }

    /** The line above a section's heading. */
    private static function label(string $kind, string $locale, string $trade): string
    {
        $called = $kind === 'faq' || $kind === 'team' ? null : Offer::name($kind, $trade, $locale);
        if ($called !== null) {
            return $called;
        }
        $words = ['services' => ['Leistungen', 'Services'], 'about' => ['Über uns', 'About us'], 'values' => ['Haltung', 'What we stand for'], 'process' => ['So läuft es', 'How it works'], 'gallery' => ['Einblicke', 'Insights'], 'history' => ['Damals und heute', 'Then and now'], 'quotes' => ['Stimmen', 'Voices'], 'team' => ['Team', 'Team'], 'prices' => ['Preise', 'Prices'], 'faq' => ['Fragen', 'Questions'], 'contact' => ['Kontakt', 'Contact'], 'visit' => ['Vor Ort', 'On site']];

        return $words[$kind][str_starts_with($locale, 'de') ? 0 : 1] ?? '';
    }

    /**
     * A headline in two voices: it turns where it takes a breath — at a full
     * stop, at a comma, or before its last words.
     *
     * @return array{0: string, 1: string}
     */
    public static function voices(string $headline, bool $always = true): array
    {
        if (preg_match('/^(.+[.!?])\s+(\S.*)$/u', $headline, $m) === 1 || preg_match('/^([^,]{3,},)\s+(\S.{5,})$/u', $headline, $m) === 1) {
            return [$m[1], $m[2]];
        }
        $words = preg_split('/\s+/u', trim($headline)) ?: [];
        if (!$always || count($words) < 3) {
            return [$headline, ''];
        }
        $turn = count($words) > 3 ? 2 : 1;

        return [implode(' ', array_slice($words, 0, -$turn)), implode(' ', array_slice($words, -$turn))];
    }

    private function sceneFor(string $title): ?string
    {
        foreach (self::SERVICE_SCENES as $scene => $pattern) {
            if (preg_match($pattern, $title) === 1) {
                return $scene;
            }
        }

        return null;
    }

    // ── Structure ────────────────────────────────────────────

    /**
     * The pages with their sections, decided to the last layout and tone.
     *
     * @param array<string, mixed> $choice
     * @param array<string, mixed> $look
     * @param list<string> $locales
     * @param array<string, array<string, mixed>> $copy
     * @param list<string> $facts
     * @return list<array<string, mixed>>
     */
    private function pages(array $choice, array $look, array $locales, string $brand, array $copy, bool $onepager, int $seed, int $ownPictures, array $facts, CreationBrief $brief, bool $dark): array
    {
        $chosen = $choice['pages'] ?? array_map(static fn (string $type): array => ['type' => $type, 'sections' => null], array_values(array_filter(
            $onepager ? ['home'] : SignatureBrief::PAGES,
            static fn (string $type): bool => match ($type) {
                // A list becomes a page as soon as the owner fills it.
                'prices', 'projects', 'dates', 'jobs' => $choice[$type] !== [],
                'team' => count($choice['team']) > 8,
                'gallery' => $ownPictures >= 5,
                'faq' => false,
                default => true,
            },
        )));
        // A page about a list without entries would be a heading and nothing else.
        $chosen = array_values(array_filter($chosen, static fn (array $entry): bool => !in_array($entry['type'], self::OWNER, true) || $choice[$entry['type']] !== []));
        $industry = Trades::key((string) $brief->get('project.industry', '') ?: null, (string) $brief->get('project.subindustry', '') ?: null);
        $only = count($chosen) === 1;
        $pages = [];
        foreach ($chosen as $position => $entry) {
            $sections = $entry['sections'] ?? $this->recipe($entry['type'], $look, $choice, $only, $ownPictures, $facts);
            $pages[] = $this->page($entry['type'], self::title($entry['type'], $industry, $locales[0]), $position + 1, $locales, $brand, $copy, $industry, $this->arranged($entry['type'], $sections, $look, $seed, $choice, $facts, $dark));
        }
        if ((bool) $brief->get('options.legal_pages', true)) {
            foreach (['imprint', 'privacy'] as $k => $type) {
                $pages[] = $this->page($type, self::title($type, $industry, $locales[0]), count($chosen) + $k + 1, $locales, $brand, $copy, $industry, $this->arranged($type, [['kind' => 'pagehero', 'layout' => 'plain', 'tone' => 'paper'], ['kind' => 'text', 'tone' => 'paper']], $look, $seed, $choice, $facts, $dark));
            }
        }

        return $pages;
    }

    /** The sections a page starts with. @return list<array{kind: string, tone: string}> */
    private function recipe(string $type, array $look, array $choice, bool $only, int $ownPictures, array $facts): array
    {
        $cta = 'paper';
        foreach ($look['home'] as [$kind, $tone]) {
            $cta = $kind === 'cta' ? $tone : $cta;
        }
        $given = static fn (string $key): bool => $choice[$key] !== [];
        $list = match ($type) {
            'home' => $look['home'],
            'services' => [['pagehero', 'paper'], ['services', 'paper'], ['process', 'soft'], ['faq', 'paper'], ['cta', $cta]],
            'prices', 'projects', 'dates', 'team' => [['pagehero', 'paper'], [$type, 'paper'], ['cta', $cta]],
            'jobs' => [['pagehero', 'paper'], ['jobs', 'paper'], ['values', 'soft'], ['cta', $cta]],
            'faq' => [['pagehero', 'paper'], ['faq', 'paper', 'center'], ['cta', $cta]],
            'gallery' => [['pagehero', 'paper'], ['gallery', 'paper'], ['cta', $cta]],
            'about' => [['pagehero', 'paper'], ['about', 'paper'], ['values', 'soft'], ['cta', $cta]],
            default => $given('area') ? [['contact', 'paper'], ['area', 'soft'], ['faq', 'paper']] : [['contact', 'paper'], ['faq', 'soft']],
        };
        if ($ownPictures < 5 && $type !== 'gallery') {
            // A gallery is for the owner's own pictures; library scenes would only pretend.
            $list = array_values(array_filter($list, static fn (array $s): bool => $s[0] !== 'gallery'));
        }
        if ($type === 'home') {
            // The owner's own evidence goes where it convinces: figures after the opening's offer, voices before the close.
            $before = static function (string $at, array $insert) use (&$list): void {
                $i = array_search($at, array_column($list, 0), true);
                array_splice($list, $i === false ? count($list) : $i, 0, [$insert]);
            };
            if ($given('stats')) {
                $before('about', ['stats', 'paper']);
            }
            // What it has to show stands right behind what it offers; what is coming up, before who it is.
            if ($given('projects')) {
                $i = (int) array_search('services', array_column($list, 0), true);
                array_splice($list, $i + 1, 0, [['projects', 'paper']]);
            }
            if ($given('dates')) {
                $before('about', ['dates', 'soft']);
            }
            if ($given('area')) {
                $before(in_array('faq', array_column($list, 0), true) ? 'faq' : 'cta', ['area', 'paper']);
            }
            if ($given('quotes')) {
                $before('cta', ['quotes', 'soft']);
            }
            if ($only) {
                $list = array_values(array_filter($list, static fn (array $s): bool => $s[0] !== 'cta'));
                if (!in_array('about', array_column($list, 0), true)) {
                    $list[] = ['about', 'paper'];
                }
                foreach (['history', 'prices', 'team', 'jobs'] as $extra) {
                    if ($given($extra)) {
                        $list[] = [$extra, 'paper'];
                    }
                }
                $list[] = ['contact', 'soft'];
            }
        }
        if ($type === 'about') {
            $extra = [];
            foreach (['stats', 'history', 'team'] as $kind) {
                if ($given($kind)) {
                    $extra[] = [$kind, $kind === 'history' ? ($look['history'] ?? 'soft') : 'paper'];
                }
            }
            if ($ownPictures >= 4) {
                $extra[] = ['gallery', 'paper'];
            }
            array_splice($list, 3, 0, $extra);
        }

        return array_map(static fn (array $s): array => ['kind' => $s[0], 'tone' => $s[1]] + (isset($s[2]) ? ['layout' => $s[2]] : []), $list);
    }

    /**
     * Every section with its id, layout and tone.
     *
     * @param list<array<string, mixed>> $sections
     * @return list<array{id: string, kind: string, layout: string, tone: string}>
     */
    private function arranged(string $type, array $sections, array $look, int $seed, array $choice, array $facts, bool $dark): array
    {
        $out = [];
        $offset = $type === 'home' ? 0 : 1;
        foreach ($sections as $section) {
            $kind = (string) $section['kind'];
            // Facts only the owner has: without them there is nothing to show.
            if ((in_array($kind, self::OWNER, true) && $choice[$kind] === []) || ($kind === 'call' && !in_array('phone', $facts, true))) {
                continue;
            }
            $id = (string) ($section['id'] ?? $kind);
            for ($base = $id, $n = 2; in_array($id, array_column($out, 'id'), true); $n++) {
                $id = $base . '-' . $n;
            }
            $layouts = $look['layouts'][$kind] ?? array_keys(Sections::LAYOUTS[$kind]);
            if ($kind === 'pagehero' && in_array($type, self::OWN_PAGE, true)) {
                // The list is what the page is about; a mood picture above it would only stand in the way.
                $layouts = array_values(array_diff($layouts, ['image'])) ?: ['plain'];
            }
            // Every variation turns the kinds at a different pace, so two of them never share a page.
            $turn = $kind === 'hero' ? $seed : intdiv($seed * 7 + strlen($kind) * ($seed > 0 ? 1 : 0), 3);
            $layout = $section['layout'] ?? $layouts[($turn + $offset) % count($layouts)];
            $out[] = ['id' => $id, 'kind' => $kind, 'layout' => (string) $layout, 'tone' => (string) ($section['tone'] ?? 'paper')];
        }
        $header = (string) ($choice['header'] ?? $look['layouts']['header'][$seed % count($look['layouts']['header'])]);
        foreach ($out as $i => $section) {
            $staged = in_array($section['kind'] . '.' . $section['layout'], self::STAGED, true);
            // A header over the picture is written in light type, so on a light website every page opens dark.
            if ($staged || ($i === 0 && in_array($header, ['overlay', 'stage'], true))) {
                $out[$i]['tone'] = $dark ? ($section['tone'] === 'soft' ? 'soft' : 'paper') : 'slab';
            }
        }

        return $out !== [] ? $out : [['id' => $type === 'home' ? 'hero' : 'pagehero', 'kind' => $type === 'home' ? 'hero' : 'pagehero', 'layout' => $type === 'home' ? $look['layouts']['hero'][0] : 'plain', 'tone' => 'paper']];
    }

    /** @param list<string> $locales @param array<string, array<string, mixed>> $copy @param list<array<string, mixed>> $sections @return array<string, mixed> */
    private function page(string $type, string $title, int $position, array $locales, string $brand, array $copy, string $industry, array $sections): array
    {
        $seo = static function (string $l) use ($type, $brand, $copy, $industry): string {
            $de = str_starts_with($l, 'de');
            $t = self::title($type, $industry, $l);

            return mb_substr(match ($type) {
                'home' => $copy[$l]['lead'],
                'services' => $copy[$l]['services'][0] . ': ' . implode(', ', array_slice(array_column($copy[$l]['items'], 0), 0, 5)) . '.',
                'about' => $copy[$l]['about'][1],
                'contact' => $copy[$l]['contact_lead'],
                'jobs' => self::lead('jobs', $l),
                'projects', 'dates' => $t . ($de ? " von {$brand}: " : " of {$brand}: ") . implode(', ', array_slice(array_column($copy[$l]['own'][$type], 'title'), 0, 4)) . '.',
                default => $de ? "{$t} von {$brand}." : "{$t} of {$brand}.",
            }, 0, 300);
        };
        // A search result and a browser tab name the business, not just "Home".
        $name = static fn (string $l): string => mb_substr($type === 'home'
            ? $brand . ($copy[$l]['kicker'] !== '' ? ' · ' . $copy[$l]['kicker'] : '')
            : self::title($type, $industry, $l) . ' · ' . $brand, 0, 120);
        $i18n = [];
        foreach (array_slice($locales, 1) as $l) {
            $t = self::title($type, $industry, $l);
            $i18n[$l] = ['title' => $t, 'nav' => $t, 'seo_title' => $name($l), 'seo_description' => $seo($l)];
        }
        $slug = $type === 'home' ? 'home' : self::slug($title);

        return [
            'key' => $type, 'type' => $type === 'prices' ? 'pricing' : $type, 'title' => $title, 'nav' => $title, 'slug' => $slug, 'path' => $type === 'home' ? '/' : '/' . $slug,
            'parent' => null, 'position' => $position, 'seo_title' => $name($locales[0]), 'seo_description' => $seo($locales[0]), 'template' => 'standard', 'legal' => in_array($type, ['imprint', 'privacy'], true),
            'i18n' => $i18n, 'item' => null, 'custom_sections' => null, 'sections' => $sections,
        ];
    }

    /** One sentence below the title of a page that shows a list. */
    private static function lead(string $type, string $locale): string
    {
        $de = str_starts_with($locale, 'de');

        return match ($type) {
            'jobs' => $de ? 'Wir freuen uns, von Ihnen zu hören. Ein paar Zeilen über Sie genügen für den Anfang.' : 'We look forward to hearing from you. A few lines about yourself are enough to begin with.',
            'faq' => $de ? 'Ihre Frage ist nicht dabei? Schreiben Sie uns.' : 'Is your question missing? Write to us.',
            default => '',
        };
    }

    /** @param string $trade the trade, or its industry; empty for what everybody calls it */
    public static function title(string $type, string $trade, string $locale): string
    {
        $industry = (string) (strstr($trade, '.', true) ?: $trade);
        $called = Offer::name($type, $trade, $locale);
        if ($called !== null) {
            return $called;
        }
        $l = str_starts_with($locale, 'de') ? 0 : 1;
        if ($type === 'services') {
            return (match ($industry) {
                'hospitality', 'wellness', 'education' => ['Angebot', 'What we offer'], 'nonprofit', 'leisure' => ['Angebote', 'What we do'], 'retail' => ['Sortiment', 'Range'], 'public' => ['Themen', 'Topics'], 'culture', 'agriculture' => ['Angebot', 'What we offer'], default => ['Leistungen', 'Services'],
            })[$l];
        }

        return ['home' => ['Startseite', 'Home'], 'prices' => ['Preise', 'Prices'], 'gallery' => ['Bilder', 'Pictures'], 'about' => ['Über uns', 'About us'], 'contact' => ['Kontakt', 'Contact'], 'imprint' => ['Impressum', 'Legal notice'], 'privacy' => ['Datenschutz', 'Privacy']][$type][$l];
    }

    /** @param array<string, string> $paths */
    private function contactHref(array $paths, bool $onepager, string $l, string $default, bool $frame = false): string
    {
        if (isset($paths['contact'])) {
            return WebLocalization::localizePath($paths['contact'], $l, $default);
        }
        $anchor = '#' . self::slug(Sections::KINDS['contact'][str_starts_with($default, 'de') ? 'de' : 'en']);

        return $frame ? rtrim(WebLocalization::localizePath('/', $l, $default), '/') . '/' . $anchor : $anchor;
    }

    /** @param list<array<string, mixed>> $pages @param list<string> $locales @return list<array<string, mixed>> */
    private function menus(array $pages, array $locales, bool $onepager): array
    {
        $de = str_starts_with($locales[0], 'de');
        $main = $legal = [];
        foreach ($pages as $page) {
            $i18n = [];
            foreach (array_slice($locales, 1) as $l) {
                $i18n[$l] = ['label' => $page['i18n'][$l]['nav']];
            }
            $entry = ['label' => $page['nav'], 'page' => $page['key'], 'url' => null, 'i18n' => $i18n, 'children' => []];
            if ($page['legal']) {
                $legal[] = $entry;
            } elseif ($page['key'] !== 'home') {
                $main[] = $entry;
            }
        }
        if ($main === []) {
            // One page: the menu jumps to its sections.
            foreach ($pages[0]['sections'] as $i => $section) {
                if ($i === 0 || in_array($section['kind'], ['cta', 'statement', 'stats', 'gallery'], true)) {
                    continue;
                }
                $i18n = [];
                foreach (array_slice($locales, 1) as $l) {
                    $i18n[$l] = ['label' => Sections::KINDS[$section['kind']][str_starts_with($l, 'de') ? 'de' : 'en']];
                }
                $main[] = ['label' => Sections::KINDS[$section['kind']][$de ? 'de' : 'en'], 'page' => null, 'url' => '/#' . $section['props']['anchor'], 'i18n' => $i18n, 'children' => []];
            }
        }
        // A line of text holds only so many words: what matters least moves to the full menu and the footer.
        $line = $main;
        foreach (['faq', 'gallery', 'team', 'jobs', 'dates', 'about', 'prices', 'area', 'process', 'values', 'history', 'text'] as $key) {
            if (count($line) > self::MENU) {
                $line = array_values(array_filter($line, static fn (array $entry): bool => $entry['page'] !== $key && !str_ends_with((string) $entry['url'], '#' . self::slug(Sections::KINDS[$key][$de ? 'de' : 'en'] ?? '-'))));
            }
        }
        $line = array_slice($line, 0, self::MENU);

        return [
            ['identifier' => 'main', 'name' => $de ? 'Hauptnavigation' : 'Main navigation', 'items' => $line],
            ['identifier' => 'footer', 'name' => $de ? 'Fußzeile' : 'Footer', 'items' => $main],
            ['identifier' => 'legal', 'name' => $de ? 'Rechtliches' : 'Legal', 'items' => $legal],
        ];
    }

    // ── Contact ──────────────────────────────────────────────

    /** One form per language: the forms model has no translations per field. @param list<string> $locales @param array<string, array<string, mixed>> $copy @return list<array<string, mixed>> */
    private function forms(CreationBrief $brief, array $locales, string $slug, string $name, string $trade, array $copy): array
    {
        $forms = [];
        foreach ($locales as $l) {
            $de = str_starts_with($l, 'de');
            $asked = Offer::fields($trade, in_array('appointments', (array) $brief->get('goals', []), true), array_column($copy[$l]['items'], 0), $l);
            $fields = [
                ['id' => 'fld_name', 'key' => 'name', 'type' => 'text', 'label' => 'Name', 'required' => true, 'accessibility' => ['autocomplete' => 'name'], 'layout' => ['width' => 'half']],
                ['id' => 'fld_email', 'key' => 'email', 'type' => 'email', 'label' => $de ? 'E-Mail' : 'E-mail', 'required' => true, 'accessibility' => ['autocomplete' => 'email'], 'layout' => ['width' => 'half']],
                ['id' => 'fld_phone', 'key' => 'phone', 'type' => 'tel', 'label' => $de ? 'Telefon (optional)' : 'Phone (optional)', 'required' => false, 'accessibility' => ['autocomplete' => 'tel'], 'layout' => ['width' => count($asked) % 2 === 1 ? 'half' : 'full']],
                ...$asked,
            ];
            $fields[] = ['id' => 'fld_message', 'key' => 'message', 'type' => 'textarea', 'label' => $de ? 'Ihre Nachricht' : 'Your message', 'required' => true, 'validation' => ['min_length' => 10, 'max_length' => 4000], 'layout' => ['rows' => 5]];
            $fields[] = ['id' => 'fld_consent', 'key' => 'consent', 'type' => 'checkbox', 'label' => $de ? 'Ich bin einverstanden, dass meine Angaben zur Bearbeitung meiner Anfrage verwendet werden.' : 'I agree that my details are used to handle my enquiry.', 'required' => true];
            $actions = [['id' => 'act_store', 'type' => 'store', 'label' => $de ? 'Einsendung speichern' : 'Store submission']];
            $email = (string) $brief->get('facts.email', '');
            if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) !== false) {
                $actions[] = ['id' => 'act_email', 'type' => 'email', 'label' => $de ? 'Benachrichtigung per E-Mail' : 'E-mail notification', 'enabled' => true, 'config' => ['to' => [['kind' => 'address', 'value' => $email]], 'reply_to' => ['kind' => 'field', 'value' => 'email'], 'subject' => ($de ? 'Neue Anfrage über ' : 'New enquiry via ') . trim((string) preg_replace('/[\r\n\t]+/', ' ', $name))]];
            }
            $forms[] = [
                'key' => 'contact-' . $l, 'locale' => $l, 'identifier' => $slug . '-kontakt' . ($l === $locales[0] ? '' : '-' . $l),
                'name' => $name . ' · ' . ($de ? 'Kontakt' : 'Contact') . (count($locales) > 1 ? ' (' . strtoupper($l) . ')' : ''),
                'schema' => ['version' => 1, 'steps' => [['id' => 'step_1', 'key' => 'step_1', 'title' => $de ? 'Kontakt' : 'Contact', 'fields' => $fields, 'next' => ['rules' => [], 'default' => null]]]],
                'settings' => [
                    'submit_label' => $de ? 'Nachricht senden' : 'Send message', 'processing_label' => $de ? 'Wird gesendet …' : 'Sending…',
                    'success' => ['mode' => 'message', 'heading' => $de ? 'Vielen Dank!' : 'Thank you!', 'message' => $de ? 'Ihre Nachricht ist angekommen. Wir melden uns so bald wie möglich bei Ihnen.' : 'Your message has arrived. We will get back to you as soon as we can.'],
                ],
                'actions' => $actions,
            ];
        }

        return $forms;
    }

    /** @param list<string> $locales @return array<string, mixed> */
    private static function formNode(string $id, array $locales): array
    {
        $i18n = [];
        foreach (array_slice($locales, 1) as $l) {
            $i18n[$l] = ['form_id' => CreationPlan::FORM_REF . 'contact-' . $l];
        }

        return [
            'id' => $id, 'type' => 'element', 'name' => 'Form', 'children' => [],
            'props' => ['tag' => 'form', 'text' => '', 'attributes' => [], 'form_id' => CreationPlan::FORM_REF . 'contact-' . $locales[0]],
            'classes' => '', 'styles' => [], 'responsiveStyles' => [], 'visibility' => ['desktop' => true, 'tablet' => true, 'mobile' => true],
            'bindings' => $i18n === [] ? [] : ['$i18n' => $i18n], 'metadata' => [],
        ];
    }

    /** @return array<string, string> only what the owner told; a missing fact is empty, never a prompt on the website */
    private function business(CreationBrief $brief, string $brand): array
    {
        $fact = static fn (string $key): string => trim((string) $brief->get('facts.' . $key, ''));

        return [
            'name' => $brand, 'tagline' => (string) $brief->get('project.tagline', ''), 'street' => $fact('street'), 'city' => trim($fact('postal_code') . ' ' . $fact('city')), 'country' => $fact('country'),
            'phone' => $fact('phone'), 'phone_href' => $fact('phone') !== '' ? 'tel:' . preg_replace('/[^0-9+]/', '', $fact('phone')) : '#',
            'email' => $fact('email'), 'email_href' => $fact('email') !== '' ? 'mailto:' . $fact('email') : '#', 'hours' => $fact('hours'),
        ];
    }

    /** German-aware slug: umlauts transliterated, not dropped. */
    private static function slug(string $text): string
    {
        $text = strtr(mb_strtolower($text), ['ä' => 'ae', 'ö' => 'oe', 'ü' => 'ue', 'ß' => 'ss', 'é' => 'e', 'è' => 'e', 'à' => 'a', 'ç' => 'c', '&' => 'und']);
        $slug = trim((string) preg_replace('/[^a-z0-9]+/', '-', $text), '-');

        return $slug !== '' ? $slug : 'seite';
    }

    /** Editing handles for the wizard's canvas: which prop an element shows, and which section it stands in. */
    private static function marked(string $html): string
    {
        $html = (string) preg_replace('/ p="([a-z0-9_]+)"/', '$0 data-sig-text="$1"', $html);
        $html = (string) preg_replace('/ p:src="([a-z0-9_]+)"/', '$0 data-sig-image="$1"', $html);

        return (string) preg_replace('/^(\s*<[a-z]+)/', '$1 p:data-sig="sig"', $html, 1);
    }
}
