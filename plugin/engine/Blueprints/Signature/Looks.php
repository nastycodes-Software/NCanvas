<?php

declare(strict_types=1);

namespace NCanvas\Engine\Blueprints\Signature;

/**
 * The art direction of a Signature website.
 *
 * A look is a complete point of view — type, shape, rhythm, surfaces and the
 * layouts it prefers for every kind of section — not a skin over one shared
 * page. Two websites in two looks differ in how they are composed before they
 * differ in colour. Everything a look decides is only a preference: the owner
 * can put any layout, palette or typeface into any look.
 */
final class Looks
{
    public const TONES = ['paper', 'soft', 'slab', 'brand'];

    /**
     * `type`: text style → [size, leading, tracking, weight, font, transform?].
     * `layouts`: kind → layouts in order of preference; a variation takes the next one.
     * `home`: kinds of the start page with their tone, in reading order.
     */
    private const LOOKS = [
        'buehne' => [
            'name' => ['de' => 'Bühne', 'en' => 'Stage'],
            'summary' => ['de' => 'Ein Bild füllt den Bildschirm, von unten steigt das Licht Ihrer Farbe auf. Dunkel, warm, mit cremefarbenem Gegenpol.', 'en' => 'One picture fills the screen, light in your colour rises from below. Dark and warm, with cream as its counterpart.'],
            'character' => 'bold',
            'fonts' => 'gloock', 'palettes' => ['rubin', 'kupfer', 'bernstein', 'tanne', 'petrol'], 'scheme' => 'dark',
            'voice' => ['italic', 'Cormorant Garamond', 500], 'mark' => 'rule', 'words' => true,
            'radius' => ['card' => '6px', 'media' => '6px', 'button' => '4px', 'field' => '4px'],
            'type' => [
                'display' => ['clamp(3.25rem, 8.2vw, 8.25rem)', '0.98', '-0.02em', 400, 'display'],
                'h2' => ['clamp(2.375rem, 5vw, 4.75rem)', '1.04', '-0.014em', 400, 'display'],
                'h3' => ['clamp(1.5rem, 2.1vw, 2rem)', '1.14', '-0.008em', 400, 'display'],
                'label' => ['0.8125rem', '1.4', '0.16em', 600, 'body', 'uppercase'],
            ],
            'rhythm' => 'clamp(5.5rem, 10vw, 10rem)', 'content' => '88rem', 'btn2' => 'outline', 'card' => 'fill', 'btn' => 'ink',
            'layouts' => ['header' => ['stage', 'overlay'], 'hero' => ['night', 'cinema', 'glow'], 'pagehero' => ['glow'], 'services' => ['rail', 'rows', 'menu'], 'statement' => ['picture', 'aside'], 'about' => ['overlap', 'split'], 'values' => ['list', 'columns'], 'process' => ['story', 'timeline'], 'gallery' => ['mosaic', 'strip'], 'faq' => ['split'], 'cta' => ['glow', 'image'], 'contact' => ['split'], 'footer' => ['ghost', 'columns'], 'quotes' => ['single', 'grid']],
            'home' => [['hero', 'paper'], ['services', 'soft'], ['about', 'slab'], ['process', 'paper'], ['statement', 'paper'], ['gallery', 'soft'], ['faq', 'paper'], ['cta', 'paper']],
        ],
        'marker' => [
            'name' => ['de' => 'Marker', 'en' => 'Marker'],
            'summary' => ['de' => 'Graphit, Versalien und Balken in Ihrer Farbe. Bilder stehen versetzt, die Beschriftung läuft am Rand nach oben.', 'en' => 'Graphite, capitals and bars in your colour. Pictures stand offset, labels run up the edge.'],
            'character' => 'bold',
            'fonts' => 'montserrat', 'palettes' => ['messing', 'zitrone', 'koralle', 'eis', 'limette'], 'scheme' => 'dark',
            'voice' => ['bar'], 'split' => true, 'mark' => 'side', 'colours' => true, 'words' => false,
            'radius' => ['card' => '4px', 'media' => '0px', 'button' => '3px', 'field' => '4px'],
            'type' => [
                'display' => ['clamp(2.25rem, 5.4vw, 5.25rem)', '1.12', '0.015em', 700, 'display', 'uppercase'],
                'h2' => ['clamp(1.75rem, 3.2vw, 2.875rem)', '1.2', '0.015em', 700, 'display', 'uppercase'],
                'h3' => ['clamp(1.125rem, 1.5vw, 1.375rem)', '1.25', '0.02em', 700, 'display', 'uppercase'],
                'label' => ['0.8125rem', '1.4', '0.32em', 600, 'body', 'uppercase'],
                'nav' => ['0.9375rem', '1.4', '0.1em', 600, 'body', 'uppercase'],
            ],
            'rhythm' => 'clamp(5rem, 9vw, 9rem)', 'content' => '88rem', 'btn2' => 'outline', 'card' => 'fill',
            'layouts' => ['header' => ['overlay', 'stage'], 'hero' => ['frame', 'night'], 'pagehero' => ['plain'], 'services' => ['tags', 'rail', 'icons'], 'statement' => ['picture', 'aside'], 'about' => ['overlap', 'split'], 'values' => ['board', 'list'], 'process' => ['story', 'steps'], 'gallery' => ['mosaic', 'strip'], 'faq' => ['split'], 'cta' => ['split', 'type'], 'contact' => ['split'], 'footer' => ['columns'], 'quotes' => ['single', 'grid']],
            'home' => [['hero', 'paper'], ['values', 'slab'], ['statement', 'paper'], ['services', 'paper'], ['about', 'soft'], ['process', 'paper'], ['faq', 'soft'], ['cta', 'paper']],
        ],
        'hof' => [
            'name' => ['de' => 'Hof', 'en' => 'Homestead'],
            'summary' => ['de' => 'Warmes Papier, Buchschrift und viel Ruhe. Erzählt in Kapiteln, wie ein Familienbetrieb es tun würde.', 'en' => 'Warm paper, book type and plenty of quiet. Told in chapters, the way a family business would.'],
            'character' => 'warm',
            'fonts' => 'garamond', 'palettes' => ['weizen', 'moos', 'ton', 'sand', 'rubin'], 'scheme' => 'light',
            'voice' => ['plain'], 'mark' => 'under', 'colours' => true, 'words' => false,
            'radius' => ['card' => '2px', 'media' => '0px', 'button' => '28px', 'field' => '4px'],
            'type' => [
                'display' => ['clamp(2.75rem, 5vw, 4.75rem)', '1.08', '-0.005em', 700, 'display'],
                'h2' => ['clamp(2.25rem, 3.6vw, 3.375rem)', '1.12', '0em', 500, 'display'],
                'h3' => ['clamp(1.375rem, 1.8vw, 1.625rem)', '1.25', '0em', 600, 'display'],
                'title' => ['clamp(1.625rem, 2.4vw, 2.25rem)', '1.18', '0.05em', 700, 'display', 'uppercase'],
                'label' => ['1rem', '1.4', '0.16em', 600, 'body', 'uppercase'],
                'nav' => ['1.0625rem', '1.4', '0.05em', 600, 'body', 'uppercase'],
                'lead' => ['clamp(1.1875rem, 1.5vw, 1.375rem)', '1.6', '0em', 400, 'body'],
                'body' => ['clamp(1.0625rem, 1.2vw, 1.1875rem)', '1.62', '0em', 400, 'body'],
                'small' => ['1rem', '1.5', '0em', 400, 'body'],
                'button' => ['1rem', '1.3', '0.08em', 600, 'body'],
            ],
            'rhythm' => 'clamp(5.5rem, 10vw, 10.5rem)', 'content' => '82rem', 'btn2' => 'arrow', 'card' => 'line',
            'layouts' => ['header' => ['bar', 'center'], 'hero' => ['welcome', 'panel'], 'pagehero' => ['center'], 'services' => ['tales', 'menu', 'cards'], 'statement' => ['large', 'aside'], 'about' => ['wide', 'split'], 'values' => ['columns', 'list'], 'process' => ['timeline', 'steps'], 'gallery' => ['pair', 'mosaic'], 'faq' => ['center'], 'cta' => ['center', 'split'], 'contact' => ['split', 'stack'], 'footer' => ['columns', 'minimal'], 'quotes' => ['single']],
            'home' => [['hero', 'paper'], ['services', 'paper'], ['about', 'soft'], ['process', 'paper'], ['faq', 'paper'], ['cta', 'soft']],
        ],
        'schau' => [
            'name' => ['de' => 'Schauraum', 'en' => 'Showroom'],
            'summary' => ['de' => 'Große Bilder, Worte auf weißen Streifen und Karten, die über die Bilder ragen. Klar und einladend.', 'en' => 'Large pictures, words on white strips and cards that lap over them. Clear and inviting.'],
            'character' => 'clear',
            'fonts' => 'figtree', 'palettes' => ['hellrot', 'azur', 'tanne', 'rubin', 'tinte'], 'scheme' => 'light',
            'voice' => ['plain'], 'words' => false,
            'radius' => ['card' => '0px', 'media' => '0px', 'button' => '0px', 'field' => '0px'],
            'type' => [
                'display' => ['clamp(2.125rem, 4.4vw, 4rem)', '1.12', '-0.015em', 700, 'display'],
                'h2' => ['clamp(1.875rem, 3vw, 2.75rem)', '1.15', '-0.015em', 500, 'display'],
                'h3' => ['clamp(1.25rem, 1.6vw, 1.5rem)', '1.25', '-0.01em', 700, 'display'],
                'label' => ['0.9375rem', '1.4', '0em', 600, 'body'],
            ],
            'rhythm' => 'clamp(4.5rem, 8vw, 8rem)', 'content' => '84rem', 'btn2' => 'link', 'card' => 'fill',
            'layouts' => ['header' => ['card', 'bar'], 'hero' => ['labels'], 'pagehero' => ['center', 'image'], 'services' => ['duo', 'cards'], 'statement' => ['large'], 'about' => ['card'], 'values' => ['columns'], 'process' => ['steps', 'timeline'], 'gallery' => ['mosaic', 'strip'], 'faq' => ['center', 'split'], 'cta' => ['split', 'center'], 'contact' => ['split'], 'footer' => ['columns'], 'quotes' => ['grid', 'single']],
            'home' => [['hero', 'paper'], ['services', 'paper'], ['about', 'soft'], ['values', 'paper'], ['process', 'paper'], ['faq', 'soft'], ['cta', 'paper']],
        ],
        'kapitel' => [
            'name' => ['de' => 'Kapitel', 'en' => 'Chapters'],
            'summary' => ['de' => 'Fast schwarz, feine Linien und große leichte Schrift. Bilder schieben sich beim Scrollen übereinander.', 'en' => 'Almost black, fine lines and large light lettering. Pictures slide over each other as you scroll.'],
            'character' => 'quiet',
            'fonts' => 'lexend', 'palettes' => ['orange', 'eis', 'limette', 'messing', 'koralle'], 'scheme' => 'dark',
            'voice' => ['plain'], 'mark' => 'number', 'colours' => true, 'words' => true,
            'radius' => ['card' => '24px', 'media' => '32px', 'button' => '12px', 'field' => '10px'],
            'type' => [
                'display' => ['clamp(2.75rem, 7vw, 6.75rem)', '0.98', '-0.035em', 300, 'display'],
                'h2' => ['clamp(2.125rem, 4.4vw, 4.25rem)', '1.04', '-0.03em', 300, 'display'],
                'h3' => ['clamp(1.25rem, 1.7vw, 1.625rem)', '1.25', '-0.01em', 400, 'display'],
                'label' => ['0.875rem', '1.4', '0.06em', 500, 'body'],
            ],
            'rhythm' => 'clamp(6rem, 12vw, 12rem)', 'content' => '90rem', 'btn2' => 'link', 'card' => 'line',
            'layouts' => ['header' => ['overlay', 'stage'], 'hero' => ['chapter'], 'pagehero' => ['plain'], 'services' => ['pile', 'rows'], 'statement' => ['large'], 'about' => ['split', 'wide'], 'values' => ['list', 'columns'], 'process' => ['story', 'timeline'], 'gallery' => ['strip', 'mosaic'], 'faq' => ['split'], 'cta' => ['card', 'type'], 'contact' => ['split'], 'footer' => ['columns', 'minimal'], 'quotes' => ['single']],
            'home' => [['hero', 'paper'], ['statement', 'paper'], ['services', 'paper'], ['about', 'paper'], ['process', 'paper'], ['faq', 'paper'], ['cta', 'paper']],
        ],
        'glanz' => [
            'name' => ['de' => 'Glanzlicht', 'en' => 'Highlight'],
            'summary' => ['de' => 'Feine helle Lettern auf dunklen Bildern, ein Absatz im Einstieg und Schilder an den Bildern. Wertig und solide.', 'en' => 'Fine light lettering on dark pictures, a step in the opening and tabs on the pictures. Solid quality.'],
            'character' => 'solid',
            'fonts' => 'source', 'palettes' => ['messing', 'azur', 'rubin', 'tanne', 'eis'], 'scheme' => 'light',
            'voice' => ['strong'], 'colours' => true, 'words' => false,
            'radius' => ['card' => '0px', 'media' => '0px', 'button' => '0px', 'field' => '0px'],
            'type' => [
                'display' => ['clamp(2.5rem, 5vw, 4.75rem)', '1.1', '-0.01em', 300, 'display'],
                'h2' => ['clamp(2.125rem, 3.8vw, 3.5rem)', '1.14', '-0.01em', 300, 'display'],
                'h3' => ['clamp(1.375rem, 1.9vw, 1.75rem)', '1.25', '0em', 500, 'display'],
                'label' => ['0.9375rem', '1.4', '0.04em', 600, 'body'],
                'nav' => ['1.0625rem', '1.4', '0em', 600, 'body'],
                'body' => ['clamp(1.0625rem, 1.15vw, 1.125rem)', '1.6', '0em', 400, 'body'],
            ],
            'rhythm' => 'clamp(5rem, 9vw, 9rem)', 'content' => '80rem', 'btn2' => 'outline', 'card' => 'line',
            'layouts' => ['header' => ['topbar'], 'hero' => ['step'], 'pagehero' => ['image', 'plain'], 'services' => ['tabs', 'cards'], 'statement' => ['large', 'aside'], 'about' => ['wide', 'split'], 'values' => ['columns', 'list'], 'process' => ['steps', 'timeline'], 'gallery' => ['mosaic', 'strip'], 'faq' => ['split', 'center'], 'cta' => ['image', 'split'], 'contact' => ['split'], 'footer' => ['columns'], 'quotes' => ['grid', 'single']],
            'home' => [['hero', 'paper'], ['about', 'paper'], ['services', 'paper'], ['process', 'slab'], ['faq', 'paper'], ['cta', 'paper']],
        ],
        'etikett' => [
            'name' => ['de' => 'Etikett', 'en' => 'Label'],
            'summary' => ['de' => 'Zwei kräftige Farben, runde Formen und Muster wie auf einem guten Etikett. Fröhlich und unverwechselbar.', 'en' => 'Two strong colours, rounds and ornament as on a good label. Cheerful and unmistakable.'],
            'character' => 'playful',
            'fonts' => 'montserrat-inter', 'palettes' => ['mate', 'paprika', 'pistazie', 'beere', 'himmel'], 'scheme' => 'light',
            'voice' => ['plain'], 'words' => false, 'ornament' => true, 'colours' => true,
            'radius' => ['card' => '20px', 'media' => '20px', 'button' => '10px', 'field' => '8px'],
            'type' => [
                'display' => ['clamp(2.5rem, 5.4vw, 5rem)', '1.02', '-0.025em', 800, 'display'],
                'h2' => ['clamp(2rem, 3.8vw, 3.5rem)', '1.08', '-0.02em', 800, 'display'],
                'h3' => ['clamp(1.125rem, 1.5vw, 1.375rem)', '1.25', '-0.01em', 700, 'display'],
                'label' => ['0.9375rem', '1.4', '0em', 700, 'display'],
                'nav' => ['1rem', '1.4', '0em', 600, 'body'],
            ],
            'rhythm' => 'clamp(5rem, 9vw, 9rem)', 'content' => '82rem', 'btn2' => 'outline', 'card' => 'fill',
            'layouts' => ['header' => ['label', 'center'], 'hero' => ['round'], 'pagehero' => ['center'], 'services' => ['seals', 'icons', 'cards'], 'statement' => ['large'], 'about' => ['split', 'card'], 'values' => ['columns', 'panel'], 'process' => ['steps'], 'gallery' => ['mosaic', 'strip'], 'faq' => ['center'], 'cta' => ['center'], 'contact' => ['split'], 'footer' => ['columns'], 'quotes' => ['single', 'grid']],
            'home' => [['hero', 'paper'], ['services', 'paper'], ['statement', 'brand'], ['about', 'paper'], ['process', 'soft'], ['faq', 'paper'], ['cta', 'brand']],
        ],
        'takt' => [
            'name' => ['de' => 'Takt', 'en' => 'Pulse'],
            'summary' => ['de' => 'Breite Schrift, eine leuchtende Farbe, alles in Bewegung. Laut, schnell und sofort verständlich.', 'en' => 'Wide type, one glowing colour, everything in motion. Loud, fast and understood at once.'],
            'character' => 'bold',
            'fonts' => 'unbounded', 'palettes' => ['zitrone', 'koralle', 'limette', 'eis', 'signal'], 'scheme' => 'dark',
            'voice' => ['color'], 'mark' => 'rule', 'words' => true,
            'radius' => ['card' => '14px', 'media' => '14px', 'button' => '26px', 'field' => '12px'],
            'type' => [
                'display' => ['clamp(2.5rem, 6.3vw, 6.25rem)', '1.02', '-0.06em', 600, 'display'],
                'h2' => ['clamp(2rem, 4vw, 3.75rem)', '1.06', '-0.055em', 600, 'display'],
                'h3' => ['clamp(1.25rem, 1.7vw, 1.625rem)', '1.18', '-0.045em', 600, 'display'],
                'label' => ['0.875rem', '1.4', '0.1em', 700, 'body', 'uppercase'],
            ],
            'rhythm' => 'clamp(5rem, 9vw, 9rem)', 'content' => '92rem', 'btn2' => 'outline', 'card' => 'line',
            'layouts' => ['header' => ['stage'], 'hero' => ['glow', 'night'], 'pagehero' => ['glow'], 'services' => ['icons', 'rail', 'index'], 'statement' => ['large'], 'about' => ['split', 'overlap'], 'values' => ['columns', 'list'], 'process' => ['story', 'steps'], 'gallery' => ['strip', 'mosaic'], 'faq' => ['split'], 'cta' => ['glow'], 'contact' => ['split'], 'footer' => ['ghost'], 'quotes' => ['grid', 'single']],
            'home' => [['hero', 'paper'], ['band', 'brand'], ['services', 'paper'], ['call', 'paper'], ['process', 'paper'], ['about', 'soft'], ['faq', 'paper'], ['cta', 'paper']],
        ],
        'raster' => [
            'name' => ['de' => 'Raster', 'en' => 'Tiles'],
            'summary' => ['de' => 'Bilder und Farbflächen wie Kacheln, Kante an Kante. Breite Schrift, schwarze Schilder, kein Rand zu viel.', 'en' => 'Pictures and colour set edge to edge like tiles. Wide lettering, black labels, no margin wasted.'],
            'character' => 'clear',
            'fonts' => 'sora', 'palettes' => ['ultramarin', 'tinte', 'hellrot', 'petrol', 'tanne'], 'scheme' => 'light',
            'voice' => ['plain'], 'colours' => true, 'words' => false, 'history' => 'slab',
            'radius' => ['card' => '0px', 'media' => '0px', 'button' => '0px', 'field' => '0px'],
            'type' => [
                'display' => ['clamp(2.125rem, 3.7vw, 3.75rem)', '1.1', '-0.03em', 600, 'display'],
                'h2' => ['clamp(1.75rem, 2.8vw, 2.75rem)', '1.14', '-0.025em', 600, 'display'],
                'h3' => ['clamp(1.125rem, 1.3vw, 1.375rem)', '1.3', '-0.015em', 600, 'display'],
                'label' => ['0.875rem', '1.4', '0em', 600, 'body'],
            ],
            'rhythm' => 'clamp(4.5rem, 8vw, 8rem)', 'content' => '90rem', 'btn2' => 'outline', 'card' => 'fill',
            'layouts' => ['header' => ['middle'], 'hero' => ['tiles'], 'pagehero' => ['plain', 'image'], 'services' => ['tiles'], 'statement' => ['large'], 'about' => ['half'], 'values' => ['columns', 'list'], 'process' => ['steps', 'timeline'], 'history' => ['rows', 'reel'], 'gallery' => ['mosaic', 'strip'], 'faq' => ['split'], 'cta' => ['half'], 'contact' => ['split'], 'footer' => ['columns'], 'quotes' => ['grid', 'single']],
            'home' => [['hero', 'paper'], ['services', 'paper'], ['about', 'paper'], ['process', 'slab'], ['faq', 'paper'], ['cta', 'paper']],
        ],
        'glut' => [
            'name' => ['de' => 'Glut', 'en' => 'Embers'],
            'summary' => ['de' => 'Anthrazit und ein leuchtendes Farbband. Schrift mit Charakter, Bilder ragen über das Band hinaus.', 'en' => 'Charcoal and one glowing band of colour. Lettering with character, pictures lap over the band.'],
            'character' => 'bold',
            'fonts' => 'gloock', 'palettes' => ['glut', 'rubin', 'bernstein', 'koralle', 'kupfer'], 'scheme' => 'light',
            'voice' => ['plain'], 'colours' => true, 'words' => false, 'history' => 'slab', 'frame' => 'slab',
            'radius' => ['card' => '10px', 'media' => '12px', 'button' => '4px', 'field' => '4px'],
            'type' => [
                'display' => ['clamp(2.75rem, 5.6vw, 5.5rem)', '1.04', '-0.015em', 400, 'display'],
                'h2' => ['clamp(2.125rem, 3.8vw, 3.5rem)', '1.1', '-0.01em', 400, 'display'],
                'h3' => ['clamp(1.25rem, 1.6vw, 1.5rem)', '1.3', '0em', 400, 'display'],
                'label' => ['1rem', '1.4', '0em', 500, 'body'],
            ],
            'rhythm' => 'clamp(5rem, 9vw, 9rem)', 'content' => '80rem', 'btn2' => 'outline', 'card' => 'fill',
            'layouts' => ['header' => ['middle'], 'hero' => ['ghost'], 'pagehero' => ['image', 'plain'], 'services' => ['cards', 'rows'], 'statement' => ['picture', 'large'], 'about' => ['band'], 'values' => ['columns', 'panel'], 'process' => ['timeline', 'steps'], 'history' => ['line', 'reel'], 'gallery' => ['strip', 'mosaic'], 'faq' => ['center', 'split'], 'cta' => ['image', 'split'], 'contact' => ['split'], 'footer' => ['columns'], 'quotes' => ['single', 'grid']],
            'home' => [['hero', 'slab'], ['services', 'paper'], ['about', 'paper'], ['process', 'slab'], ['faq', 'paper'], ['cta', 'slab']],
        ],
        'feld' => [
            'name' => ['de' => 'Feld', 'en' => 'Field'],
            'summary' => ['de' => 'Ein lebendiges Feld aus Zeichen, das auf die Maus antwortet. Für alle, deren Arbeit im Kopf entsteht.', 'en' => 'A living field of characters that answers the pointer. For everyone whose work happens in the mind.'],
            'character' => 'bold',
            'fonts' => 'bricolage-ruhig', 'palettes' => ['koralle', 'limette', 'eis', 'flieder', 'bernstein'], 'scheme' => 'dark',
            'voice' => ['italic', 'Instrument Serif', 400], 'mark' => 'rule', 'words' => true, 'mono' => 'JetBrains Mono',
            'radius' => ['card' => '18px', 'media' => '18px', 'button' => '24px', 'field' => '12px'],
            'type' => [
                'display' => ['clamp(2.875rem, 6.8vw, 6.75rem)', '1', '-0.05em', 500, 'display'],
                'h2' => ['clamp(2.125rem, 4.5vw, 4.25rem)', '1.04', '-0.045em', 500, 'display'],
                'h3' => ['clamp(1.375rem, 1.9vw, 1.75rem)', '1.18', '-0.03em', 500, 'display'],
                'label' => ['0.75rem', '1.5', '0.12em', 500, 'mono', 'uppercase'],
            ],
            'rhythm' => 'clamp(5.5rem, 10vw, 10rem)', 'content' => '92rem', 'btn2' => 'outline', 'card' => 'line', 'btn' => 'ink',
            'layouts' => ['header' => ['stage'], 'hero' => ['field', 'glow'], 'pagehero' => ['glow'], 'services' => ['icons', 'index', 'rail'], 'statement' => ['large', 'aside'], 'about' => ['split', 'wide'], 'values' => ['list', 'columns'], 'process' => ['story', 'timeline'], 'gallery' => ['strip', 'pair'], 'faq' => ['split'], 'cta' => ['glow', 'type'], 'contact' => ['split'], 'footer' => ['ghost', 'columns'], 'quotes' => ['single', 'grid']],
            'home' => [['hero', 'paper'], ['statement', 'paper'], ['services', 'soft'], ['about', 'paper'], ['process', 'paper'], ['values', 'slab'], ['faq', 'paper'], ['cta', 'paper']],
        ],
        'klar' => [
            'name' => ['de' => 'Klar', 'en' => 'Clear'],
            'summary' => ['de' => 'Große Schrift, viel Weiß, ein starkes Bild. Zeitlos und für jede Branche richtig.', 'en' => 'Large type, plenty of white, one strong image. Timeless and right for any trade.'],
            'character' => 'generic',
            'fonts' => 'geist', 'palettes' => ['tinte', 'azur', 'petrol', 'marine'], 'scheme' => 'light',
            'voice' => ['muted'], 'mark' => null,
            'radius' => ['card' => '28px', 'media' => '32px', 'button' => '14px', 'field' => '12px'],
            'type' => [
                'display' => ['clamp(2.75rem, 6.6vw, 6.25rem)', '1.02', '-0.045em', 600, 'display'],
                'h2' => ['clamp(2.125rem, 4.4vw, 4rem)', '1.06', '-0.038em', 600, 'display'],
                'h3' => ['clamp(1.375rem, 1.9vw, 1.75rem)', '1.2', '-0.022em', 600, 'display'],
                'label' => ['1rem', '1.4', '-0.01em', 500, 'body'],
            ],
            'rhythm' => 'clamp(5rem, 10vw, 9.5rem)', 'content' => '78rem', 'btn2' => 'link', 'card' => 'fill',
            'layouts' => ['header' => ['bar'], 'hero' => ['stage', 'panel', 'split'], 'pagehero' => ['center', 'plain'], 'services' => ['bento', 'cards', 'rows'], 'statement' => ['large'], 'about' => ['split', 'wide'], 'values' => ['columns', 'panel'], 'process' => ['steps', 'timeline'], 'gallery' => ['mosaic', 'strip'], 'faq' => ['center', 'split'], 'cta' => ['center', 'image'], 'contact' => ['split'], 'footer' => ['columns', 'minimal'], 'quotes' => ['single', 'grid']],
            'home' => [['hero', 'paper'], ['statement', 'paper'], ['services', 'soft'], ['about', 'paper'], ['process', 'paper'], ['faq', 'soft'], ['cta', 'paper']],
        ],
        'redaktion' => [
            'name' => ['de' => 'Redaktion', 'en' => 'Editorial'],
            'summary' => ['de' => 'Wie ein gutes Magazin: feine Serifen, Haarlinien und ein asymmetrisches Raster.', 'en' => 'Like a good magazine: fine serifs, hairlines and an asymmetric grid.'],
            'character' => 'distinct',
            'fonts' => 'newsreader', 'palettes' => ['sand', 'tinte', 'pflaume', 'tanne'], 'scheme' => 'light',
            'voice' => ['italic', 'Newsreader', 400], 'mark' => 'rule',
            'radius' => ['card' => '0px', 'media' => '0px', 'button' => '0px', 'field' => '0px'],
            'type' => [
                'display' => ['clamp(3rem, 8vw, 8.25rem)', '1', '-0.035em', 400, 'display'],
                'h2' => ['clamp(2.25rem, 5vw, 4.75rem)', '1.04', '-0.025em', 400, 'display'],
                'h3' => ['clamp(1.5rem, 2.2vw, 2.125rem)', '1.18', '-0.012em', 400, 'display'],
                'label' => ['0.9375rem', '1.4', '0em', 500, 'body'],
            ],
            'rhythm' => 'clamp(5rem, 10vw, 10rem)', 'content' => '88rem', 'btn2' => 'link', 'card' => 'line',
            'layouts' => ['header' => ['center', 'bar'], 'hero' => ['editorial', 'type', 'portrait'], 'pagehero' => ['plain', 'image'], 'services' => ['index', 'menu', 'rows'], 'statement' => ['aside', 'large'], 'about' => ['wide', 'overlap'], 'values' => ['list', 'columns'], 'process' => ['timeline', 'steps'], 'gallery' => ['pair', 'mosaic'], 'faq' => ['split'], 'cta' => ['type', 'split'], 'contact' => ['split', 'stack'], 'footer' => ['wordmark', 'columns'], 'quotes' => ['single']],
            'home' => [['hero', 'paper'], ['services', 'paper'], ['about', 'paper'], ['statement', 'soft'], ['gallery', 'paper'], ['process', 'paper'], ['cta', 'slab']],
        ],
        'werk' => [
            'name' => ['de' => 'Werk', 'en' => 'Works'],
            'summary' => ['de' => 'Schweizer Raster, klare Kanten, sichtbare Ordnung. Für Handwerk, Technik und Industrie.', 'en' => 'Swiss grid, sharp edges, visible order. For trades, engineering and industry.'],
            'character' => 'distinct',
            'fonts' => 'schibsted', 'palettes' => ['signal', 'marine', 'tinte', 'tanne'], 'scheme' => 'light',
            'voice' => ['color'], 'mark' => 'rule',
            'radius' => ['card' => '0px', 'media' => '0px', 'button' => '0px', 'field' => '0px'],
            'type' => [
                'display' => ['clamp(2.75rem, 6.4vw, 6.5rem)', '1', '-0.04em', 700, 'display'],
                'h2' => ['clamp(2rem, 4.2vw, 4rem)', '1.04', '-0.034em', 700, 'display'],
                'h3' => ['clamp(1.25rem, 1.7vw, 1.625rem)', '1.2', '-0.018em', 700, 'display'],
                'label' => ['0.9375rem', '1.4', '0em', 600, 'body'],
            ],
            'rhythm' => 'clamp(4.5rem, 8vw, 8rem)', 'content' => '90rem', 'btn2' => 'outline', 'card' => 'line',
            'layouts' => ['header' => ['bar'], 'hero' => ['grid', 'duo', 'split'], 'pagehero' => ['plain', 'image'], 'services' => ['grid', 'index', 'cards'], 'statement' => ['aside', 'large'], 'about' => ['split', 'overlap'], 'values' => ['columns', 'list'], 'process' => ['steps', 'timeline'], 'gallery' => ['mosaic', 'pair'], 'faq' => ['split'], 'cta' => ['split', 'type'], 'contact' => ['split'], 'footer' => ['columns', 'wordmark'], 'quotes' => ['grid', 'single']],
            'home' => [['hero', 'paper'], ['services', 'paper'], ['about', 'soft'], ['process', 'slab'], ['gallery', 'paper'], ['faq', 'paper'], ['cta', 'brand']],
        ],
        'salon' => [
            'name' => ['de' => 'Salon', 'en' => 'Salon'],
            'summary' => ['de' => 'Warm und einladend, mit eleganter Schrift und ruhigen Bildern. Für Gastlichkeit und Genuss.', 'en' => 'Warm and inviting, with elegant type and quiet images. For hospitality and pleasure.'],
            'character' => 'distinct',
            'fonts' => 'cormorant', 'palettes' => ['ton', 'sand', 'rubin', 'salbei'], 'scheme' => 'light',
            'voice' => ['italic', 'Cormorant Garamond', 500], 'mark' => 'rule',
            'radius' => ['card' => '4px', 'media' => '4px', 'button' => '2px', 'field' => '2px'],
            'type' => [
                'display' => ['clamp(3.25rem, 7.6vw, 7.5rem)', '0.98', '-0.028em', 500, 'display'],
                'h2' => ['clamp(2.5rem, 5vw, 4.75rem)', '1.02', '-0.02em', 500, 'display'],
                'h3' => ['clamp(1.625rem, 2.2vw, 2.125rem)', '1.14', '-0.01em', 600, 'display'],
                'label' => ['1rem', '1.4', '0em', 500, 'body'],
            ],
            'rhythm' => 'clamp(5rem, 9.5vw, 9rem)', 'content' => '80rem', 'btn2' => 'link', 'card' => 'fill',
            'layouts' => ['header' => ['center', 'bar'], 'hero' => ['portrait', 'panel', 'cinema'], 'pagehero' => ['center', 'image'], 'services' => ['menu', 'cards', 'index'], 'statement' => ['large', 'aside'], 'about' => ['overlap', 'split'], 'values' => ['columns', 'list'], 'process' => ['timeline', 'steps'], 'gallery' => ['mosaic', 'strip', 'pair'], 'faq' => ['center', 'split'], 'cta' => ['image', 'center'], 'contact' => ['split', 'stack'], 'footer' => ['minimal', 'columns'], 'quotes' => ['single']],
            'home' => [['hero', 'paper'], ['statement', 'paper'], ['services', 'soft'], ['gallery', 'paper'], ['about', 'paper'], ['cta', 'slab']],
        ],
        'plakat' => [
            'name' => ['de' => 'Plakat', 'en' => 'Poster'],
            'summary' => ['de' => 'Eine Farbe, eine Ansage. Riesige Schrift auf ganzer Fläche, die man nicht vergisst.', 'en' => 'One colour, one statement. Giant type across the whole surface that stays in mind.'],
            'character' => 'bold',
            'fonts' => 'bricolage', 'palettes' => ['signal', 'flieder', 'tanne', 'rose'], 'scheme' => 'light',
            'voice' => ['outline'], 'mark' => null,
            'radius' => ['card' => '0px', 'media' => '0px', 'button' => '0px', 'field' => '0px'],
            'type' => [
                'display' => ['clamp(3.25rem, 11vw, 11.5rem)', '0.92', '-0.06em', 800, 'display'],
                'h2' => ['clamp(2.5rem, 6.6vw, 6.75rem)', '0.96', '-0.05em', 800, 'display'],
                'h3' => ['clamp(1.5rem, 2.6vw, 2.5rem)', '1.08', '-0.03em', 700, 'display'],
                'label' => ['1.0625rem', '1.35', '-0.01em', 600, 'body'],
            ],
            'rhythm' => 'clamp(5rem, 9vw, 9.5rem)', 'content' => '96rem', 'btn2' => 'outline', 'card' => 'fill',
            'layouts' => ['header' => ['bar'], 'hero' => ['poster', 'type', 'duo'], 'pagehero' => ['plain', 'image'], 'services' => ['index', 'grid', 'bento'], 'statement' => ['large'], 'about' => ['wide', 'split'], 'values' => ['panel', 'list'], 'process' => ['timeline', 'steps'], 'gallery' => ['strip', 'pair'], 'faq' => ['split'], 'cta' => ['type', 'split'], 'contact' => ['stack', 'split'], 'footer' => ['wordmark'], 'quotes' => ['single']],
            'home' => [['hero', 'brand'], ['services', 'paper'], ['about', 'paper'], ['values', 'slab'], ['gallery', 'paper'], ['cta', 'brand']],
        ],
        'ruhe' => [
            'name' => ['de' => 'Ruhe', 'en' => 'Calm'],
            'summary' => ['de' => 'Weiche Formen, sanfte Flächen und Luft zum Atmen. Für alles, was mit Menschen zu tun hat.', 'en' => 'Soft shapes, gentle surfaces and room to breathe. For everything to do with people.'],
            'character' => 'distinct',
            'fonts' => 'fraunces', 'palettes' => ['salbei', 'petrol', 'rose', 'sand'], 'scheme' => 'light',
            'voice' => ['italic', 'Fraunces', 400], 'mark' => 'plain',
            'radius' => ['card' => '32px', 'media' => '44px', 'button' => '18px', 'field' => '16px'],
            'type' => [
                'display' => ['clamp(2.75rem, 5.8vw, 5.5rem)', '1.05', '-0.032em', 400, 'display'],
                'h2' => ['clamp(2.125rem, 4vw, 3.625rem)', '1.1', '-0.026em', 400, 'display'],
                'h3' => ['clamp(1.375rem, 1.9vw, 1.75rem)', '1.24', '-0.014em', 500, 'display'],
                'label' => ['1rem', '1.4', '0em', 600, 'body'],
            ],
            'rhythm' => 'clamp(5rem, 9vw, 8.5rem)', 'content' => '78rem', 'btn2' => 'link', 'card' => 'fill',
            'layouts' => ['header' => ['bar', 'center'], 'hero' => ['panel', 'split', 'portrait'], 'pagehero' => ['center', 'image'], 'services' => ['cards', 'bento', 'menu'], 'statement' => ['large', 'aside'], 'about' => ['split', 'overlap'], 'values' => ['panel', 'columns'], 'process' => ['timeline', 'steps'], 'gallery' => ['pair', 'mosaic'], 'faq' => ['center', 'split'], 'cta' => ['split', 'center'], 'contact' => ['split'], 'footer' => ['columns', 'minimal'], 'quotes' => ['single', 'grid']],
            'home' => [['hero', 'paper'], ['services', 'paper'], ['about', 'paper'], ['values', 'soft'], ['process', 'paper'], ['faq', 'soft'], ['cta', 'paper']],
        ],
        'produkt' => [
            'name' => ['de' => 'Produkt', 'en' => 'Product'],
            'summary' => ['de' => 'Präzise und modern, wie ein gutes Werkzeug. Für Software, Beratung und Dienstleistung.', 'en' => 'Precise and modern, like a good tool. For software, consulting and services.'],
            'character' => 'generic',
            'fonts' => 'onest', 'palettes' => ['nacht', 'azur', 'flieder', 'petrol'], 'scheme' => 'light',
            'voice' => ['color'], 'mark' => 'plain',
            'radius' => ['card' => '16px', 'media' => '20px', 'button' => '10px', 'field' => '10px'],
            'type' => [
                'display' => ['clamp(2.625rem, 5.6vw, 5.25rem)', '1.04', '-0.04em', 600, 'display'],
                'h2' => ['clamp(2rem, 3.8vw, 3.375rem)', '1.1', '-0.032em', 600, 'display'],
                'h3' => ['clamp(1.25rem, 1.6vw, 1.5rem)', '1.25', '-0.018em', 600, 'display'],
                'label' => ['0.9375rem', '1.4', '0em', 600, 'body'],
            ],
            'rhythm' => 'clamp(4.5rem, 8.5vw, 8rem)', 'content' => '80rem', 'btn2' => 'outline', 'card' => 'line',
            'layouts' => ['header' => ['bar'], 'hero' => ['duo', 'split', 'stage'], 'pagehero' => ['plain', 'center'], 'services' => ['bento', 'grid', 'rows'], 'statement' => ['large', 'aside'], 'about' => ['split', 'wide'], 'values' => ['columns', 'panel'], 'process' => ['steps', 'timeline'], 'gallery' => ['pair', 'mosaic'], 'faq' => ['split', 'center'], 'cta' => ['split', 'center'], 'contact' => ['split'], 'footer' => ['columns'], 'quotes' => ['grid', 'single']],
            'home' => [['hero', 'paper'], ['services', 'paper'], ['about', 'soft'], ['values', 'paper'], ['process', 'paper'], ['faq', 'paper'], ['cta', 'slab']],
        ],
    ];

    /** heading, body: catalogue families; `tight`: 0 keeps the look's tracking, else a factor for faces that need air. */
    private const FONTS = [
        'geist' => ['Geist', 'Geist', 'de' => 'Klar und präzise', 'en' => 'Clear and precise'],
        'inter' => ['Inter', 'Inter', 'de' => 'Neutral und vertraut', 'en' => 'Neutral and familiar'],
        'onest' => ['Onest', 'Onest', 'de' => 'Modern und freundlich', 'en' => 'Modern and friendly'],
        'hanken' => ['Hanken Grotesk', 'Hanken Grotesk', 'de' => 'Ruhig und sachlich', 'en' => 'Calm and factual'],
        'schibsted' => ['Schibsted Grotesk', 'Hanken Grotesk', 'de' => 'Kräftig und direkt', 'en' => 'Strong and direct'],
        'manrope' => ['Manrope', 'Manrope', 'de' => 'Weich und technisch', 'en' => 'Soft and technical'],
        'space' => ['Space Grotesk', 'Inter', 'de' => 'Eigenwillig und technisch', 'en' => 'Quirky and technical'],
        'bricolage' => ['Bricolage Grotesque', 'Instrument Sans', 'de' => 'Laut und charaktervoll', 'en' => 'Loud and full of character'],
        'unbounded' => ['Unbounded', 'Barlow', 'de' => 'Breit und modern', 'en' => 'Wide and modern'],
        'gloock' => ['Gloock', 'Karla', 'de' => 'Dunkel und edel', 'en' => 'Dark and refined'],
        'bricolage-ruhig' => ['Bricolage Grotesque', 'Onest', 'de' => 'Eigenständig und klar', 'en' => 'Distinctive and clear'],
        'montserrat' => ['Montserrat', 'Barlow', 'de' => 'Geometrisch und stark', 'en' => 'Geometric and strong'],
        'garamond' => ['EB Garamond', 'EB Garamond', 'de' => 'Wie im guten Buch', 'en' => 'Like a good book'],
        'montserrat-inter' => ['Montserrat', 'Inter', 'de' => 'Rund und fröhlich', 'en' => 'Round and cheerful'],
        'figtree' => ['Figtree', 'Figtree', 'de' => 'Offen und einladend', 'en' => 'Open and inviting'],
        'lexend' => ['Lexend', 'Lexend', 'de' => 'Leicht und geometrisch', 'en' => 'Light and geometric'],
        'sora' => ['Sora', 'Sora', 'de' => 'Breit und modern', 'en' => 'Wide and modern'],
        'source' => ['Source Sans 3', 'Source Sans 3', 'de' => 'Schlank und klar', 'en' => 'Slim and clear'],
        'syne' => ['Syne', 'Instrument Sans', 'de' => 'Breit und künstlerisch', 'en' => 'Wide and artistic'],
        'newsreader' => ['Newsreader', 'Instrument Sans', 'de' => 'Literarisch und fein', 'en' => 'Literary and fine'],
        'instrument' => ['Instrument Serif', 'Instrument Sans', 'de' => 'Schmal und elegant', 'en' => 'Narrow and elegant'],
        'cormorant' => ['Cormorant Garamond', 'Figtree', 'de' => 'Klassisch und festlich', 'en' => 'Classic and festive'],
        'playfair' => ['Playfair Display', 'Figtree', 'de' => 'Kontrastreich und edel', 'en' => 'High contrast and refined'],
        'fraunces' => ['Fraunces', 'Figtree', 'de' => 'Warm und persönlich', 'en' => 'Warm and personal'],
        'lora' => ['Lora', 'Work Sans', 'de' => 'Vertrauensvoll und lesbar', 'en' => 'Trustworthy and readable'],
        'young' => ['Young Serif', 'Figtree', 'de' => 'Handfest und herzlich', 'en' => 'Solid and hearty'],
    ];

    /** A palette is a specification the palette generator derives every role from. */
    private const PALETTES = [
        'zitrone' => ['de' => 'Zitrone', 'en' => 'Lemon', 'spec' => ['primary' => '#f0e02a', 'neutral_chroma' => 0.006, 'neutral_hue' => 95, 'slab' => '#12120c']],
        'bernstein' => ['de' => 'Bernstein', 'en' => 'Amber', 'spec' => ['primary' => '#eda033', 'neutral_chroma' => 0.01, 'neutral_hue' => 70, 'paper' => 0.98, 'slab' => '#1c130a']],
        'koralle' => ['de' => 'Koralle', 'en' => 'Coral', 'spec' => ['primary' => '#ff6536', 'neutral_chroma' => 0.006, 'neutral_hue' => 45, 'slab' => '#17100d']],
        'limette' => ['de' => 'Limette', 'en' => 'Lime', 'spec' => ['primary' => '#b5e83c', 'neutral_chroma' => 0.006, 'neutral_hue' => 125, 'slab' => '#10140c']],
        'eis' => ['de' => 'Eis', 'en' => 'Ice', 'spec' => ['primary' => '#7cc4ff', 'neutral_chroma' => 0.006, 'neutral_hue' => 245, 'slab' => '#0b1118']],
        'hellrot' => ['de' => 'Signalrot', 'en' => 'Signal red', 'spec' => ['primary' => '#dd0a22', 'neutral_chroma' => 0.001, 'neutral_hue' => 20, 'slab' => '#1b1a1a']],
        'ultramarin' => ['de' => 'Ultramarin', 'en' => 'Ultramarine', 'spec' => ['primary' => '#1405a8', 'neutral_chroma' => 0.001, 'neutral_hue' => 270, 'slab' => '#000000']],
        'glut' => ['de' => 'Glut', 'en' => 'Embers', 'spec' => ['primary' => '#e84e0f', 'neutral_chroma' => 0.002, 'neutral_hue' => 45, 'slab' => '#1f1d1c']],
        'orange' => ['de' => 'Orange', 'en' => 'Orange', 'spec' => ['primary' => '#ff5c00', 'neutral_chroma' => 0.001, 'neutral_hue' => 45, 'slab' => '#111111']],
        'mate' => ['de' => 'Königsblau und Honig', 'en' => 'Royal blue and honey', 'spec' => ['primary' => '#17347f', 'neutral_chroma' => 0.01, 'neutral_hue' => 80, 'slab' => '#0c1f56'], 'ink' => '#17347f', 'tint' => '#e3d3b4', 'second' => '#f0b03e'],
        'paprika' => ['de' => 'Paprika und Creme', 'en' => 'Paprika and cream', 'spec' => ['primary' => '#b3261e', 'neutral_chroma' => 0.012, 'neutral_hue' => 80, 'slab' => '#4a120e'], 'ink' => '#7a1d16', 'tint' => '#ead6b0', 'second' => '#f3d9a4'],
        'pistazie' => ['de' => 'Tannengrün und Pistazie', 'en' => 'Fir green and pistachio', 'spec' => ['primary' => '#14513a', 'neutral_chroma' => 0.008, 'neutral_hue' => 120, 'slab' => '#0c3224'], 'ink' => '#14513a', 'tint' => '#cfdcae', 'second' => '#c4dc84'],
        'beere' => ['de' => 'Beere und Rosé', 'en' => 'Berry and rosé', 'spec' => ['primary' => '#8a1747', 'neutral_chroma' => 0.008, 'neutral_hue' => 20, 'slab' => '#4b0c27'], 'ink' => '#6d1239', 'tint' => '#f0cfd0', 'second' => '#f7b9bd'],
        'himmel' => ['de' => 'Nachtblau und Himmel', 'en' => 'Night blue and sky', 'spec' => ['primary' => '#123a6b', 'neutral_chroma' => 0.006, 'neutral_hue' => 240, 'slab' => '#0b2444'], 'ink' => '#123a6b', 'tint' => '#c4dceb', 'second' => '#9fd3ee'],
        'messing' => ['de' => 'Messing', 'en' => 'Brass', 'spec' => ['primary' => '#c9a477', 'neutral_chroma' => 0.003, 'neutral_hue' => 75, 'slab' => '#2b2a29']],
        'weizen' => ['de' => 'Weizen', 'en' => 'Wheat', 'spec' => ['primary' => '#c8322b', 'neutral_chroma' => 0.018, 'neutral_hue' => 82, 'paper' => 0.965, 'slab' => '#3b2a24'], 'ink' => '#5a3f36', 'tint' => '#ddcaa8'],
        'moos' => ['de' => 'Moos', 'en' => 'Moss', 'spec' => ['primary' => '#55692f', 'neutral_chroma' => 0.018, 'neutral_hue' => 95, 'paper' => 0.965, 'slab' => '#2a2f1c'], 'ink' => '#3f4630', 'tint' => '#d3cda8'],
        'tinte' => ['de' => 'Tinte', 'en' => 'Ink', 'spec' => ['primary' => '#16181d', 'neutral_chroma' => 0.002, 'neutral_hue' => 260, 'slab' => '#0d0e11']],
        'azur' => ['de' => 'Azur', 'en' => 'Azure', 'spec' => ['primary' => '#0066dc', 'neutral_chroma' => 0.004, 'neutral_hue' => 255, 'slab' => '#0b1a30']],
        'nacht' => ['de' => 'Nachtblau', 'en' => 'Midnight', 'spec' => ['primary' => '#3a4fe0', 'neutral_chroma' => 0.006, 'neutral_hue' => 275, 'slab' => '#0c0f24']],
        'marine' => ['de' => 'Marine', 'en' => 'Navy', 'spec' => ['primary' => '#1d3f78', 'neutral_chroma' => 0.005, 'neutral_hue' => 258, 'paper' => 0.985, 'slab' => '#0e1c36']],
        'petrol' => ['de' => 'Petrol', 'en' => 'Petrol', 'spec' => ['primary' => '#0b5f69', 'neutral_chroma' => 0.006, 'neutral_hue' => 205, 'paper' => 0.985, 'slab' => '#08282d']],
        'tanne' => ['de' => 'Tanne', 'en' => 'Fir', 'spec' => ['primary' => '#1f5b43', 'neutral_chroma' => 0.007, 'neutral_hue' => 130, 'paper' => 0.98, 'slab' => '#10261d']],
        'salbei' => ['de' => 'Salbei', 'en' => 'Sage', 'spec' => ['primary' => '#4a6a4f', 'neutral_chroma' => 0.01, 'neutral_hue' => 115, 'paper' => 0.975, 'slab' => '#1f2b22']],
        'sand' => ['de' => 'Sand', 'en' => 'Sand', 'spec' => ['primary' => '#745534', 'neutral_chroma' => 0.013, 'neutral_hue' => 78, 'paper' => 0.968, 'slab' => '#241d15']],
        'ton' => ['de' => 'Ton', 'en' => 'Clay', 'spec' => ['primary' => '#a84a26', 'neutral_chroma' => 0.014, 'neutral_hue' => 62, 'paper' => 0.97, 'slab' => '#2a1a12']],
        'kupfer' => ['de' => 'Kupfer', 'en' => 'Copper', 'spec' => ['primary' => '#b8652f', 'neutral_chroma' => 0.005, 'neutral_hue' => 60, 'slab' => '#17120e']],
        'signal' => ['de' => 'Signal', 'en' => 'Signal', 'spec' => ['primary' => '#d9420b', 'neutral_chroma' => 0.004, 'neutral_hue' => 50, 'slab' => '#16110f']],
        'rubin' => ['de' => 'Rubin', 'en' => 'Ruby', 'spec' => ['primary' => '#98202f', 'neutral_chroma' => 0.008, 'neutral_hue' => 40, 'paper' => 0.978, 'slab' => '#250d10']],
        'rose' => ['de' => 'Rosé', 'en' => 'Rosé', 'spec' => ['primary' => '#a8486a', 'neutral_chroma' => 0.009, 'neutral_hue' => 15, 'paper' => 0.98, 'slab' => '#2b1520']],
        'pflaume' => ['de' => 'Pflaume', 'en' => 'Plum', 'spec' => ['primary' => '#622a56', 'neutral_chroma' => 0.008, 'neutral_hue' => 335, 'paper' => 0.98, 'slab' => '#22101e']],
        'flieder' => ['de' => 'Flieder', 'en' => 'Lilac', 'spec' => ['primary' => '#5b48c8', 'neutral_chroma' => 0.007, 'neutral_hue' => 290, 'slab' => '#17122f']],
        'beton' => ['de' => 'Beton', 'en' => 'Concrete', 'spec' => ['primary' => '#44505b', 'neutral_chroma' => 0.004, 'neutral_hue' => 240, 'paper' => 0.985, 'slab' => '#14181c']],
    ];

    /** @return list<string> */
    public static function ids(): array
    {
        return array_keys(self::LOOKS);
    }

    /** @return array<string, mixed> */
    public static function get(string $id): array
    {
        return ['id' => isset(self::LOOKS[$id]) ? $id : 'klar'] + (self::LOOKS[$id] ?? self::LOOKS['klar']);
    }

    /** @return array<string, array<int|string, string>> */
    public static function fonts(): array
    {
        return self::FONTS;
    }

    /** @return array<string, array{de: string, en: string, spec: array<string, mixed>}> */
    public static function palettes(): array
    {
        return self::PALETTES;
    }

    /**
     * The `~name` classes of one section: what its tone colours and what the
     * look shapes. Only utilities of the theme's own tokens, so Theme Studio
     * can retune every one of them later.
     *
     * @param array<string, mixed> $look
     * @return array<string, string>
     */
    public static function classes(array $look, string $tone, bool $dark = false): array
    {
        $tones = [
            'paper' => ['bg' => 'bg-background', 'fg' => 'text-foreground', 'mut' => 'text-muted-foreground', 'line' => 'border-border', 'fill' => 'bg-surface', 'acc' => 'text-primary-text', 'ring' => 'outline-ring',
                'btnc' => 'bg-primary text-primary-foreground hover:bg-primary-hover', 'strong' => 'border-line-strong', 'inv' => 'bg-foreground text-background'],
            'soft' => ['bg' => 'bg-surface', 'fg' => 'text-foreground', 'mut' => 'text-muted-foreground', 'line' => 'border-line-strong', 'fill' => 'bg-background', 'acc' => 'text-primary-text', 'ring' => 'outline-ring',
                'btnc' => 'bg-primary text-primary-foreground hover:bg-primary-hover', 'strong' => 'border-line-strong', 'inv' => 'bg-foreground text-background'],
            'slab' => ['bg' => 'bg-slab', 'fg' => 'text-slab-foreground', 'mut' => 'text-slab-muted', 'line' => 'border-slab-line', 'fill' => 'bg-slab-surface', 'acc' => 'text-slab-accent', 'ring' => 'outline-slab-foreground',
                'btnc' => 'bg-slab-foreground text-slab hover:bg-slab-foreground/85', 'strong' => 'border-slab-foreground/40', 'inv' => 'bg-slab-foreground text-slab'],
            'brand' => ['bg' => 'bg-primary-surface', 'fg' => 'text-primary-foreground', 'mut' => 'text-primary-muted', 'line' => 'border-primary-foreground/30', 'fill' => 'bg-primary-foreground/10', 'acc' => 'text-primary-foreground', 'ring' => 'outline-primary-foreground',
                'btnc' => 'bg-primary-foreground text-primary-surface hover:bg-primary-foreground/85', 'strong' => 'border-primary-foreground/60', 'inv' => 'bg-primary-foreground text-primary-surface'],
        ];
        $c = $tones[$tone] ?? $tones['paper'];
        if (($look['btn'] ?? '') === 'ink' && $tone !== 'brand') {
            // The brand's colour stays with the light and the accents; the button is the brightest thing on the page.
            $c['btnc'] = $tone === 'slab' ? $tones['slab']['btnc'] : 'bg-foreground text-background hover:bg-foreground/85';
        }
        // A picture at night carries the page's own colours on a dark website and the slab's on a light one.
        [$ground, $ink] = $dark ? ['background', 'foreground'] : ['slab', 'slab-foreground'];
        $under = ['paper' => 'background', 'soft' => 'surface', 'slab' => 'slab', 'brand' => 'primary-surface'][$tone] ?? 'background';
        $focus = 'focus-visible:outline-2 focus-visible:outline-offset-4 ' . $c['ring'];
        $button = 'inline-flex min-h-12 items-center justify-center gap-2 rounded-button px-6 py-3 nc-text-button text-center transition-colors duration-200 ' . $focus;
        $link = 'inline-flex min-h-12 items-center gap-2 nc-text-button underline decoration-1 underline-offset-[0.35em] decoration-current/30 transition-colors duration-200 hover:decoration-current ' . $focus;

        $on = 'focus-visible:outline-2 focus-visible:outline-offset-4 outline-' . $ink;
        $sign = $tone === 'brand' ? 'bg-primary-foreground text-primary-surface' : 'bg-primary text-primary-foreground';
        $voice = match ($look['voice'][0] ?? '') {
            'italic' => 'font-voice italic tracking-[-0.018em] ' . (($look['voice'][2] ?? 400) === 400 ? 'font-normal ' : 'font-medium ') . $c['acc'],
            'color' => $c['acc'],
            'muted' => $c['mut'],
            'strong' => 'font-semibold ' . $c['acc'],
            'bar' => 'mt-[0.1em] w-fit max-w-full px-[0.24em] ' . $sign,
            default => '',
        };

        $side = ($look['mark'] ?? null) === 'side';
        $rule = $side ? ' lg:absolute lg:left-7 lg:top-1 lg:flex lg:w-0 lg:origin-top-left lg:-rotate-90 lg:justify-end lg:whitespace-nowrap' : (($look['mark'] ?? null) === 'rule' ? ' flex items-center gap-4 before:block before:h-0.5 before:w-8 before:shrink-0 before:bg-current before:content-[_]' : '');

        return $c + [
            'voice' => $voice,
            'mark-brand' => 'nc-text-label text-primary-foreground' . $rule,
            'mark' => 'nc-text-label ' . ($side ? $c['mut'] : $c['acc']) . $rule,
            'cardbg' => $tone === 'slab' || $tone === 'brand' ? $c['inv'] : ($dark ? 'bg-surface-2 text-foreground' : 'bg-background text-foreground'),
            'second' => 'bg-second text-second-ink',
            'sign2' => 'bg-slab text-slab-foreground',
            // Ornament drawn with nothing but two diagonals: a row of teeth, and a zigzag line on the page's ground.
            'teeth' => 'bg-primary bg-[linear-gradient(135deg,var(--nc-color-second)_25%,transparent_25.5%),linear-gradient(225deg,var(--nc-color-second)_25%,transparent_25.5%)] bg-[length:16px_24px] bg-repeat-x',
            'zigzag' => 'bg-background bg-[linear-gradient(45deg,var(--nc-color-primary)_25%,transparent_25.5%),linear-gradient(315deg,var(--nc-color-primary)_25%,transparent_25.5%)] bg-[length:48px_48px] bg-bottom bg-repeat-x',
            'sign' => $c['inv'] . ' shadow-[6px_6px_0_var(--nc-color-primary)]',
            'board' => $dark ? 'bg-background text-foreground' : 'bg-slab text-slab-foreground',
            'veil-edge' => 'bg-[linear-gradient(to_top,var(--nc-color-' . $under . '),transparent_46%),linear-gradient(to_bottom,var(--nc-color-shade),transparent_30%)]',
            'glass' => $under === 'slab' ? 'bg-slab/95 backdrop-blur-xl' : ($under === 'background' ? 'bg-background/95 backdrop-blur-xl' : 'bg-' . $under . '/95 backdrop-blur-xl'),
            'track' => ['paper' => 'bg-line-strong', 'soft' => 'bg-line-strong', 'slab' => 'bg-slab-line', 'brand' => 'bg-primary-foreground/30'][$tone] ?? 'bg-line-strong',
            'bar' => ['paper' => 'bg-primary', 'soft' => 'bg-primary', 'slab' => 'bg-slab-accent', 'brand' => 'bg-primary-foreground'][$tone] ?? 'bg-primary',
            'dot' => ['paper' => 'bg-primary border-primary', 'soft' => 'bg-primary border-primary', 'slab' => 'bg-slab-accent border-slab-accent', 'brand' => 'bg-primary-foreground border-primary-foreground'][$tone] ?? 'bg-primary',
            'glow' => 'bg-[radial-gradient(62%_58%_at_10%_108%,var(--nc-color-glow-strong),transparent),radial-gradient(56%_52%_at_94%_106%,var(--nc-color-glow-soft),transparent)]',
            'glow-right' => 'bg-[radial-gradient(46%_62%_at_92%_82%,var(--nc-color-glow-soft),transparent),radial-gradient(34%_40%_at_100%_6%,var(--nc-color-glow-soft),transparent)]',
            'veil' => 'bg-[linear-gradient(to_top,var(--nc-color-' . $ground . ')_4%,var(--nc-color-shade)_62%,var(--nc-color-shade-soft)_92%,var(--nc-color-shade-half))] lg:bg-[linear-gradient(to_top,var(--nc-color-' . $ground . ')_2%,var(--nc-color-shade)_32%,var(--nc-color-shade-soft)_68%,var(--nc-color-shade-half))]',
            'veil-side' => 'bg-[linear-gradient(to_top,var(--nc-color-' . $ground . ')_4%,var(--nc-color-shade)_62%,var(--nc-color-shade-soft)_92%,var(--nc-color-shade-half))] lg:bg-[linear-gradient(to_right,var(--nc-color-' . $ground . ')_1%,var(--nc-color-shade-half)_34%,transparent_72%),linear-gradient(to_top,var(--nc-color-' . $ground . '),transparent_36%)]',
            'onsurface' => 'bg-' . $ground . ' text-' . $ink,
            'online' => 'border-' . $ink . '/25',
            'onbtn' => 'inline-flex min-h-12 items-center justify-center rounded-button px-6 py-3 nc-text-button transition-colors duration-200 bg-' . $ink . ' text-' . $ground . ' hover:bg-' . $ink . '/85 ' . $on,
            'onbtn2' => 'inline-flex min-h-12 items-center justify-center rounded-button border border-' . $ink . '/50 px-6 py-3 nc-text-button transition-colors duration-200 hover:border-' . $ink . ' ' . $on,
            'surface' => $c['bg'] . ' ' . $c['fg'],
            'wrap' => 'mx-auto w-full max-w-[var(--nc-sizing-content)] px-5 sm:px-8 ' . ($side ? 'relative lg:pl-28 lg:pr-12' : 'lg:px-12'),
            'y' => 'py-[var(--nc-rhythm-section)]',
            'display' => 'nc-text-display break-words text-balance',
            'h2' => 'nc-text-h2 hyphens-auto break-words text-balance',
            'title' => 'nc-text-title hyphens-auto break-words text-balance',
            'h3' => 'nc-text-h3 hyphens-auto break-words',
            'lead' => 'nc-text-lead text-pretty',
            'body' => 'nc-text-body text-pretty',
            'small' => 'nc-text-small',
            'label' => 'nc-text-label ' . $c['acc'],
            'btn' => $button . ' ' . $c['btnc'],
            'btn2' => $look['btn2'] === 'arrow' ? $button . ' gap-3 border border-current ' . $c['acc'] : ($look['btn2'] === 'link' ? $link . ' ' . $c['fg'] : $button . ' border ' . $c['strong'] . ' ' . $c['fg'] . ' hover:border-current'),
            'link' => $link,
            'focus' => $focus,
            'card' => $look['card'] === 'line' ? 'rounded-card border ' . $c['line'] : 'rounded-card ' . $c['fill'],
            'media' => 'relative overflow-hidden rounded-media ' . $c['fill'],
            'cover' => 'absolute inset-0 size-full object-cover',
        ];
    }
}
