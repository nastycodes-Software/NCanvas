<?php

declare(strict_types=1);

// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Messages are sent as JSON and escaped where they are shown.

namespace NCanvas\Engine\Blueprints\Signature;

/**
 * The layouts of a Signature website, as markup ({@see Markup}).
 *
 * Every method draws one layout of one kind. A layout is a composition, not a
 * decoration: what it needs (a picture, a number of items) is declared in
 * {@see self::LAYOUTS}, and a layout that cannot be filled is never chosen.
 * Colours and shapes come from the `~names` of the look, so each layout works
 * in every look and on every tone.
 */
final class Sections
{
    use CharacterSections;
    use EntrySections;
    use HeritageSections;
    use ShowroomSections;
    use StageSections;

    /** kind → layout → name, and what it needs: `image` pictures of its own, `items` the pictures its items show. */
    public const LAYOUTS = [
        'header' => [
            'middle' => ['de' => 'Name in der Mitte', 'en' => 'Name in the middle'],
            'bar' => ['de' => 'Zeile', 'en' => 'Bar'],
            'center' => ['de' => 'Zentriertes Logo', 'en' => 'Centred logo'],
            'overlay' => ['de' => 'Über dem Bild', 'en' => 'Over the image'],
            'stage' => ['de' => 'Menü über das ganze Fenster', 'en' => 'Full-window menu'],
            'card' => ['de' => 'Schwebende Karte', 'en' => 'Floating card'],
            'topbar' => ['de' => 'Mit Kontaktzeile', 'en' => 'With contact line'],
            'label' => ['de' => 'Hängendes Logo', 'en' => 'Hanging logo'],
        ],
        'hero' => [
            'stage' => ['de' => 'Bühne', 'en' => 'Stage', 'image' => 1],
            'cinema' => ['de' => 'Kino', 'en' => 'Cinema', 'image' => 1],
            'editorial' => ['de' => 'Titelseite', 'en' => 'Front page', 'image' => 1],
            'grid' => ['de' => 'Raster', 'en' => 'Grid', 'image' => 1],
            'portrait' => ['de' => 'Bogen', 'en' => 'Arch', 'image' => 2],
            'poster' => ['de' => 'Plakat', 'en' => 'Poster', 'image' => 1],
            'tiles' => ['de' => 'Kacheln Kante an Kante', 'en' => 'Edge-to-edge tiles', 'image' => 3],
            'ghost' => ['de' => 'Bild vor großem Wort', 'en' => 'Picture before a large word', 'image' => 1],
            'panel' => ['de' => 'Bildfläche', 'en' => 'Image panel', 'image' => 1],
            'split' => ['de' => 'Text und Bild', 'en' => 'Text and image', 'image' => 1],
            'duo' => ['de' => 'Überschrift über Bild', 'en' => 'Headline above image', 'image' => 1],
            'type' => ['de' => 'Nur Schrift', 'en' => 'Type only'],
            'night' => ['de' => 'Nachtbild', 'en' => 'Night picture', 'image' => 1],
            'glow' => ['de' => 'Lichtschein', 'en' => 'Glow', 'image' => 1],
            'field' => ['de' => 'Zeichenfeld', 'en' => 'Character field'],
            'frame' => ['de' => 'Versetztes Bild', 'en' => 'Offset picture', 'image' => 1],
            'labels' => ['de' => 'Worte auf Streifen', 'en' => 'Words on strips', 'image' => 1],
            'chapter' => ['de' => 'Kapitelanfang', 'en' => 'Chapter opening', 'image' => 1],
            'step' => ['de' => 'Mit Absatz', 'en' => 'With a step', 'image' => 1],
            'round' => ['de' => 'Rundes Bild', 'en' => 'Round picture', 'image' => 1],
            'welcome' => ['de' => 'Begrüßung', 'en' => 'Welcome', 'image' => 1],
        ],
        'pagehero' => [
            'plain' => ['de' => 'Überschrift', 'en' => 'Heading'],
            'center' => ['de' => 'Zentriert', 'en' => 'Centred'],
            'image' => ['de' => 'Mit Bild', 'en' => 'With image', 'image' => 1],
            'glow' => ['de' => 'Lichtschein', 'en' => 'Glow'],
        ],
        'services' => [
            'tiles' => ['de' => 'Kacheln Kante an Kante', 'en' => 'Edge-to-edge tiles', 'items' => 5],
            'duo' => ['de' => 'Halb Bild, halb Karte', 'en' => 'Half picture, half card', 'items' => 4],
            'pile' => ['de' => 'Bilderstapel', 'en' => 'Piled pictures', 'items' => 4],
            'tabs' => ['de' => 'Bilder mit Schild', 'en' => 'Pictures with a tab', 'items' => 4],
            'seals' => ['de' => 'Siegel', 'en' => 'Seals'],
            'tags' => ['de' => 'Schilder', 'en' => 'Signs'],
            'tales' => ['de' => 'Kapitel', 'en' => 'Chapters', 'items' => 3],
            'rail' => ['de' => 'Bilderschiene', 'en' => 'Picture track', 'items' => 12],
            'icons' => ['de' => 'Raster mit Zeichen', 'en' => 'Grid with icons'],
            'bento' => ['de' => 'Kacheln', 'en' => 'Tiles', 'image' => 1],
            'cards' => ['de' => 'Bildkarten', 'en' => 'Image cards', 'items' => 3],
            'rows' => ['de' => 'Große Zeilen', 'en' => 'Large rows', 'items' => 3],
            'index' => ['de' => 'Verzeichnis', 'en' => 'Index'],
            'grid' => ['de' => 'Raster', 'en' => 'Grid'],
            'menu' => ['de' => 'Karte mit Bild', 'en' => 'Menu with image', 'image' => 1],
        ],
        'statement' => [
            'large' => ['de' => 'Großer Satz', 'en' => 'Large statement'],
            'aside' => ['de' => 'Satz mit Bild', 'en' => 'Statement with image', 'image' => 1],
            'picture' => ['de' => 'Satz auf Bild', 'en' => 'Statement on image', 'image' => 1],
        ],
        'about' => [
            'half' => ['de' => 'Halb und halb', 'en' => 'Half and half', 'image' => 1],
            'band' => ['de' => 'Bilder auf Farbband', 'en' => 'Pictures on a colour band', 'image' => 2],
            'split' => ['de' => 'Bild und Text', 'en' => 'Image and text', 'image' => 1],
            'wide' => ['de' => 'Breites Bild', 'en' => 'Wide image', 'image' => 1],
            'overlap' => ['de' => 'Zwei Bilder', 'en' => 'Two images', 'image' => 2],
            'card' => ['de' => 'Karte über Bild', 'en' => 'Card over picture', 'image' => 1],
        ],
        'values' => [
            'columns' => ['de' => 'Spalten', 'en' => 'Columns'],
            'list' => ['de' => 'Liste', 'en' => 'List'],
            'board' => ['de' => 'Tafel', 'en' => 'Board'],
            'panel' => ['de' => 'Farbfläche', 'en' => 'Colour panel'],
        ],
        'process' => [
            'steps' => ['de' => 'Schritte', 'en' => 'Steps'],
            'timeline' => ['de' => 'Zeitachse', 'en' => 'Timeline'],
            'story' => ['de' => 'Mitlaufende Etappen', 'en' => 'Scroll story'],
        ],
        'history' => [
            'reel' => ['de' => 'Zeitreise', 'en' => 'Journey through time'],
            'line' => ['de' => 'Zeitstrahl', 'en' => 'Line of time'],
            'rows' => ['de' => 'Chronik', 'en' => 'Chronicle'],
        ],
        'gallery' => [
            'mosaic' => ['de' => 'Mosaik', 'en' => 'Mosaic', 'items' => 4],
            'strip' => ['de' => 'Bildstreifen', 'en' => 'Image strip', 'items' => 4],
            'pair' => ['de' => 'Bildpaar', 'en' => 'Pair of images', 'items' => 2],
        ],
        'stats' => ['row' => ['de' => 'Zahlen', 'en' => 'Figures']],
        'quotes' => [
            'single' => ['de' => 'Großes Zitat', 'en' => 'Large quote'],
            'grid' => ['de' => 'Zitatraster', 'en' => 'Grid of quotes'],
        ],
        'team' => ['grid' => ['de' => 'Porträts', 'en' => 'Portraits']],
        'prices' => [
            'list' => ['de' => 'Preisliste', 'en' => 'Price list'],
            'cards' => ['de' => 'Pakete', 'en' => 'Packages'],
            'menu' => ['de' => 'Speisekarte', 'en' => 'Menu'],
        ],
        'projects' => [
            'grid' => ['de' => 'Große Bilder', 'en' => 'Large pictures', 'items' => 24],
            'rows' => ['de' => 'Bild und Text im Wechsel', 'en' => 'Picture and text in turn', 'items' => 24],
            'cards' => ['de' => 'Hochformate', 'en' => 'Upright pictures', 'items' => 24],
        ],
        'dates' => [
            'list' => ['de' => 'Liste', 'en' => 'List'],
            'board' => ['de' => 'Karten', 'en' => 'Cards'],
        ],
        'jobs' => [
            'rows' => ['de' => 'Zeilen', 'en' => 'Rows'],
            'cards' => ['de' => 'Karten', 'en' => 'Cards'],
        ],
        'area' => [
            'flow' => ['de' => 'Große Namen', 'en' => 'Large names'],
            'columns' => ['de' => 'Spalten', 'en' => 'Columns'],
        ],
        'faq' => [
            'split' => ['de' => 'Zweispaltig', 'en' => 'Two columns'],
            'center' => ['de' => 'Mittig', 'en' => 'Centred'],
        ],
        'cta' => [
            'half' => ['de' => 'Halb Farbe, halb Bild', 'en' => 'Half colour, half picture', 'image' => 1],
            'center' => ['de' => 'Mittig', 'en' => 'Centred'],
            'split' => ['de' => 'Mit Bild', 'en' => 'With image', 'image' => 1],
            'image' => ['de' => 'Auf Bild', 'en' => 'On image', 'image' => 1],
            'type' => ['de' => 'Große Schrift', 'en' => 'Large type'],
            'glow' => ['de' => 'Lichtschein', 'en' => 'Glow'],
            'card' => ['de' => 'Farbkarte', 'en' => 'Colour card'],
        ],
        'contact' => [
            'split' => ['de' => 'Kontakt und Formular', 'en' => 'Details and form'],
            'stack' => ['de' => 'Untereinander', 'en' => 'Stacked'],
        ],
        'visit' => ['split' => ['de' => 'Adresse und Zeiten', 'en' => 'Address and hours', 'image' => 1]],
        'text' => ['plain' => ['de' => 'Text', 'en' => 'Text']],
        'band' => ['words' => ['de' => 'Laufband', 'en' => 'Moving band']],
        'call' => ['halves' => ['de' => 'Zwei Wege', 'en' => 'Two ways']],
        'footer' => [
            'columns' => ['de' => 'Spalten', 'en' => 'Columns'],
            'wordmark' => ['de' => 'Großer Name', 'en' => 'Large name'],
            'minimal' => ['de' => 'Knapp', 'en' => 'Minimal'],
            'ghost' => ['de' => 'Versinkender Name', 'en' => 'Sinking name'],
        ],
    ];

    /** @var array<string, array{de: string, en: string}> */
    public const KINDS = [
        'header' => ['de' => 'Kopfzeile', 'en' => 'Header'],
        'hero' => ['de' => 'Einstieg', 'en' => 'Opening'],
        'pagehero' => ['de' => 'Seitenkopf', 'en' => 'Page header'],
        'services' => ['de' => 'Leistungen', 'en' => 'Services'],
        'statement' => ['de' => 'Aussage', 'en' => 'Statement'],
        'about' => ['de' => 'Über uns', 'en' => 'About'],
        'values' => ['de' => 'Was zählt', 'en' => 'What counts'],
        'process' => ['de' => 'Ablauf', 'en' => 'Process'],
        'history' => ['de' => 'Geschichte', 'en' => 'History'],
        'gallery' => ['de' => 'Bilder', 'en' => 'Images'],
        'stats' => ['de' => 'Zahlen', 'en' => 'Figures'],
        'quotes' => ['de' => 'Stimmen', 'en' => 'Testimonials'],
        'team' => ['de' => 'Team', 'en' => 'Team'],
        'prices' => ['de' => 'Preise', 'en' => 'Prices'],
        'projects' => ['de' => 'Referenzen', 'en' => 'Projects'],
        'dates' => ['de' => 'Termine', 'en' => 'Dates'],
        'jobs' => ['de' => 'Stellen', 'en' => 'Jobs'],
        'area' => ['de' => 'Einsatzgebiet', 'en' => 'Service area'],
        'faq' => ['de' => 'Häufige Fragen', 'en' => 'Questions'],
        'cta' => ['de' => 'Aufforderung', 'en' => 'Call to action'],
        'contact' => ['de' => 'Kontakt', 'en' => 'Contact'],
        'visit' => ['de' => 'Adresse und Zeiten', 'en' => 'Address and hours'],
        'text' => ['de' => 'Text', 'en' => 'Text'],
        'band' => ['de' => 'Laufband', 'en' => 'Band'],
        'call' => ['de' => 'Anrufen oder schreiben', 'en' => 'Call or write'],
        'footer' => ['de' => 'Fußzeile', 'en' => 'Footer'],
    ];

    /** @param array{motion: bool, logo: bool, languages: bool, themes: bool, facts: list<string>, icons?: list<string>, mark?: ?string, split?: bool, arrow?: bool, ornament?: bool, words?: bool} $site */
    public function __construct(private readonly array $site)
    {
    }

    /** The page is about this very list, so its own heading says it all. */
    private bool $bare = false;

    /**
     * @param int $n how many items the section shows
     * @param array<string, bool> $has optional parts this section really has (`image`, `price`, `form` …)
     */
    public function markup(string $kind, string $layout, int $n = 0, array $has = []): string
    {
        $method = $kind . ucfirst($layout);
        if (!method_exists($this, $method)) {
            throw new \InvalidArgumentException("Unknown layout [{$kind}.{$layout}].");
        }

        $this->bare = $has['bare'] ?? false;
        $html = $this->{$method}($n, $has);
        if ($this->bare) {
            // Its entries follow the page's heading directly.
            $space = ($has['below'] ?? false) ? '~surface ~y"' : '~surface pb-[var(--nc-rhythm-section)]"';

            return (string) preg_replace('~<(/?)h3\b~', '<$1h2', str_replace(['~surface ~y"', ' on-brand'], [$space, ''], $html));
        }

        return $this->voiced($kind, $html);
    }

    /**
     * What every section shares: a line above its heading that says what it is
     * about, and in the opening and the close a heading that speaks in two voices.
     */
    private function voiced(string $kind, string $html): string
    {
        if ($this->site['arrow'] ?? false) {
            // A long, fine arrow leads on.
            $html = (string) preg_replace('~<a class="([^"]*)\~btn2([^"]*)" p="(\w+)"([^>]*)></a>~', '<a class="group $1~btn2$2"$4><span p="$3"></span><svg class="h-3 w-8 shrink-0 transition-transform duration-300 group-hover:translate-x-1.5" viewbox="0 0 32 12" fill="none" stroke="currentColor" stroke-width="1.3" aria-hidden="true"><path d="M0 6h30M25 1l5 5-5 5"/></svg></a>', $html);
        }
        if ($kind === 'hero' || $kind === 'cta' || (($this->site['split'] ?? false) && $kind !== 'pagehero')) {
            $html = (string) preg_replace('~<(h[12]) ([^>]*?) ?p="heading"></\\1>~', '<$1 $2><span class="block" p="heading"></span> <span class="block ~voice" p="accent" if="accent"></span></$1>', $html, 1);
            if ($kind === 'hero' || $kind === 'cta') {
                return str_replace(' on-brand', '', $html);
            }
        }
        $words = ($this->site['words'] ?? false) && $this->site['motion'] ? ' data-nc-motion-in="words" data-nc-motion-stagger="0.05"' : '';
        $mark = $this->site['mark'] ?? null;
        if ($mark === 'side' && !in_array($kind, ['pagehero', 'header', 'footer', 'text', 'call', 'band'], true)) {
            // The label runs up the edge of the page, beside the section it names.
            return (string) preg_replace('~<div class="\~wrap[^>]*>~', '$0<p class="~mark" p="label" if="label"></p>', str_replace(' on-brand', '', $html), 1);
        }
        if ($mark === 'number') {
            // A chapter opens with its number beside a fine line.
            $skip = in_array($kind, ['pagehero', 'header', 'footer', 'text', 'call', 'band', 'statement'], true);
            $html = $skip ? $html : (string) preg_replace('~<div class="\~wrap[^>]*>~', '<div class="~wrap mb-10 lg:mb-16"><p class="flex items-center gap-6 ~title ~mut after:h-px after:flex-1 after:bg-line-strong after:content-[_]" p="label" if="label"></p></div>$0', $html, 1);
            $mark = null;
        }
        if ($mark === 'under' && !in_array($kind, ['pagehero', 'header', 'footer', 'text', 'call', 'band', 'statement'], true)) {
            $centred = preg_match('~text-center[^"]*"[^>]*>\s*<h2~', $html) === 1;

            return (string) preg_replace_callback('~<h2 class="([^"]*)"([^>]*p="heading"[^>]*)></h2>~', static function (array $m) use ($centred): string {
                [$place, $type] = self::placed($m[1]);
                $rule = '<span class="mt-5 block h-0.5 w-24 ' . (str_contains($m[1], 'on-brand') ? 'bg-primary-foreground' : '~bar') . ($centred || in_array('text-center', $type, true) ? ' mx-auto' : '') . '" aria-hidden="true"></span>';

                return '<div class="' . implode(' ', $place) . '"><h2 class="' . implode(' ', $type) . '"' . $m[2] . '></h2>' . $rule . '</div>';
            }, $html, 1);
        }
        if ($mark === null) {
            $html = str_replace(' on-brand', '', $html);
        }
        if ($mark === null || in_array($kind, ['pagehero', 'header', 'footer', 'text', 'call'], true)) {
            return $words === '' ? $html : (string) preg_replace('~<h2 ([^>]*p="heading")>~', '<h2 $1' . $words . '>', $html, 1);
        }

        return (string) preg_replace_callback('~<h2 class="([^"]*)"([^>]*)></h2>~', static function (array $m) use ($words): string {
            if (!str_contains($m[2], 'p="heading"')) {
                return $m[0];
            }
            [$place, $type] = self::placed($m[1]);
            $centred = in_array('text-center', $type, true);
            // On a field in the brand's colour the label takes the field's ink.
            $label = str_contains($m[1], 'on-brand') ? 'nc-text-label text-primary-foreground' : '~mark';

            return '<div class="flex flex-col ' . ($centred ? 'items-center ' : 'items-start ') . 'gap-5 ' . implode(' ', $place) . '"><p class="' . $label . '" p="label" if="label"></p><h2 class="' . implode(' ', $type) . '"' . $m[2] . $words . '></h2></div>';
        }, $html, 1);
    }

    /** What places a heading in its section, and what sets its type. @return array{0: list<string>, 1: list<string>} */
    private static function placed(string $classes): array
    {
        $place = $type = [];
        foreach (preg_split('/\s+/', trim(str_replace('on-brand', '', $classes))) ?: [] as $class) {
            preg_match('~(^|:)(col-|self-|order-|mb-|mt-|sticky|top-)~', $class) === 1 ? $place[] = $class : $type[] = $class;
        }

        return [$place, $type];
    }

    // ── Parts ────────────────────────────────────────────────

    /** Reveal while scrolling; nothing on a website without motion. */
    private function r(string $effect = 'fade-up', int $delay = 0): string
    {
        return $this->site['motion'] ? ' data-nc-reveal="' . $effect . '"' . ($delay > 0 ? ' data-nc-reveal-delay="' . $delay . '"' : '') : '';
    }

    private static function each(int $n, \Closure $draw): string
    {
        $out = '';
        for ($i = 1; $i <= $n; $i++) {
            $out .= $draw($i);
        }

        return $out;
    }

    private function buttons(string $class = '', string $align = ''): string
    {
        return implode("\n", [
            '<div class="flex flex-wrap items-center gap-x-7 gap-y-3 ' . $align . ' ' . $class . '">',
            '  <a class="~btn" p="primary_label" p:href="primary_href" if="primary_label"></a>',
            '  <a class="~btn2" p="secondary_label" p:href="secondary_href" if="secondary_label"></a>',
            '</div>',
        ]);
    }

    private static function image(string $name = 'image', string $class = '~cover', bool $first = false): string
    {
        $load = $first ? 'fetchpriority="high"' : 'loading="lazy"';

        return "<img class=\"{$class}\" p:src=\"{$name}\" p:alt=\"{$name}_alt\" decoding=\"async\" {$load}>";
    }

    /** Heading and introduction side by side: the pairing most sections open with. */
    private function head(string $level = 'h2', string $class = 'mb-12 lg:mb-20'): string
    {
        return $this->bare ? '' : implode("\n", [
            '<div class="grid gap-6 lg:grid-cols-12 lg:gap-10 ' . $class . '"' . $this->r() . '>',
            '  <' . $level . ' class="~h2 lg:col-span-7" p="heading"></' . $level . '>',
            '  <p class="~lead ~mut lg:col-span-4 lg:col-start-9 lg:self-end" p="intro" if="intro"></p>',
            '</div>',
        ]);
    }

    private function headCenter(string $class = 'mb-12 lg:mb-16'): string
    {
        return $this->bare ? '' : implode("\n", [
            '<div class="mx-auto flex max-w-4xl flex-col items-center gap-5 text-center ' . $class . '"' . $this->r() . '>',
            '  <h2 class="~h2" p="heading"></h2>',
            '  <p class="~lead ~mut max-w-2xl" p="intro" if="intro"></p>',
            '</div>',
        ]);
    }

    /** Which columns (of six) each tile takes, so every row of a tile layout is full. */
    private static function spans(int $n): array
    {
        return match ($n % 3) {
            0 => array_fill(0, $n, 2),
            1 => $n === 1 ? [6] : [...array_fill(0, $n - 4, 2), 3, 3, 3, 3],
            default => [...array_fill(0, $n - 2, 2), 3, 3],
        };
    }

    private static function span(int $columns): string
    {
        return [2 => 'lg:col-span-2', 3 => 'lg:col-span-3', 4 => 'lg:col-span-4', 6 => 'lg:col-span-6'][$columns];
    }

    // ── Header ───────────────────────────────────────────────

    private function logo(string $class = ''): string
    {
        $mark = $this->site['logo']
            ? '<img class="h-8 w-auto max-w-[12rem] object-contain object-left lg:h-9" p:src="logo" p:alt="brand" decoding="async">'
            : '<span class="nc-text-brand" p="brand"></span>';

        return '<a class="inline-flex min-h-11 min-w-0 items-center ~focus ' . $class . '" href="/" ui:aria-label="home_link">' . $mark . '</a>';
    }

    private function tools(bool $cta = true): string
    {
        $languages = $this->site['languages']
            ? '<nav class="hidden items-center gap-1 sm:flex" data-nc-locale-detect="true" ui:aria-label="language"><a class="inline-flex min-h-11 min-w-9 items-center justify-center nc-text-small ~mut hover:text-current aria-[current=true]:font-medium ~focus" each-locale=""></a></nav>'
            : '';
        $themes = $this->site['themes']
            ? '<div class="flex items-center"><button type="button" class="inline-flex size-11 items-center justify-center dark:hidden ~focus" data-nc-theme-mode="dark" ui:aria-label="theme_dark"><svg class="size-5" viewbox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M20 14.5A8.5 8.5 0 0 1 9.5 4a8.5 8.5 0 1 0 10.5 10.5Z" stroke-linejoin="round"/></svg></button>'
                . '<button type="button" class="hidden size-11 items-center justify-center dark:inline-flex ~focus" data-nc-theme-mode="light" ui:aria-label="theme_light"><svg class="size-5" viewbox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 3v2M12 19v2M3 12h2M19 12h2M5.6 5.6 7 7M17 17l1.4 1.4M5.6 18.4 7 17M17 7l1.4-1.4" stroke-linecap="round"/></svg></button></div>'
            : '';
        $button = $cta ? '<a class="hidden min-h-11 items-center justify-center rounded-button px-5 nc-text-small font-medium transition-colors duration-200 sm:inline-flex ~btnc ~focus" p="cta_label" p:href="cta_href" if="cta_label"></a>' : '';

        return implode("\n", [
            '<div class="flex shrink-0 items-center gap-2 lg:gap-4">',
            '  ' . $languages . $themes . $button,
            '  <button type="button" class="group -mr-2 inline-flex size-11 items-center justify-center lg:hidden ~focus" data-collapse-toggle="site-menu" aria-controls="site-menu" aria-expanded="false" ui:aria-label="open_menu">',
            '    <svg class="size-6 group-aria-[expanded=true]:hidden" viewbox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M3 8h18M3 16h18" stroke-linecap="round"/></svg>',
            '    <svg class="hidden size-6 group-aria-[expanded=true]:block" viewbox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M5 5l14 14M19 5 5 19" stroke-linecap="round"/></svg>',
            '  </button>',
            '</div>',
        ]);
    }

    private function panel(): string
    {
        $languages = $this->site['languages']
            ? '<nav class="mt-8 flex gap-4 sm:hidden" ui:aria-label="language"><a class="inline-flex min-h-11 min-w-11 items-center nc-text-body ~mut" each-locale=""></a></nav>'
            : '';

        return implode("\n", [
            '<div id="site-menu" class="absolute inset-x-0 top-full hidden max-h-[calc(100dvh-4rem)] overflow-y-auto border-t ~line ~surface shadow-lg lg:hidden">',
            '  <div class="~wrap py-8">',
            '    <nav menu="footer" menu-depth="1" menu-link="block border-b ~line py-4 nc-text-h3" class="flex flex-col"></nav>',
            '    <a class="mt-8 w-full ~btn" p="cta_label" p:href="cta_href" if="cta_label"></a>',
            '    ' . $languages,
            '  </div>',
            '</div>',
        ]);
    }

    private const SKIP = '<a class="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-50 focus:px-5 focus:py-3 focus:~inv" href="#inhalt" ui="skip_link"></a>';
    private const NAV = 'inline-flex min-h-11 items-center xl:whitespace-nowrap nc-text-nav opacity-75 transition-opacity duration-200 hover:opacity-100 aria-[current=page]:opacity-100 ~focus';

    private function headerBar(): string
    {
        $skip = self::SKIP;
        $nav = self::NAV;

        return implode("\n", [
            '<header class="sticky top-0 z-40 border-b border-transparent transition-colors duration-300 data-[nc-scrolled]:~line ~surface" data-nc-scroll-state="true">',
            '  ' . $skip,
            '  <div class="~wrap flex h-16 items-center justify-between gap-8 lg:h-20">',
            '    ' . $this->logo(),
            '    <nav menu="main" menu-depth="1" menu-link="' . $nav . '" class="hidden items-center gap-5 lg:flex xl:gap-8"></nav>',
            '    ' . $this->tools(),
            '  </div>',
            '  ' . $this->panel(),
            '</header>',
        ]);
    }

    private function headerCenter(): string
    {
        $skip = self::SKIP;
        $nav = self::NAV;

        return implode("\n", [
            '<header class="relative z-40 border-b ~line ~surface">',
            '  ' . $skip,
            '  <div class="~wrap flex h-16 items-center justify-between gap-6 lg:h-28 lg:grid lg:grid-cols-[1fr_auto_1fr]">',
            '    <span class="hidden nc-text-small ~mut lg:block" bind="data.business.city"></span>',
            '    ' . ($this->logo('lg:justify-self-center lg:text-[1.35em]')),
            '    <div class="lg:justify-self-end">' . $this->tools() . '</div>',
            '  </div>',
            '  <div class="hidden border-t ~line lg:block"><nav menu="main" menu-depth="1" menu-link="' . $nav . '" class="~wrap flex h-14 items-center justify-center gap-12"></nav></div>',
            '  ' . $this->panel(),
            '</header>',
        ]);
    }

    private function headerOverlay(): string
    {
        $skip = self::SKIP;
        $nav = self::NAV;

        return implode("\n", [
            '<header class="sticky top-0 z-40 -mb-16 transition-colors duration-300 data-[nc-scrolled]:~bg ~fg lg:-mb-24" data-nc-scroll-state="true">',
            '  ' . $skip,
            '  <div class="~wrap flex h-16 items-center justify-between gap-8 lg:h-24">',
            '    ' . $this->logo(),
            '    <nav menu="main" menu-depth="1" menu-link="' . $nav . '" class="hidden items-center gap-5 lg:flex xl:gap-9"></nav>',
            '    ' . $this->tools(),
            '  </div>',
            '  ' . $this->panel(),
            '</header>',
        ]);
    }

    // ── Opening ──────────────────────────────────────────────

    private function heroStage(): string
    {
        $image = self::image(first: true);

        return implode("\n", [
            '<section p:id="anchor" class="~surface overflow-hidden">',
            '  <div class="~wrap flex flex-col items-center pb-14 pt-14 text-center lg:pb-20 lg:pt-24">',
            '    <p class="~label mb-5" p="kicker" if="kicker"></p>',
            '    <h1 class="~display max-w-[15ch]" p="heading"></h1>',
            '    <p class="~lead ~mut mt-7 max-w-[40rem]" p="lead"></p>',
            '    ' . $this->buttons('mt-9', 'justify-center'),
            '  </div>',
            '  <div class="~wrap pb-[var(--nc-rhythm-section)]">',
            '    <div class="~media aspect-[4/5] sm:aspect-[16/10] lg:aspect-[21/10]"' . $this->r('scale') . '>' . $image . '</div>',
            '  </div>',
            '</section>',
        ]);
    }

    private function heroCinema(): string
    {
        $image = self::image(first: true);

        return implode("\n", [
            '<section p:id="anchor" class="relative isolate flex min-h-[100svh] flex-col justify-end overflow-hidden ~onsurface">',
            '  ' . $image,
            '  <div class="absolute inset-0 ~veil" aria-hidden="true"></div>',
            '  <div class="~wrap relative pb-14 pt-40 lg:pb-20">',
            '    <h1 class="~display max-w-[14ch]" p="heading"></h1>',
            '    <div class="mt-10 grid gap-8 border-t ~online pt-8 lg:grid-cols-12">',
            '      <p class="nc-text-label lg:col-span-3" p="kicker" if="kicker"></p>',
            '      <p class="~lead max-w-[36rem] lg:col-span-5" p="lead"></p>',
            '      <div class="flex flex-wrap items-center gap-4 lg:col-span-4 lg:justify-end">',
            '        <a class="~onbtn" p="primary_label" p:href="primary_href" if="primary_label"></a>',
            '        <a class="~onbtn2" p="secondary_label" p:href="secondary_href" if="secondary_label"></a>',
            '      </div>',
            '    </div>',
            '  </div>',
            '</section>',
        ]);
    }

    private function heroEditorial(): string
    {
        $image = self::image(first: true);

        return implode("\n", [
            '<section p:id="anchor" class="~surface">',
            '  <div class="~wrap pb-[var(--nc-rhythm-section)] pt-12 lg:pt-20">',
            '    <h1 class="~display lg:max-w-[88%]" p="heading"></h1>',
            '    <div class="mt-12 grid gap-10 lg:mt-16 lg:grid-cols-12">',
            '      <div class="flex flex-col justify-between gap-10 lg:col-span-4">',
            '        <div class="border-t ~strong pt-5">',
            '          <p class="~label mb-5" p="kicker" if="kicker"></p>',
            '          <p class="~lead" p="lead"></p>',
            '        </div>',
            '        ' . $this->buttons(),
            '      </div>',
            '      <div class="~media aspect-[4/3] lg:col-span-8 lg:-mr-12 lg:aspect-[16/11]"' . $this->r('fade') . '>' . $image . '</div>',
            '    </div>',
            '  </div>',
            '</section>',
        ]);
    }

    private function heroGrid(): string
    {
        $image = self::image(first: true);

        return implode("\n", [
            '<section p:id="anchor" class="~surface border-b ~line">',
            '  <div class="mx-auto grid w-full max-w-[var(--nc-sizing-content)] lg:min-h-[calc(100svh-5rem)] lg:grid-cols-12">',
            '    <div class="flex flex-col justify-between gap-14 px-5 py-12 sm:px-8 lg:col-span-7 lg:px-12 lg:py-16">',
            '      <p class="~label" p="kicker" if="kicker"></p>',
            '      <div>',
            '        <h1 class="~display" p="heading"></h1>',
            '        <div class="mt-9 grid gap-8 lg:grid-cols-[1fr_auto] lg:items-end">',
            '          <p class="~lead ~mut max-w-[34rem]" p="lead"></p>',
            '        </div>',
            '        ' . $this->buttons('mt-9'),
            '      </div>',
            '    </div>',
            '    <div class="relative min-h-[60vw] overflow-hidden bg-surface lg:col-span-5 lg:min-h-[0]">' . $image . '</div>',
            '  </div>',
            '</section>',
        ]);
    }

    private function heroPortrait(): string
    {
        $image = self::image(first: true);
        $second = self::image('image_2');

        return implode("\n", [
            '<section p:id="anchor" class="~surface overflow-hidden">',
            '  <div class="~wrap grid items-center gap-14 pb-[var(--nc-rhythm-section)] pt-12 lg:grid-cols-12 lg:gap-10 lg:pt-16">',
            '    <div class="lg:col-span-6">',
            '      <p class="~label mb-6" p="kicker" if="kicker"></p>',
            '      <h1 class="~display" p="heading"></h1>',
            '      <p class="~lead ~mut mt-8 max-w-[34rem]" p="lead"></p>',
            '      ' . $this->buttons('mt-10'),
            '    </div>',
            '    <div class="relative mx-auto w-full max-w-[34rem] pb-16 pl-10 lg:col-span-5 lg:col-start-8 lg:pl-0">',
            '      <div class="relative aspect-[3/4] overflow-hidden rounded-t-full ~fill"' . $this->r('fade') . '>' . $image . '</div>',
            '      <div class="absolute bottom-0 left-0 aspect-square w-2/5 overflow-hidden rounded-media border-8 border-background ~fill lg:-left-24"' . $this->r('fade-up', 200) . '>' . $second . '</div>',
            '    </div>',
            '  </div>',
            '</section>',
        ]);
    }

    private function heroPoster(): string
    {
        $image = self::image(first: true);

        return implode("\n", [
            '<section p:id="anchor" class="~surface overflow-hidden">',
            '  <div class="~wrap pb-10 pt-10 lg:pb-14 lg:pt-14">',
            '    <h1 class="~display" p="heading"></h1>',
            '  </div>',
            '  <div class="~wrap grid gap-10 pb-0 lg:grid-cols-12 lg:gap-0 lg:pr-0">',
            '    <div class="flex flex-col justify-between gap-10 pb-4 lg:col-span-4 lg:pb-14 lg:pr-12">',
            '      <div>',
            '        <p class="~label mb-4" p="kicker" if="kicker"></p>',
            '        <p class="~lead" p="lead"></p>',
            '      </div>',
            '      ' . $this->buttons(),
            '    </div>',
            '    <div class="relative -mx-5 aspect-[4/3] overflow-hidden sm:-mx-8 lg:col-span-8 lg:mx-0 lg:aspect-[16/9]"' . $this->r('clip') . '>' . $image . '</div>',
            '  </div>',
            '</section>',
        ]);
    }

    private function heroPanel(): string
    {
        $image = self::image(first: true);

        return implode("\n", [
            '<section p:id="anchor" class="~surface">',
            '  <div class="mx-auto w-full max-w-[110rem] px-3 pb-[var(--nc-rhythm-section)] sm:px-5">',
            '    <div class="relative flex min-h-[44rem] flex-col justify-end overflow-hidden rounded-media bg-surface-2 lg:min-h-[min(52rem,calc(100svh-6.5rem))]">',
            '      ' . $image,
            '      <div class="relative m-3 rounded-card bg-background p-7 text-foreground sm:m-6 sm:p-10 lg:m-10 lg:max-w-[42rem] lg:p-14"' . $this->r() . '>',
            '        <p class="nc-text-label mb-4 text-primary-text" p="kicker" if="kicker"></p>',
            '        <h1 class="nc-text-h2 hyphens-auto break-words text-balance" p="heading"></h1>',
            '        <p class="~lead mt-5 text-muted-foreground" p="lead"></p>',
            '        <div class="mt-8 flex flex-wrap items-center gap-x-7 gap-y-3">',
            '          <a class="inline-flex min-h-12 items-center justify-center rounded-button bg-primary px-6 py-3 nc-text-button text-primary-foreground transition-colors duration-200 hover:bg-primary-hover focus-visible:outline-2 focus-visible:outline-offset-4 outline-ring" p="primary_label" p:href="primary_href" if="primary_label"></a>',
            '          <a class="~link text-foreground" p="secondary_label" p:href="secondary_href" if="secondary_label"></a>',
            '        </div>',
            '      </div>',
            '    </div>',
            '  </div>',
            '</section>',
        ]);
    }

    private function heroSplit(): string
    {
        $image = self::image(first: true);

        return implode("\n", [
            '<section p:id="anchor" class="~surface">',
            '  <div class="~wrap grid items-center gap-12 pb-[var(--nc-rhythm-section)] pt-10 lg:grid-cols-2 lg:gap-20 lg:pt-16">',
            '    <div>',
            '      <p class="~label mb-5" p="kicker" if="kicker"></p>',
            '      <h1 class="~display" p="heading"></h1>',
            '      <p class="~lead ~mut mt-7 max-w-[36rem]" p="lead"></p>',
            '      ' . $this->buttons('mt-9'),
            '    </div>',
            '    <div class="~media aspect-[4/3] lg:aspect-[4/5] lg:max-h-[46rem] lg:w-full"' . $this->r('fade') . '>' . $image . '</div>',
            '  </div>',
            '</section>',
        ]);
    }

    private function heroDuo(): string
    {
        $image = self::image(first: true);

        return implode("\n", [
            '<section p:id="anchor" class="~surface">',
            '  <div class="~wrap pb-[var(--nc-rhythm-section)] pt-12 lg:pt-20">',
            '    <div class="grid gap-10 lg:grid-cols-12 lg:items-end">',
            '      <div class="lg:col-span-8">',
            '        <p class="~label mb-5" p="kicker" if="kicker"></p>',
            '        <h1 class="~display" p="heading"></h1>',
            '      </div>',
            '      <div class="lg:col-span-4">',
            '        <p class="~lead ~mut" p="lead"></p>',
            '        ' . $this->buttons('mt-7'),
            '      </div>',
            '    </div>',
            '    <div class="~media mt-12 aspect-[4/3] sm:aspect-[16/9] lg:mt-16 lg:aspect-[2/1]"' . $this->r('fade-up') . '>' . $image . '</div>',
            '  </div>',
            '</section>',
        ]);
    }

    private function heroType(): string
    {
        return implode("\n", [
            '<section p:id="anchor" class="~surface">',
            '  <div class="~wrap flex min-h-[calc(100svh-5rem)] flex-col justify-between gap-16 pb-12 pt-16 lg:pb-16 lg:pt-24">',
            '    <h1 class="~display" p="heading"></h1>',
            '    <div class="grid gap-8 border-t ~strong pt-6 lg:grid-cols-12">',
            '      <p class="~label lg:col-span-3" p="kicker" if="kicker"></p>',
            '      <p class="~lead max-w-[38rem] lg:col-span-5" p="lead"></p>',
            '      <div class="lg:col-span-4 lg:justify-self-end">' . $this->buttons() . '</div>',
            '    </div>',
            '  </div>',
            '</section>',
        ]);
    }

    // ── Page header ──────────────────────────────────────────

    private function pageheroPlain(): string
    {
        return implode("\n", [
            '<section p:id="anchor" class="~surface">',
            '  <div class="~wrap grid gap-8 pb-14 pt-24 lg:grid-cols-12 lg:pb-20 lg:pt-40">',
            '    <h1 class="~h2 lg:col-span-7" p="heading"></h1>',
            '    <p class="~lead ~mut lg:col-span-5 lg:col-start-8 lg:self-end" p="lead" if="lead"></p>',
            '  </div>',
            '</section>',
        ]);
    }

    private function pageheroCenter(): string
    {
        return implode("\n", [
            '<section p:id="anchor" class="~surface">',
            '  <div class="~wrap flex flex-col items-center gap-6 pb-14 pt-24 text-center lg:pb-20 lg:pt-36">',
            '    <h1 class="~h2 max-w-4xl" p="heading"></h1>',
            '    <p class="~lead ~mut max-w-2xl" p="lead" if="lead"></p>',
            '  </div>',
            '</section>',
        ]);
    }

    private function pageheroImage(): string
    {
        $image = self::image(first: true);

        return implode("\n", [
            '<section p:id="anchor" class="~surface">',
            '  <div class="~wrap grid gap-8 pb-12 pt-24 lg:grid-cols-12 lg:pb-16 lg:pt-40">',
            '    <h1 class="~h2 lg:col-span-7" p="heading"></h1>',
            '    <p class="~lead ~mut lg:col-span-5 lg:col-start-8 lg:self-end" p="lead" if="lead"></p>',
            '  </div>',
            '  <div class="~wrap"><div class="~media aspect-[4/3] sm:aspect-[2/1] lg:aspect-[5/2]">' . $image . '</div></div>',
            '</section>',
        ]);
    }

    // ── Services ─────────────────────────────────────────────

    private function more(string $class = 'mt-12'): string
    {
        return '<div class="' . $class . '"><a class="~btn2" p="link_label" p:href="link_href" if="link_label"></a></div>';
    }

    private function servicesBento(int $n): string
    {
        $image = self::image();
        $rest = max(0, $n - 3);
        $spans = $rest > 0 ? self::spans($rest) : [];
        $tile = static fn (int $i, string $class): string => implode("\n", [
            '<article class="flex flex-col justify-between gap-6 p-7 sm:min-h-56 sm:gap-10 lg:p-9 ~card ' . $class . '">',
            '  <h3 class="~h3" p="item_' . $i . '_title"></h3>',
            '  <p class="~body ~mut" p="item_' . $i . '_text"></p>',
            '</article>',
        ]);
        $small = self::each(min(2, $n - 1), static fn (int $i): string => $tile($i + 1, 'lg:col-span-2'));
        $others = '';
        foreach ($spans as $k => $columns) {
            $others .= $tile($k + 4, self::span($columns));
        }

        return implode("\n", [
            '<section p:id="anchor" class="~surface ~y">',
            '  <div class="~wrap">',
            '    ' . $this->head(),
            '    <div class="grid gap-4 lg:grid-cols-6 lg:gap-5"' . $this->r('fade-up') . '>',
            '      <article class="relative isolate flex min-h-[30rem] flex-col justify-end overflow-hidden rounded-card p-7 ~onsurface lg:col-span-4 lg:row-span-2 lg:min-h-[36rem] lg:p-10">',
            '        ' . $image,
            '        <div class="absolute inset-0 ~veil" aria-hidden="true"></div>',
            '        <h3 class="nc-text-h2 relative max-w-[16ch] hyphens-auto break-words" p="item_1_title"></h3>',
            '        <p class="~lead relative mt-4 max-w-[34rem]" p="item_1_text"></p>',
            '      </article>',
            '      ' . $small . $others,
            '    </div>',
            '    ' . $this->more(),
            '  </div>',
            '</section>',
        ]);
    }

    private function servicesCards(int $n): string
    {
        $cards = self::each(min(3, $n), fn (int $i): string => '<article' . $this->r('fade-up', ($i - 1) * 90) . '><div class="~media aspect-[4/5] sm:aspect-[16/10] lg:aspect-[4/5]">' . self::image("item_{$i}_image") . '</div>'
            . "<h3 class=\"~h3 mt-6\" p=\"item_{$i}_title\"></h3><p class=\"~body ~mut mt-3\" p=\"item_{$i}_text\"></p></article>");
        $rest = $n > 3 ? '<div class="mt-14 grid gap-x-10 border-t ~line lg:mt-20 lg:grid-cols-' . (($n - 3) % 2 === 0 ? 2 : 3) . '">'
            . self::each($n - 3, static fn (int $k): string => '<div class="border-b ~line py-7"><h3 class="~h3" p="item_' . ($k + 3) . '_title"></h3><p class="~body ~mut mt-2" p="item_' . ($k + 3) . '_text"></p></div>') . '</div>' : '';

        return implode("\n", [
            '<section p:id="anchor" class="~surface ~y">',
            '  <div class="~wrap">',
            '    ' . $this->head(),
            '    <div class="grid gap-x-5 gap-y-14 lg:grid-cols-3 lg:gap-x-8">' . $cards . '</div>',
            '    ' . $rest,
            '    ' . $this->more(),
            '  </div>',
            '</section>',
        ]);
    }

    private function servicesRows(int $n): string
    {
        $rows = self::each(min(3, $n), function (int $i): string {
            $image = self::image("item_{$i}_image");
            [$first, $second] = $i % 2 === 1 ? ['lg:col-span-7', 'lg:col-span-4 lg:col-start-9'] : ['lg:col-span-7 lg:col-start-6', 'lg:order-first lg:col-span-4'];

            return implode("\n", [
                '<article class="grid items-center gap-8 lg:grid-cols-12"' . $this->r() . '>',
                '  <div class="~media aspect-[4/3] ' . $first . ' lg:aspect-[16/11] lg:row-start-1">' . $image . '</div>',
                '  <div class="' . $second . ' lg:row-start-1">',
                '    <h3 class="~title" p="item_' . $i . '_title"></h3>',
                '    <p class="~lead ~mut mt-5" p="item_' . $i . '_text"></p>',
                '  </div>',
                '</article>',
            ]);
        });
        $rest = $n > 3 ? '<div class="mt-20 grid gap-x-10 gap-y-10 border-t ~line pt-12 sm:grid-cols-2 lg:mt-28 lg:grid-cols-' . (($n - 3) % 3 === 0 ? 3 : 2) . '">'
            . self::each($n - 3, static fn (int $k): string => '<div><h3 class="~h3" p="item_' . ($k + 3) . '_title"></h3><p class="~body ~mut mt-3" p="item_' . ($k + 3) . '_text"></p></div>') . '</div>' : '';

        return implode("\n", [
            '<section p:id="anchor" class="~surface ~y">',
            '  <div class="~wrap">',
            '    ' . $this->head(),
            '    <div class="flex flex-col gap-16 lg:gap-28">' . $rows . '</div>',
            '    ' . $rest,
            '    ' . $this->more(),
            '  </div>',
            '</section>',
        ]);
    }

    private function servicesIndex(int $n): string
    {
        $rows = self::each($n, fn (int $i): string => implode("\n", [
            '<li class="grid gap-3 border-t ~line py-7 lg:grid-cols-12 lg:items-baseline lg:gap-10 lg:py-9"' . $this->r() . '>',
            '  <h3 class="~h2 lg:col-span-8" p="item_' . $i . '_title"></h3>',
            '  <p class="~body ~mut lg:col-span-4" p="item_' . $i . '_text"></p>',
            '</li>',
        ]));

        return implode("\n", [
            '<section p:id="anchor" class="~surface ~y">',
            '  <div class="~wrap">',
            '    <div class="mb-12 flex flex-col gap-3 lg:mb-16"' . $this->r() . '>',
            '      <h2 class="~h3" p="heading"></h2>',
            '      <p class="~body ~mut max-w-2xl" p="intro" if="intro"></p>',
            '    </div>',
            '    <ul class="border-b ~line">' . $rows . '</ul>',
            '    ' . $this->more(),
            '  </div>',
            '</section>',
        ]);
    }

    private function servicesGrid(int $n): string
    {
        $spans = self::spans($n);
        $cells = '';
        foreach ($spans as $k => $columns) {
            $i = $k + 1;
            $span = self::span($columns);
            $cells .= implode("\n", [
                '<article class="group flex flex-col justify-between gap-5 border-b sm:min-h-64 sm:gap-12 border-r ~line p-6 transition-colors duration-300 lg:p-8 ' . $span . '">',
                '  <h3 class="~h3" p="item_' . $i . '_title"></h3>',
                '  <p class="~body ~mut" p="item_' . $i . '_text"></p>',
                '</article>',
            ]);
        }

        return implode("\n", [
            '<section p:id="anchor" class="~surface ~y">',
            '  <div class="~wrap">',
            '    ' . $this->head(),
            '    <div class="grid border-l border-t ~line sm:grid-cols-2 lg:grid-cols-6"' . $this->r('fade') . '>' . $cells . '</div>',
            '    ' . $this->more(),
            '  </div>',
            '</section>',
        ]);
    }

    private function servicesMenu(int $n): string
    {
        $image = self::image();
        $rows = self::each($n, static fn (int $i): string => "<li class=\"border-b ~line py-6 first:pt-0\"><h3 class=\"~h3\" p=\"item_{$i}_title\"></h3><p class=\"~body ~mut mt-2\" p=\"item_{$i}_text\"></p></li>");

        return implode("\n", [
            '<section p:id="anchor" class="~surface ~y">',
            '  <div class="~wrap grid gap-12 lg:grid-cols-12 lg:gap-16">',
            '    <div class="lg:col-span-5"><div class="~media aspect-[4/3] lg:sticky lg:top-28 lg:aspect-[3/4]"' . $this->r('fade') . '>' . $image . '</div></div>',
            '    <div class="lg:col-span-7 lg:py-6">',
            '      <h2 class="~h2"' . $this->r() . ' p="heading"></h2>',
            '      <p class="~lead ~mut mt-5 max-w-2xl" p="intro" if="intro"></p>',
            '      <ul class="mt-12">' . $rows . '</ul>',
            '      ' . $this->more('mt-10'),
            '    </div>',
            '  </div>',
            '</section>',
        ]);
    }

    // ── Statement ────────────────────────────────────────────

    private function statementLarge(): string
    {
        return implode("\n", [
            '<section p:id="anchor" class="~surface ~y">',
            '  <div class="~wrap"><p class="mx-auto max-w-[62rem] text-center ~h2"' . $this->r() . ' p="text"></p></div>',
            '</section>',
        ]);
    }

    private function statementAside(): string
    {
        $image = self::image();

        return implode("\n", [
            '<section p:id="anchor" class="~surface ~y">',
            '  <div class="~wrap grid gap-10 lg:grid-cols-12 lg:items-end lg:gap-16">',
            '    <div class="~media aspect-[4/3] lg:col-span-4 lg:aspect-[4/5]"' . $this->r('fade') . '>' . $image . '</div>',
            '    <p class="~h2 lg:col-span-8"' . $this->r() . ' p="text"></p>',
            '  </div>',
            '</section>',
        ]);
    }

    // ── About ────────────────────────────────────────────────

    private const PROSE = '<p class="~lead" p="text_1"></p><p class="~body ~mut" p="text_2" if="text_2"></p>';

    private function aboutSplit(): string
    {
        $image = self::image();
        $prose = self::PROSE;

        return implode("\n", [
            '<section p:id="anchor" class="~surface ~y">',
            '  <div class="~wrap grid items-center gap-12 lg:grid-cols-2 lg:gap-20">',
            '    <div class="~media aspect-[4/3] lg:aspect-[5/6]"' . $this->r('fade') . '>' . $image . '</div>',
            '    <div' . $this->r() . '>',
            '      <h2 class="~h2" p="heading"></h2>',
            '      <div class="mt-8 flex max-w-[36rem] flex-col gap-5">' . $prose . '</div>',
            '      ' . $this->more('mt-9'),
            '    </div>',
            '  </div>',
            '</section>',
        ]);
    }

    private function aboutWide(): string
    {
        $image = self::image();
        $prose = self::PROSE;

        return implode("\n", [
            '<section p:id="anchor" class="~surface ~y">',
            '  <div class="~wrap">',
            '    <div class="~media aspect-[4/3] sm:aspect-[2/1] lg:aspect-[12/5]"' . $this->r('fade') . '>' . $image . '</div>',
            '    <div class="mt-12 grid gap-8 lg:mt-20 lg:grid-cols-12"' . $this->r() . '>',
            '      <h2 class="~h2 lg:col-span-6" p="heading"></h2>',
            '      <div class="flex flex-col gap-5 lg:col-span-5 lg:col-start-8">' . $prose . $this->more('mt-3') . '</div>',
            '    </div>',
            '  </div>',
            '</section>',
        ]);
    }

    private function aboutOverlap(): string
    {
        $image = self::image();
        $second = self::image('image_2');
        $prose = self::PROSE;

        return implode("\n", [
            '<section p:id="anchor" class="~surface ~y overflow-hidden">',
            '  <div class="~wrap grid gap-14 lg:grid-cols-12 lg:items-center lg:gap-10">',
            '    <div class="lg:col-span-5"' . $this->r() . '>',
            '      <h2 class="~h2" p="heading"></h2>',
            '      <div class="mt-8 flex max-w-[34rem] flex-col gap-5">' . $prose . '</div>',
            '      ' . $this->more('mt-9'),
            '    </div>',
            '    <div class="grid grid-cols-5 items-end gap-4 lg:col-span-6 lg:col-start-7 lg:gap-6">',
            '      <div class="~media col-span-3 aspect-[3/4]"' . $this->r('fade') . '>' . $image . '</div>',
            '      <div class="~media col-span-2 aspect-[3/4] lg:mb-24"' . $this->r('fade', 160) . '>' . $second . '</div>',
            '    </div>',
            '  </div>',
            '</section>',
        ]);
    }

    // ── What counts ──────────────────────────────────────────

    private function valuesColumns(int $n): string
    {
        $columns = $n === 4 ? 'sm:grid-cols-2 lg:grid-cols-4' : 'lg:grid-cols-3';
        $items = self::each($n, fn (int $i): string => "<div class=\"border-t ~strong pt-6\"{$this->r('fade-up', ($i - 1) * 90)}><h3 class=\"~h3\" p=\"item_{$i}_title\"></h3><p class=\"~body ~mut mt-4\" p=\"item_{$i}_text\"></p></div>");

        return implode("\n", [
            '<section p:id="anchor" class="~surface ~y">',
            '  <div class="~wrap">',
            '    ' . $this->head(),
            '    <div class="grid gap-x-8 gap-y-12 lg:gap-x-12 ' . $columns . '">' . $items . '</div>',
            '  </div>',
            '</section>',
        ]);
    }

    private function valuesList(int $n): string
    {
        $items = self::each($n, fn (int $i): string => "<div class=\"border-t ~line py-8 first:border-t-0 first:pt-0 lg:py-10\"{$this->r()}><h3 class=\"~h3\" p=\"item_{$i}_title\"></h3><p class=\"~lead ~mut mt-3\" p=\"item_{$i}_text\"></p></div>");

        return implode("\n", [
            '<section p:id="anchor" class="~surface ~y">',
            '  <div class="~wrap grid gap-12 lg:grid-cols-12">',
            '    <div class="lg:col-span-5"><div class="flex flex-col gap-5 lg:sticky lg:top-32"><h2 class="~h2" p="heading"></h2><p class="~body ~mut max-w-md" p="intro" if="intro"></p></div></div>',
            '    <div class="lg:col-span-6 lg:col-start-7">' . $items . '</div>',
            '  </div>',
            '</section>',
        ]);
    }

    private function valuesPanel(int $n): string
    {
        $columns = $n === 4 ? 'sm:grid-cols-2 lg:grid-cols-4' : 'lg:grid-cols-3';
        $items = self::each($n, static fn (int $i): string => "<div><h3 class=\"~h3\" p=\"item_{$i}_title\"></h3><p class=\"~body mt-4 text-primary-muted\" p=\"item_{$i}_text\"></p></div>");

        return implode("\n", [
            '<section p:id="anchor" class="~surface ~y">',
            '  <div class="~wrap">',
            '    <div class="rounded-media bg-primary-surface px-6 py-14 text-primary-foreground sm:px-10 lg:px-16 lg:py-20"' . $this->r() . '>',
            '      <h2 class="~h2 on-brand max-w-[20ch]" p="heading"></h2>',
            '      <div class="mt-12 grid gap-x-10 gap-y-12 lg:mt-24 ' . $columns . '">' . $items . '</div>',
            '    </div>',
            '  </div>',
            '</section>',
        ]);
    }

    // ── Process ──────────────────────────────────────────────

    private function processSteps(int $n): string
    {
        $columns = $n === 4 ? 'sm:grid-cols-2 lg:grid-cols-4' : 'lg:grid-cols-3';
        $items = self::each($n, fn (int $i): string => "<li class=\"border-t ~strong pt-5\"{$this->r('fade-up', ($i - 1) * 90)}><span class=\"nc-text-h2 block ~acc\" aria-hidden=\"true\">{$i}</span><h3 class=\"~h3 mt-10\" p=\"item_{$i}_title\"></h3><p class=\"~body ~mut mt-3\" p=\"item_{$i}_text\"></p></li>");

        return implode("\n", [
            '<section p:id="anchor" class="~surface ~y">',
            '  <div class="~wrap">',
            '    ' . $this->head(),
            '    <ol class="grid gap-x-6 gap-y-12 lg:gap-x-8 ' . $columns . '">' . $items . '</ol>',
            '  </div>',
            '</section>',
        ]);
    }

    private function processTimeline(int $n): string
    {
        $items = self::each($n, fn (int $i): string => "<li class=\"grid grid-cols-[3rem_1fr] gap-x-4 border-t ~line py-8 lg:grid-cols-[6rem_1fr] lg:py-10\"{$this->r()}><span class=\"~h3 ~acc\" aria-hidden=\"true\">{$i}</span><div><h3 class=\"~h3\" p=\"item_{$i}_title\"></h3><p class=\"~body ~mut mt-3 max-w-xl\" p=\"item_{$i}_text\"></p></div></li>");

        return implode("\n", [
            '<section p:id="anchor" class="~surface ~y">',
            '  <div class="~wrap grid gap-12 lg:grid-cols-12">',
            '    <div class="lg:col-span-5"><div class="flex flex-col gap-5 lg:sticky lg:top-32"><h2 class="~h2" p="heading"></h2><p class="~body ~mut max-w-md" p="intro" if="intro"></p></div></div>',
            '    <ol class="border-b ~line lg:col-span-7">' . $items . '</ol>',
            '  </div>',
            '</section>',
        ]);
    }

    // ── Images ───────────────────────────────────────────────

    private function galleryMosaic(): string
    {
        $cell = fn (int $i, string $class): string => '<div class="~media ' . $class . '"' . $this->r('fade') . '>' . self::image("item_{$i}_image") . '</div>';

        return implode("\n", [
            '<section p:id="anchor" class="~surface ~y">',
            '  <div class="~wrap">',
            '    <h2 class="~h2 mb-12 max-w-[18ch] lg:mb-16"' . $this->r() . ' p="heading"></h2>',
            '    <div class="grid grid-cols-2 gap-3 lg:grid-cols-12 lg:gap-5">',
            '      ' . ($cell(1, 'col-span-2 aspect-[4/3] lg:col-span-7 lg:aspect-[7/5]')),
            '      ' . ($cell(2, 'aspect-[3/4] lg:col-span-5 lg:aspect-[auto]')),
            '      ' . ($cell(3, 'aspect-[3/4] lg:col-span-4 lg:aspect-[4/5]')),
            '      ' . ($cell(4, 'col-span-2 aspect-[4/3] lg:col-span-8 lg:aspect-[auto]')),
            '    </div>',
            '  </div>',
            '</section>',
        ]);
    }

    private function galleryStrip(int $n): string
    {
        $wide = [1 => 'aspect-[4/5]', 2 => 'aspect-[4/3]', 3 => 'aspect-[4/5]', 0 => 'aspect-square'];
        $cells = self::each($n, static fn (int $i): string => '<li class="~media h-[24rem] shrink-0 snap-start sm:h-[30rem] lg:h-[36rem] ' . $wide[$i % 4] . '">' . self::image("item_{$i}_image") . '</li>');

        return implode("\n", [
            '<section p:id="anchor" class="~surface ~y overflow-hidden">',
            '  <div class="~wrap"><h2 class="~h2 mb-10 max-w-[20ch] lg:mb-14"' . $this->r() . ' p="heading"></h2></div>',
            '  <ul class="flex snap-x snap-mandatory gap-3 overflow-x-auto scroll-px-5 px-5 pb-4 sm:scroll-px-8 sm:px-8 lg:scroll-px-12 lg:gap-5 lg:px-12" tabindex="0" ui:aria-label="scroll_region">' . $cells . '</ul>',
            '</section>',
        ]);
    }

    private function galleryPair(): string
    {
        $one = self::image('item_1_image');
        $two = self::image('item_2_image');

        return implode("\n", [
            '<section p:id="anchor" class="~surface ~y">',
            '  <div class="~wrap grid gap-5 lg:grid-cols-12 lg:gap-8">',
            '    <div class="flex flex-col justify-between gap-12 lg:col-span-5">',
            '      <h2 class="~h2"' . $this->r() . ' p="heading"></h2>',
            '      <div class="~media aspect-[4/3] lg:mr-12 lg:aspect-[4/5]"' . $this->r('fade') . '>' . $one . '</div>',
            '    </div>',
            '    <div class="~media aspect-[4/5] lg:col-span-7 lg:aspect-[7/9]"' . $this->r('fade', 120) . '>' . $two . '</div>',
            '  </div>',
            '</section>',
        ]);
    }

    // ── What only the owner can say ──────────────────────────

    private function statsRow(int $n): string
    {
        $columns = [1 => '', 2 => 'sm:grid-cols-2', 3 => 'sm:grid-cols-3', 4 => 'grid-cols-2 lg:grid-cols-4'][min(4, max(1, $n))];
        $roll = $this->site['motion'] ? ' data-nc-live-odometer="true"' : '';
        $items = self::each($n, fn (int $i): string => "<div class=\"border-t ~strong pt-5\"{$this->r('fade-up', ($i - 1) * 80)}><p class=\"~display leading-none\"{$roll} p=\"item_{$i}_value\"></p><p class=\"~body ~mut mt-3\" p=\"item_{$i}_label\"></p></div>");

        return ('<section p:id="anchor" class="~surface ~y"><div class="~wrap"><div class="grid gap-x-8 gap-y-12 ' . $columns . '">' . $items . '</div></div></section>');
    }

    private function quotesSingle(int $n): string
    {
        $items = self::each($n, fn (int $i): string => "<figure class=\"" . ($i > 1 ? 'mt-20 border-t ~line pt-20 ' : '') . "mx-auto max-w-[60rem]\"{$this->r()}><blockquote class=\"~h2\" p=\"item_{$i}_quote\"></blockquote><figcaption class=\"~body mt-8\"><span class=\"font-medium\" p=\"item_{$i}_name\"></span><span class=\"~mut ml-3\" p=\"item_{$i}_role\" if=\"item_{$i}_role\"></span></figcaption></figure>");

        return '<section p:id="anchor" class="~surface ~y"><div class="~wrap">' . $items . '</div></section>';
    }

    private function quotesGrid(int $n): string
    {
        $columns = $n === 1 ? '' : ($n % 3 === 0 ? 'lg:grid-cols-3' : 'lg:grid-cols-2');
        $items = self::each($n, fn (int $i): string => "<figure class=\"flex flex-col justify-between gap-10 p-7 lg:p-9 ~card\"{$this->r('fade-up', ($i - 1) * 80)}><blockquote class=\"~lead\" p=\"item_{$i}_quote\"></blockquote><figcaption class=\"~small\"><span class=\"block font-medium\" p=\"item_{$i}_name\"></span><span class=\"~mut\" p=\"item_{$i}_role\" if=\"item_{$i}_role\"></span></figcaption></figure>");

        return '<section p:id="anchor" class="~surface ~y"><div class="~wrap"><h2 class="~h2 mb-12 max-w-[20ch] lg:mb-16" p="heading"></h2><div class="grid gap-5 ' . $columns . '">' . $items . '</div></div></section>';
    }

    /** @param array<string, bool> $has */
    private function teamGrid(int $n, array $has): string
    {
        $photos = $has['image'] ?? false;
        $columns = $n % 4 === 0 ? 'grid-cols-2 lg:grid-cols-4' : ($n === 1 ? '' : ($n === 2 ? 'sm:grid-cols-2' : 'grid-cols-2 lg:grid-cols-3'));
        $items = self::each($n, fn (int $i): string => '<li' . ($photos ? '' : ' class="border-t ~strong pt-5"') . '>'
            . ($photos ? '<div class="~media mb-5 aspect-[4/5]">' . self::image("item_{$i}_image") . '</div>' : '')
            . "<h3 class=\"~h3\" p=\"item_{$i}_name\"></h3><p class=\"~body ~mut mt-1\" p=\"item_{$i}_role\" if=\"item_{$i}_role\"></p></li>");

        return '<section p:id="anchor" class="~surface ~y"><div class="~wrap">' . $this->head() . '<ul class="grid gap-x-5 gap-y-12 lg:gap-x-8 ' . $columns . '">' . $items . '</ul></div></section>';
    }

    /** @param array<string, bool> $has `group_<n>` where a new group begins */
    private function pricesList(int $n, array $has): string
    {
        $grouped = self::grouped($has);
        $item = static fn (int $i): string => "<li class=\"border-b ~line py-6\"><div class=\"flex items-baseline justify-between gap-6\"><" . ($grouped ? 'p' : 'h3') . " class=\"" . ($grouped ? '~lead' : '~h3') . "\" p=\"item_{$i}_name\"></" . ($grouped ? 'p' : 'h3') . "><p class=\"" . ($grouped ? '~lead' : '~h3') . " shrink-0 tabular-nums\" p=\"item_{$i}_price\"></p></div><p class=\"~body ~mut mt-2 max-w-xl\" p=\"item_{$i}_text\" if=\"item_{$i}_text\"></p></li>";
        $blocks = !$grouped
            ? '<ul class="border-t ~line lg:grid lg:grid-cols-2 lg:gap-x-16">' . self::each($n, $item) . '</ul>'
            : implode('', array_map(static fn (array $entries, int $k): string => '<div class="grid gap-6 lg:grid-cols-12 lg:gap-10' . ($k > 0 ? ' mt-16 lg:mt-24' : '') . '">' . self::priceGroup($entries[0], 'lg:col-span-4') . '<ul class="border-t ~line lg:col-span-8">' . self::every($entries, $item) . '</ul></div>', $groups = self::groups($n, $has), array_keys($groups)));

        return '<section p:id="anchor" class="~surface ~y"><div class="~wrap">' . $this->head() . $blocks . self::all() . '</div></section>';
    }

    /** @param array<string, bool> $has */
    private function pricesCards(int $n, array $has): string
    {
        $grouped = self::grouped($has);
        $item = static fn (int $i): string => "<li class=\"flex flex-col gap-8 p-7 lg:p-9 ~card\"><" . ($grouped ? 'p' : 'h3') . " class=\"~h3\" p=\"item_{$i}_name\"></" . ($grouped ? 'p' : 'h3') . "><p class=\"~h2 tabular-nums\" p=\"item_{$i}_price\"></p><p class=\"~body ~mut\" p=\"item_{$i}_text\" if=\"item_{$i}_text\"></p></li>";
        $columns = static fn (int $k): string => $k % 3 === 0 ? 'lg:grid-cols-3' : ($k === 1 ? '' : 'sm:grid-cols-2');
        $blocks = implode('', array_map(static fn (array $entries, int $k): string => ($grouped ? self::priceGroup($entries[0], $k > 0 ? 'mb-6 mt-16 lg:mt-20' : 'mb-6') : '') . '<ul class="grid gap-5 ' . $columns(count($entries)) . '">' . self::every($entries, $item) . '</ul>', $groups = self::groups($n, $has), array_keys($groups)));

        return '<section p:id="anchor" class="~surface ~y"><div class="~wrap">' . $this->head() . $blocks . self::all() . '</div></section>';
    }

    // ── Questions ────────────────────────────────────────────

    private static function questions(int $n): string
    {
        return self::each($n, static fn (int $i): string => implode("\n", [
            '<details class="group border-b ~line">',
            '  <summary class="flex cursor-pointer list-none items-start justify-between gap-6 py-6 ~h3 ~focus">',
            '    <span p="item_' . $i . '_question"></span>',
            '    <svg class="mt-1 size-5 shrink-0 transition-transform duration-300 group-open:rotate-45" viewbox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M10 3v14M3 10h14" stroke-linecap="round"/></svg>',
            '  </summary>',
            '  <p class="~body ~mut max-w-[40rem] pb-8" p="item_' . $i . '_answer"></p>',
            '</details>',
        ]));
    }

    private function faqSplit(int $n): string
    {
        $items = self::questions($n);

        return implode("\n", [
            '<section p:id="anchor" class="~surface ~y">',
            '  <div class="~wrap grid gap-10 lg:grid-cols-12">',
            '    <div class="lg:col-span-5"><h2 class="~h2 lg:sticky lg:top-32"' . $this->r() . ' p="heading"></h2></div>',
            '    <div class="border-t ~line lg:col-span-7">' . $items . '</div>',
            '  </div>',
            '</section>',
        ]);
    }

    private function faqCenter(int $n): string
    {
        $items = self::questions($n);
        $heading = $this->bare ? '' : '<h2 class="~h2 mb-12 text-center"' . $this->r() . ' p="heading"></h2>';

        return implode("\n", [
            '<section p:id="anchor" class="~surface ~y">',
            '  <div class="~wrap"><div class="mx-auto max-w-[52rem]">',
            '    ' . $heading,
            '    <div class="border-t ~line">' . $items . '</div>',
            '  </div></div>',
            '</section>',
        ]);
    }

    // ── Call to action ───────────────────────────────────────

    private function ctaCenter(): string
    {
        return implode("\n", [
            '<section p:id="anchor" class="~surface ~y">',
            '  <div class="~wrap flex flex-col items-center text-center"' . $this->r() . '>',
            '    <h2 class="~display max-w-[14ch]" p="heading"></h2>',
            '    <p class="~lead ~mut mt-6 max-w-2xl" p="intro" if="intro"></p>',
            '    ' . $this->buttons('mt-10', 'justify-center'),
            '  </div>',
            '</section>',
        ]);
    }

    private function ctaSplit(): string
    {
        $image = self::image();

        return implode("\n", [
            '<section p:id="anchor" class="~surface">',
            '  <div class="grid lg:grid-cols-2">',
            '    <div class="flex flex-col justify-center px-5 py-16 sm:px-8 lg:py-32 lg:pl-[max(3rem,calc((100vw-var(--nc-sizing-content))/2+3rem))] lg:pr-16"' . $this->r() . '>',
            '      <h2 class="~h2" p="heading"></h2>',
            '      <p class="~lead ~mut mt-6 max-w-xl" p="intro" if="intro"></p>',
            '      ' . $this->buttons('mt-10'),
            '    </div>',
            '    <div class="relative min-h-[24rem] overflow-hidden ~fill lg:min-h-[38rem]">' . $image . '</div>',
            '  </div>',
            '</section>',
        ]);
    }

    private function ctaImage(): string
    {
        $image = self::image();

        return implode("\n", [
            '<section p:id="anchor" class="relative isolate flex min-h-[44rem] items-end overflow-hidden ~onsurface lg:min-h-[52rem]">',
            '  ' . $image,
            '  <div class="absolute inset-0 ~veil" aria-hidden="true"></div>',
            '  <div class="~wrap relative py-16 lg:py-24"' . $this->r() . '>',
            '    <h2 class="~display max-w-[14ch]" p="heading"></h2>',
            '    <p class="~lead mt-6 max-w-2xl" p="intro" if="intro"></p>',
            '    <div class="mt-10"><a class="~onbtn" p="primary_label" p:href="primary_href" if="primary_label"></a></div>',
            '  </div>',
            '</section>',
        ]);
    }

    private function ctaType(): string
    {
        return implode("\n", [
            '<section p:id="anchor" class="~surface ~y">',
            '  <div class="~wrap"' . $this->r() . '>',
            '    <h2 class="~display" p="heading"></h2>',
            '    <div class="mt-12 flex flex-col gap-8 border-t ~strong pt-8 lg:mt-20 lg:flex-row lg:items-center lg:justify-between">',
            '      <p class="~lead max-w-2xl" p="intro" if="intro"></p>',
            '      ' . $this->buttons(),
            '    </div>',
            '  </div>',
            '</section>',
        ]);
    }

    // ── Contact ──────────────────────────────────────────────

    /** The facts the owner gave; a missing one is left out, never asked for on the website. */
    private function facts(string $class, string $size = 'nc-text-lead'): string
    {
        $row = static fn (string $ui, string $value): string => '<div class="min-w-0"><p class="~small ~mut" ui="' . $ui . '"></p><div class="mt-1 ' . $size . '">' . $value . '</div></div>';
        $link = 'inline-block py-2.5 -my-2.5 break-words underline decoration-1 underline-offset-[0.3em] decoration-current/30 hover:decoration-current ~focus';
        $out = '';
        foreach ($this->site['facts'] as $fact) {
            $out .= match ($fact) {
                'phone' => $row('phone', '<a class="' . $link . '" bind="data.business.phone" bind:href="data.business.phone_href"></a>'),
                'email' => $row('email', '<a class="' . $link . '" bind="data.business.email" bind:href="data.business.email_href"></a>'),
                'address' => $row('address', '<span class="block" bind="data.business.street"></span><span class="block" bind="data.business.city"></span>'),
                'hours' => $row('opening_hours', '<span class="whitespace-pre-line" bind="data.business.hours"></span>'),
                default => '',
            };
        }

        return $out === '' ? '' : '<div class="' . $class . '">' . $out . '</div>';
    }

    /** @param array<string, bool> $has */
    private function contactSplit(int $n, array $has): string
    {
        $form = ($has['form'] ?? false) ? '<div class="p-6 sm:p-9 lg:col-span-7 lg:p-12 ~card" slot="form"></div>' : '';

        return implode("\n", [
            '<section p:id="anchor" class="~surface ~y">',
            '  <div class="~wrap grid gap-12 lg:grid-cols-12 lg:gap-16">',
            '    <div class="lg:col-span-5">',
            '      <h2 class="~h2" p="heading"></h2>',
            '      <p class="~lead ~mut mt-6 max-w-lg" p="intro" if="intro"></p>',
            '      ' . $this->facts('mt-12 flex flex-col gap-7'),
            '    </div>',
            '    ' . $form,
            '  </div>',
            '</section>',
        ]);
    }

    /** @param array<string, bool> $has */
    private function contactStack(int $n, array $has): string
    {
        $form = ($has['form'] ?? false) ? '<div class="mx-auto mt-14 w-full max-w-[52rem] lg:mt-20" slot="form"></div>' : '';

        return implode("\n", [
            '<section p:id="anchor" class="~surface ~y">',
            '  <div class="~wrap">',
            '    <h2 class="~h2 max-w-[18ch]" p="heading"></h2>',
            '    <p class="~lead ~mut mt-6 max-w-2xl" p="intro" if="intro"></p>',
            '    ' . ($this->facts('mt-12 grid gap-8 border-t ~line pt-8 sm:grid-cols-2 lg:grid-cols-4')),
            '    ' . $form,
            '  </div>',
            '</section>',
        ]);
    }

    private function visitSplit(): string
    {
        $image = self::image();

        return implode("\n", [
            '<section p:id="anchor" class="~surface ~y">',
            '  <div class="~wrap grid gap-12 lg:grid-cols-12 lg:items-center lg:gap-16">',
            '    <div class="lg:col-span-5"' . $this->r() . '>',
            '      <h2 class="~h2" p="heading"></h2>',
            '      ' . $this->facts('mt-10 flex flex-col gap-7'),
            '    </div>',
            '    <div class="~media aspect-[4/3] lg:col-span-7"' . $this->r('fade') . '>' . $image . '</div>',
            '  </div>',
            '</section>',
        ]);
    }

    private function textPlain(int $n): string
    {
        $paragraphs = self::each($n, static fn (int $i): string => "<p class=\"nc-text-body whitespace-pre-line\" p=\"text_{$i}\" if=\"text_{$i}\"></p>");

        return '<section p:id="anchor" class="~surface pb-[var(--nc-rhythm-section)]"><div class="~wrap"><div class="flex max-w-[46rem] flex-col gap-10">' . $paragraphs . '</div></div></section>';
    }

    // ── Footer ───────────────────────────────────────────────

    private const FOOTLINK = 'inline-flex min-h-11 items-center nc-text-small opacity-80 transition-opacity duration-200 hover:opacity-100 ~focus';

    private function footerColumns(): string
    {
        $link = self::FOOTLINK;

        return implode("\n", [
            '<footer class="border-t ~line ~surface">',
            '  <div class="~wrap grid gap-12 py-16 lg:grid-cols-12 lg:py-20">',
            '    <div class="lg:col-span-4">' . $this->logo() . '<p class="~body ~mut mt-4 max-w-xs" p="tagline" if="tagline"></p></div>',
            '    <nav menu="footer" menu-depth="1" menu-link="' . $link . '" class="grid content-start gap-x-8 gap-y-1 sm:grid-cols-2 lg:col-span-4"></nav>',
            '    <div class="lg:col-span-4">' . $this->facts('flex flex-col gap-5') . '</div>',
            '  </div>',
            '  <div class="~wrap"><div class="flex flex-col gap-3 border-t ~line py-7 sm:flex-row sm:items-center sm:justify-between">',
            '    <p class="~small ~mut" p="copyright"></p>',
            '    <nav menu="legal" menu-depth="1" menu-link="' . $link . '" class="flex flex-wrap gap-x-7"></nav>',
            '  </div></div>',
            '</footer>',
        ]);
    }

    private function footerWordmark(): string
    {
        $link = self::FOOTLINK;

        return implode("\n", [
            '<footer class="overflow-hidden ~surface">',
            '  <div class="~wrap grid gap-12 pt-16 lg:grid-cols-12 lg:pt-24">',
            '    <div class="lg:col-span-7">' . $this->facts('grid gap-7 sm:grid-cols-2') . '</div>',
            '    <nav menu="footer" menu-depth="1" menu-link="' . $link . '" class="grid content-start gap-x-8 gap-y-1 sm:grid-cols-2 lg:col-span-4 lg:col-start-9"></nav>',
            '  </div>',
            '  <div class="~wrap mt-16 lg:mt-28">',
            '    <p class="nc-text-wordmark break-words" p="brand"></p>',
            '    <div class="mt-10 flex flex-col gap-3 border-t ~line py-7 sm:flex-row sm:items-center sm:justify-between">',
            '      <p class="~small ~mut" p="copyright"></p>',
            '      <nav menu="legal" menu-depth="1" menu-link="' . $link . '" class="flex flex-wrap gap-x-7"></nav>',
            '    </div>',
            '  </div>',
            '</footer>',
        ]);
    }

    private function footerMinimal(): string
    {
        $link = self::FOOTLINK;

        return implode("\n", [
            '<footer class="border-t ~line ~surface">',
            '  <div class="~wrap flex flex-col items-center gap-8 py-16 text-center lg:py-24">',
            '    ' . $this->logo('justify-center'),
            '    <p class="~body ~mut -mt-4 max-w-md" p="tagline" if="tagline"></p>',
            '    <nav menu="footer" menu-depth="1" menu-link="' . $link . '" class="flex flex-wrap justify-center gap-x-8"></nav>',
            '    ' . $this->facts('flex flex-col flex-wrap justify-center gap-x-14 gap-y-6 sm:flex-row'),
            '  </div>',
            '  <div class="~wrap"><div class="flex flex-col items-center gap-3 border-t ~line py-7 sm:flex-row sm:justify-between">',
            '    <p class="~small ~mut" p="copyright"></p>',
            '    <nav menu="legal" menu-depth="1" menu-link="' . $link . '" class="flex flex-wrap justify-center gap-x-7"></nav>',
            '  </div></div>',
            '</footer>',
        ]);
    }
}
