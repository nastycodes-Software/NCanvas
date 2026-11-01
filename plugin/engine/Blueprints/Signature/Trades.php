<?php

declare(strict_types=1);

namespace NCanvas\Engine\Blueprints\Signature;

use NCanvas\Engine\Blueprints\Content\Catalog;

/**
 * What a trade brings to its website: finished wording and the pictures that
 * belong to it (`Copy/trades/<industry>.php`), plus the looks and palettes that
 * suit it.
 */
final class Trades
{
    /** The looks that suit an industry, best first. */
    private const LOOKS = [
        'engineering' => ['takt', 'werk', 'glanz', 'schau', 'raster', 'kapitel', 'buehne', 'feld', 'klar'],
        'architecture' => ['buehne', 'redaktion', 'raster', 'glanz', 'schau', 'kapitel', 'klar', 'werk'],
        'trades' => ['takt', 'marker', 'schau', 'glanz', 'raster', 'glut', 'buehne', 'werk', 'klar', 'plakat'],
        'legal' => ['buehne', 'redaktion', 'glanz', 'schau', 'kapitel', 'klar', 'ruhe'],
        'finance' => ['feld', 'klar', 'glanz', 'schau', 'kapitel', 'redaktion', 'produkt', 'ruhe'],
        'consulting' => ['feld', 'klar', 'glanz', 'schau', 'kapitel', 'redaktion', 'buehne', 'produkt'],
        'health' => ['ruhe', 'klar', 'glanz', 'schau', 'kapitel', 'salon', 'buehne'],
        'wellness' => ['buehne', 'salon', 'glanz', 'schau', 'kapitel', 'ruhe', 'redaktion'],
        'hospitality' => ['buehne', 'hof', 'glut', 'etikett', 'schau', 'salon', 'plakat', 'redaktion', 'takt'],
        'software' => ['feld', 'takt', 'glanz', 'schau', 'kapitel', 'raster', 'produkt', 'klar'],
        'creative' => ['plakat', 'marker', 'kapitel', 'etikett', 'raster', 'feld', 'redaktion', 'buehne', 'takt'],
        'retail' => ['salon', 'hof', 'schau', 'raster', 'glut', 'etikett', 'buehne', 'plakat', 'klar', 'redaktion'],
        'industry' => ['takt', 'marker', 'glanz', 'schau', 'raster', 'werk', 'feld', 'buehne', 'produkt'],
        'real-estate' => ['buehne', 'klar', 'raster', 'schau', 'glanz', 'kapitel', 'redaktion', 'ruhe'],
        'education' => ['ruhe', 'plakat', 'glanz', 'schau', 'kapitel', 'takt', 'klar', 'produkt'],
        'nonprofit' => ['takt', 'hof', 'etikett', 'plakat', 'glut', 'ruhe', 'klar'],
        'agriculture' => ['hof', 'schau', 'glanz', 'etikett', 'buehne', 'takt', 'raster', 'ruhe', 'klar'],
        'animals' => ['ruhe', 'hof', 'schau', 'etikett', 'glanz', 'salon', 'klar', 'plakat'],
        'events' => ['buehne', 'plakat', 'glut', 'salon', 'schau', 'etikett', 'marker', 'redaktion'],
        'mobility' => ['takt', 'marker', 'schau', 'glanz', 'raster', 'glut', 'werk', 'klar'],
        'leisure' => ['buehne', 'schau', 'plakat', 'glut', 'etikett', 'glanz', 'hof', 'takt', 'raster'],
        'services' => ['klar', 'takt', 'glanz', 'schau', 'ruhe', 'raster', 'marker', 'kapitel'],
        'culture' => ['plakat', 'redaktion', 'buehne', 'etikett', 'raster', 'kapitel', 'marker', 'salon'],
        'public' => ['klar', 'schau', 'glanz', 'takt', 'ruhe', 'raster', 'kapitel', 'hof'],
        'other' => ['buehne', 'klar', 'schau', 'glanz', 'kapitel', 'raster', 'etikett', 'glut', 'marker', 'hof', 'takt', 'werk', 'redaktion'],
    ];

    /** Palettes an industry leans to; the look's own come after them. */
    private const PALETTES = [
        'engineering' => ['marine', 'signal', 'petrol'], 'architecture' => ['tinte', 'sand', 'beton'],
        'trades' => ['signal', 'tanne', 'marine'], 'legal' => ['marine', 'pflaume', 'tinte'],
        'finance' => ['marine', 'tanne', 'petrol'], 'consulting' => ['tinte', 'marine', 'petrol'],
        'health' => ['petrol', 'salbei', 'azur'], 'wellness' => ['salbei', 'rose', 'sand'],
        'hospitality' => ['ton', 'rubin', 'tanne'], 'software' => ['nacht', 'azur', 'flieder'],
        'creative' => ['tinte', 'signal', 'flieder'], 'retail' => ['ton', 'tanne', 'rose'],
        'industry' => ['marine', 'signal', 'beton'], 'real-estate' => ['tinte', 'tanne', 'marine'],
        'education' => ['azur', 'tanne', 'flieder'], 'nonprofit' => ['tanne', 'signal', 'azur'],
        'agriculture' => ['moos', 'tanne', 'weizen'], 'animals' => ['tanne', 'salbei', 'ton'], 'events' => ['pflaume', 'ton', 'flieder'], 'mobility' => ['marine', 'signal', 'azur'],
        'leisure' => ['azur', 'tanne', 'signal'], 'services' => ['marine', 'petrol', 'himmel'], 'culture' => ['tinte', 'pflaume', 'rubin'], 'public' => ['marine', 'tanne', 'petrol'], 'other' => [],
    ];

    /**
     * Trades whose day looks different from their industry's: the entry of the
     * industries' copy they speak from instead.
     */
    private const PROFILES = [
        'trades.tailor' => '~workshop', 'trades.shoemaker' => '~workshop', 'trades.goldsmith' => '~workshop', 'trades.watchmaker' => '~workshop', 'trades.bodyshop' => '~workshop', 'trades.garage' => '~workshop',
        'trades.upholstery' => '~workshop', 'trades.signs' => '*', 'software.computer-repair' => '~workshop', 'mobility.car-care' => '~workshop', 'mobility.motorcycles' => 'retail', 'retail.jeweller' => '~workshop',
        'hospitality.holiday-home' => '~stay', 'hospitality.camping' => '~stay', 'hospitality.winery' => '~maker', 'hospitality.coffee-roaster' => '~maker', 'hospitality.ice-cream' => '~maker', 'hospitality.private-chef' => 'hospitality.catering',
        'hospitality.food-truck' => 'events', 'agriculture.beekeeping' => '~maker', 'agriculture.riding' => '~classes', 'agriculture.contractor' => 'services', 'agriculture.tree-care' => 'trades',
        'wellness.dance' => '~classes', 'wellness.martial-arts' => '~classes', 'wellness.climbing' => '~classes', 'wellness.yoga' => '~classes', 'wellness.tattoo' => '*', 'wellness.personal-training' => '~classes',
        'education.music-school' => '~classes', 'education.creative-school' => '~classes', 'health.pharmacy' => '~advice', 'health.optician' => '~advice', 'health.hearing' => '~advice', 'health.medical-supplies' => '~advice',
        'health.care' => '~care', 'health.nursing-home' => '~care', 'services.household-help' => '~care', 'legal.mediation' => 'consulting', 'real-estate.coworking' => '*', 'real-estate.home-staging' => 'creative',
        'creative.printing' => '*', 'creative.translation' => '*', 'industry.renewables' => 'engineering', 'nonprofit.association' => '*', 'nonprofit.social-services' => '~care', 'animals.pet-shop' => 'retail',
        'leisure.travel-agency' => '*',
    ];

    /**
     * One industry's trades as their file holds them.
     *
     * @return array<string, array{scenes: list<string>, palette: ?string, find: string, de: array<string, mixed>, en: array<string, mixed>}>
     */
    private static function trades(string $industry): array
    {
        static $files = [];

        return $files[$industry] ??= is_file($file = __DIR__ . "/Copy/trades/{$industry}.php") ? require $file : [];
    }

    /** @return array{scenes: list<string>, palette: ?string, find: string, de: array<string, mixed>, en: array<string, mixed>} */
    private static function trade(string $key): array
    {
        [$industry, $sub] = explode('.', $key, 2) + [1 => '*'];

        return self::trades($industry)[$sub] ?? self::trades('other')['*'];
    }

    public static function key(?string $industry, ?string $sub): string
    {
        $industry = $industry !== null && isset(Catalog::INDUSTRIES[$industry]) ? $industry : 'other';
        $subs = array_keys((array) (Catalog::INDUSTRIES[$industry]['sub'] ?? []));
        $sub = $sub !== null && in_array($sub, $subs, true) ? $sub : (string) ($subs[0] ?? '*');

        return isset(self::trades($industry)[$sub]) ? "{$industry}.{$sub}" : 'other.*';
    }

    /** @return list<string> */
    public static function scenes(string $key): array
    {
        return self::trade($key)['scenes'];
    }

    /** The trade's own scenes, then those of its neighbours in the industry. @return list<string> */
    public static function moreScenes(string $key): array
    {
        $scenes = self::scenes($key);
        foreach (self::trades((string) strstr($key, '.', true)) as $neighbour) {
            $scenes = [...$scenes, ...$neighbour['scenes']];
        }

        return array_values(array_unique($scenes));
    }

    /** Every look, the ones that suit the trade first. @return list<string> */
    public static function looks(string $key): array
    {
        return array_values(array_unique([...(self::LOOKS[strstr($key, '.', true)] ?? []), ...Looks::ids()]));
    }

    /** Palettes in the order a look and a trade suggest them. @return list<string> */
    public static function palettes(string $key, string $look): array
    {
        $own = Looks::get($look)['palettes'];
        $trade = self::PALETTES[strstr($key, '.', true)] ?? [];
        $first = array_filter([self::trade($key)['palette']]);

        // A look that lives by its colours keeps them; elsewhere the trade has the first word.
        if (Looks::get($look)['colours'] ?? false) {
            return array_values(array_unique([...$own, ...$first, ...$trade]));
        }

        return array_values(array_unique([...$first, ...array_intersect($trade, $own), ...$own, ...$trade]));
    }

    /**
     * The trade's wording in one language: its industry's sections (or those of
     * its profile) over the common ones, with the trade's own headline, lead, statement and services.
     *
     * @return array<string, mixed>
     */
    public static function copy(string $key, string $locale): array
    {
        $l = str_starts_with($locale, 'de') ? 'de' : 'en';
        static $files = [];
        $industries = $files[$l] ??= require __DIR__ . "/Copy/industries.{$l}.php";
        $industry = (string) strstr($key, '.', true);
        $trade = self::trade($key)[$l];

        return array_replace($industries['*'], $industries[self::PROFILES[$key] ?? $industry] ?? [], $industries[$key] ?? [], [
            'headlines' => $trade['h'], 'lead' => $trade['l'], 'statement' => $trade['t'],
            'items' => array_map(self::pair(...), $trade['s']),
        ]);
    }

    /** @return array{0: string, 1: string} */
    public static function pair(string $line): array
    {
        [$title, $text] = explode('|', $line, 2) + [1 => ''];

        return [$title, $text];
    }

    /** The trade's name as the opening shows it ("Schreinerei"). */
    public static function name(?string $industry, ?string $sub, string $locale): string
    {
        $l = str_starts_with($locale, 'de') ? 'de' : 'en';
        if ($industry === null || $industry === 'other' || !isset(Catalog::INDUSTRIES[$industry])) {
            return '';
        }
        $entry = $sub !== null ? (Catalog::INDUSTRIES[$industry]['sub'][$sub] ?? null) : null;

        return $entry !== null ? $entry[$l] : Catalog::INDUSTRIES[$industry]['name'][$l];
    }

    /** Other names people look for a trade by ("Klempner" for plumbing). */
    public static function find(string $industry, string $sub): string
    {
        return self::trades($industry)[$sub]['find'] ?? '';
    }

    /** What a scene shows, for people who cannot see it. */
    public static function alt(string $scene, string $locale): string
    {
        return self::ALTS[$scene][str_starts_with($locale, 'de') ? 0 : 1] ?? '';
    }

    private const ALTS = [
        'arches' => ['Heller Bogengang im Sonnenlicht', 'Bright arcade in sunlight'], 'beams' => ['Holzbalken in einem hohen hellen Raum', 'Timber beams in a tall bright room'],
        'bed' => ['Frisch bezogenes Bett mit Nachttischlampe', 'Freshly made bed with a bedside lamp'], 'books' => ['Gestapelte Bücher mit einer Tasse', 'Stacked books with a cup'],
        'bottles' => ['Pflegeprodukte auf einem Steinsockel', 'Care products on a stone plinth'], 'bowl' => ['Futternapf und Ball auf einem Holzboden', 'Food bowl and ball on a wooden floor'],
        'bread' => ['Frisches Brot auf einem Leinentuch', 'Fresh bread on a linen cloth'], 'bridge' => ['Schrägseilbrücke über dem Wasser', 'Cable-stayed bridge over water'],
        'cables' => ['Geschwungene Kabel in Weiß und Grau', 'Curved cables in white and grey'], 'circle' => ['Stühle im Kreis', 'Chairs in a circle'],
        'city' => ['Stadtmodell aus weißen Häusern', 'City model of white buildings'], 'coffee' => ['Tasse Kaffee mit Kaffeebohnen', 'Cup of coffee with coffee beans'],
        'columns' => ['Säulenreihe im Sonnenlicht', 'Row of columns in sunlight'], 'copper' => ['Gebogene Kupferrohre an einer Wand', 'Curved copper pipes on a wall'],
        'desk' => ['Schreibtisch mit Dokumenten, Füller und Kaffee', 'Desk with documents, pen and coffee'], 'door' => ['Offene Holztür, durch die Licht fällt', 'Open wooden door with light falling through'],
        'easel' => ['Farbdosen und Pinsel auf einem Holzbrett', 'Paint tins and brushes on a wooden board'], 'facade' => ['Moderne Fassade mit hellen Lamellen', 'Modern facade with pale fins'],
        'folds' => ['Weicher Stoff in ruhigen Falten', 'Soft fabric in calm folds'], 'furniture' => ['Holztisch mit Stuhl und Vase', 'Wooden table with chair and vase'],
        'gears' => ['Ineinandergreifende Zahnräder aus Metall', 'Interlocking metal gears'], 'glasses' => ['Weingläser vor warmem Licht', 'Wine glasses in warm light'],
        'house' => ['Modell zweier weißer Häuser', 'Model of two white houses'], 'lamps' => ['Drei leuchtende Pendelleuchten', 'Three glowing pendant lamps'],
        'laptop' => ['Laptop mit Diagrammen auf dem Bildschirm', 'Laptop showing charts'], 'layers' => ['Geschichtetes Landschaftsmodell aus Holz und Karton', 'Layered landscape model of wood and card'],
        'leaves' => ['Dichtes grünes Laub', 'Dense green foliage'], 'lens' => ['Kameraobjektiv', 'Camera lens'], 'mat-roll' => ['Yogamatte mit Block und Ball', 'Yoga mat with block and ball'],
        'parcels' => ['Gestapelte Pakete', 'Stacked parcels'], 'phone' => ['Zwei Smartphones mit einer App', 'Two smartphones showing an app'], 'pitch' => ['Fußball an der Spielfeldlinie', 'Football by the touchline'],
        'plant' => ['Zweige in einer Vase', 'Branches in a vase'], 'ribbons' => ['Geschwungene helle Linien', 'Flowing pale lines'], 'robot' => ['Roboterarm greift ein Bauteil', 'Robot arm holding a part'],
        'roof' => ['Dach mit Tonziegeln', 'Roof of clay tiles'], 'room' => ['Stuhl und Zweige in einem hellen Raum', 'Chair and branches in a bright room'], 'servers' => ['Gang zwischen Serverschränken', 'Aisle between server racks'],
        'shelf' => ['Regal mit Keramik und Büchern', 'Shelf with ceramics and books'], 'solar' => ['Solarmodule auf einem Dach', 'Solar panels on a roof'], 'spheres' => ['Kugeln aus Glas und Keramik', 'Spheres of glass and ceramic'],
        'stairs' => ['Holztreppe mit langem Schatten', 'Wooden stairs with a long shadow'], 'stones' => ['Aufeinander liegende Steine im Sand', 'Balanced stones in sand'], 'strands' => ['Glänzende Strähnen in Kupfertönen', 'Shining strands in copper tones'],
        'swatches' => ['Aufgefächerte Farbkarten', 'Fanned colour swatches'], 'table' => ['Gedeckter Tisch mit Weingläsern', 'Set table with wine glasses'], 'timber' => ['Gestapelte Holzbalken', 'Stacked timber'],
        'towels' => ['Gerollte Handtücher mit Kerze', 'Rolled towels with a candle'], 'water' => ['Kreise auf ruhigem Wasser', 'Ripples on calm water'], 'weights' => ['Kettlebell und Kurzhanteln', 'Kettlebell and dumbbells'],
    ];
}
