<?php

declare(strict_types=1);

namespace NCanvas\Engine\Blueprints\Signature;

/**
 * What a trade can show beyond its services, what it calls these things, and
 * what its visitors want to tell when they write.
 *
 * A restaurant has a menu and a hotel has rooms, a museum has a programme and
 * a carpenter has references. The lists behind them are the same; the studio
 * asks for them in the order they matter, and the pages carry the trade's name.
 */
final class Offer
{
    /** Lists only the owner can fill, and the page each of them becomes. */
    public const LISTS = ['stats', 'quotes', 'history', 'team', 'prices', 'projects', 'dates', 'jobs', 'area', 'faq'];

    /** Which lists a trade is asked for first. */
    private const ORDER = [
        'engineering' => ['projects', 'team', 'stats', 'jobs'], 'architecture' => ['projects', 'team', 'history', 'jobs'], 'trades' => ['projects', 'area', 'quotes', 'jobs'],
        'legal' => ['team', 'quotes', 'faq'], 'finance' => ['team', 'quotes', 'faq', 'jobs'], 'consulting' => ['projects', 'team', 'quotes', 'stats'],
        'health' => ['team', 'prices', 'jobs', 'faq'], 'wellness' => ['prices', 'team', 'quotes', 'dates'], 'hospitality' => ['prices', 'dates', 'quotes', 'jobs'],
        'software' => ['prices', 'projects', 'stats', 'quotes'], 'creative' => ['projects', 'quotes', 'team', 'prices'], 'retail' => ['projects', 'quotes', 'dates', 'history'],
        'industry' => ['projects', 'stats', 'jobs', 'history'], 'real-estate' => ['projects', 'team', 'quotes', 'area'], 'education' => ['dates', 'prices', 'team', 'quotes'],
        'nonprofit' => ['dates', 'team', 'projects', 'stats'], 'agriculture' => ['projects', 'prices', 'dates', 'history'], 'animals' => ['prices', 'dates', 'team', 'quotes'],
        'events' => ['projects', 'prices', 'quotes', 'area'], 'mobility' => ['prices', 'area', 'projects', 'jobs'], 'leisure' => ['prices', 'dates', 'projects', 'quotes'],
        'services' => ['area', 'prices', 'quotes', 'jobs'], 'culture' => ['dates', 'projects', 'team', 'quotes'], 'public' => ['dates', 'team', 'projects', 'jobs'],
        'other' => ['projects', 'team', 'quotes', 'stats'],
        // Trades that show something else first than their industry.
        'hospitality.hotel' => ['projects', 'prices', 'quotes', 'jobs'], 'hospitality.holiday-home' => ['projects', 'prices', 'quotes'], 'hospitality.camping' => ['projects', 'prices', 'quotes', 'dates'],
        'hospitality.butcher' => ['projects', 'prices', 'history', 'jobs'], 'hospitality.bakery' => ['projects', 'prices', 'history', 'jobs'], 'hospitality.mill' => ['projects', 'dates', 'history'],
        'hospitality.food-truck' => ['prices', 'dates', 'quotes'], 'hospitality.brewery' => ['projects', 'dates', 'history'], 'hospitality.winery' => ['projects', 'dates', 'history', 'prices'],
        'hospitality.coffee-roaster' => ['projects', 'dates', 'prices'], 'hospitality.nightclub' => ['dates', 'prices', 'jobs'],
        'trades.goldsmith' => ['projects', 'quotes', 'history'], 'trades.watchmaker' => ['projects', 'prices', 'history'], 'trades.tailor' => ['projects', 'prices', 'quotes'], 'trades.shoemaker' => ['prices', 'projects', 'history'],
        'trades.garage' => ['prices', 'quotes', 'team', 'jobs'], 'trades.bodyshop' => ['projects', 'prices', 'quotes', 'jobs'], 'trades.chimney-sweep' => ['area', 'team', 'faq'],
        'health.pharmacy' => ['team', 'dates', 'jobs', 'faq'], 'health.optician' => ['projects', 'team', 'quotes'], 'health.nursing-home' => ['team', 'dates', 'jobs', 'faq'], 'health.care' => ['area', 'team', 'jobs', 'faq'], 'health.midwife' => ['dates', 'area', 'faq'],
        'wellness.yoga' => ['dates', 'prices', 'team', 'quotes'], 'wellness.dance' => ['dates', 'prices', 'team'], 'wellness.martial-arts' => ['dates', 'prices', 'team'], 'wellness.fitness' => ['prices', 'dates', 'team'], 'wellness.climbing' => ['prices', 'dates', 'team'], 'wellness.tattoo' => ['projects', 'team', 'faq'], 'wellness.makeup' => ['projects', 'prices', 'quotes'],
        'education.daycare' => ['team', 'dates', 'jobs', 'faq'], 'education.driving-school' => ['prices', 'dates', 'team', 'quotes'], 'education.school' => ['dates', 'team', 'projects', 'faq'],
        'industry.taxi' => ['area', 'prices', 'projects', 'jobs'], 'industry.logistics' => ['area', 'stats', 'projects', 'jobs'], 'industry.wholesale' => ['projects', 'area', 'stats', 'jobs'],
        'agriculture.riding' => ['dates', 'prices', 'projects', 'team'], 'agriculture.forestry' => ['projects', 'area', 'jobs'], 'agriculture.tree-care' => ['projects', 'area', 'quotes'], 'agriculture.contractor' => ['projects', 'area', 'prices', 'jobs'],
        'animals.breeder' => ['projects', 'quotes', 'faq'], 'animals.pet-shop' => ['projects', 'quotes', 'jobs'], 'animals.dog-school' => ['dates', 'prices', 'team', 'quotes'],
        'events.venue' => ['projects', 'prices', 'dates', 'quotes'], 'events.speaker' => ['projects', 'dates', 'quotes'], 'events.dj' => ['prices', 'dates', 'quotes', 'area'],
        'mobility.motorcycles' => ['projects', 'prices', 'dates'], 'mobility.bus-travel' => ['dates', 'projects', 'prices', 'jobs'],
        'services.funeral' => ['team', 'faq', 'prices', 'area'], 'retail.florist' => ['projects', 'prices', 'dates'], 'retail.bookshop' => ['dates', 'projects', 'quotes', 'team'],
        'real-estate.coworking' => ['prices', 'projects', 'dates'], 'real-estate.management' => ['team', 'area', 'faq', 'jobs'],
        'nonprofit.club' => ['dates', 'team', 'history', 'projects'], 'nonprofit.fire-brigade' => ['dates', 'team', 'projects', 'history'], 'nonprofit.animal-welfare' => ['projects', 'team', 'dates'],
        'software.app' => ['prices', 'stats', 'quotes', 'faq'], 'software.saas' => ['prices', 'stats', 'quotes', 'faq'], 'software.computer-repair' => ['prices', 'area', 'quotes'],
        'creative.photography' => ['projects', 'prices', 'quotes'],
    ];

    /** name → [menu de, menu en, heading de, heading en] */
    private const NAMES = [
        'references' => ['Referenzen', 'References', 'Ausgewählte Referenzen', 'Selected references'], 'projects' => ['Projekte', 'Projects', 'Ausgewählte Projekte', 'Selected projects'],
        'work' => ['Arbeiten', 'Work', 'Ausgewählte Arbeiten', 'Selected work'], 'cases' => ['Beispiele', 'Case studies', 'Aus der Praxis', 'From practice'],
        'homes' => ['Immobilien', 'Properties', 'Aktuelle Immobilien', 'Current properties'], 'vehicles' => ['Fahrzeuge', 'Vehicles', 'Unsere Fahrzeuge', 'Our vehicles'],
        'rooms' => ['Zimmer', 'Rooms', 'Unsere Zimmer', 'Our rooms'], 'stays' => ['Unterkünfte', 'Places to stay', 'Hier wohnen Sie', 'Where you stay'], 'spaces' => ['Räume', 'Spaces', 'Unsere Räume', 'Our spaces'],
        'animals' => ['Unsere Tiere', 'Our animals', 'Unsere Tiere', 'Our animals'], 'products' => ['Produkte', 'Products', 'Aus unserem Sortiment', 'From our range'], 'specials' => ['Spezialitäten', 'Specialities', 'Unsere Spezialitäten', 'Our specialities'],
        'works' => ['Werke', 'Works', 'Ausgewählte Werke', 'Selected works'], 'books' => ['Bücher', 'Books', 'Meine Bücher', 'My books'], 'music' => ['Musik', 'Music', 'Aktuelle Musik', 'Current music'], 'trips' => ['Reisen', 'Journeys', 'Aktuelle Reisen', 'Current journeys'],
        'tours' => ['Touren', 'Tours', 'Unsere Touren', 'Our tours'], 'collection' => ['Sammlung', 'Collection', 'Aus der Sammlung', 'From the collection'], 'artists' => ['Künstler', 'Artists', 'Unsere Künstler', 'Our artists'],
        'plays' => ['Produktionen', 'Productions', 'Unsere Produktionen', 'Our productions'], 'topics' => ['Vorträge', 'Talks', 'Vorträge und Themen', 'Talks and topics'], 'sights' => ['Entdecken', 'Explore', 'Das sollten Sie sehen', 'Things to see'],
        'events' => ['Veranstaltungen', 'Events', 'Die nächsten Veranstaltungen', 'Coming events'], 'dates' => ['Termine', 'Dates', 'Die nächsten Termine', 'Coming dates'], 'courses' => ['Kurse', 'Courses', 'Die nächsten Kurse', 'Coming courses'],
        'programme' => ['Programm', 'Programme', 'Demnächst', 'Coming up'], 'exhibitions' => ['Ausstellungen', 'Exhibitions', 'Aktuell und demnächst', 'Now and next'], 'shows' => ['Auftritte', 'Live', 'Die nächsten Auftritte', 'Coming shows'], 'stops' => ['Tourplan', 'Where we are', 'Hier finden Sie uns', 'Where to find us'],
        'prices' => ['Preise', 'Prices', 'Preise', 'Prices'], 'carte' => ['Speisekarte', 'Menu', 'Aus unserer Karte', 'From our menu'], 'drinks' => ['Karte', 'Menu', 'Aus unserer Karte', 'From our menu'], 'tariffs' => ['Tarife', 'Plans', 'Tarife', 'Plans'], 'tickets' => ['Eintritt', 'Tickets', 'Eintrittspreise', 'Tickets and prices'],
        'team' => ['Team', 'Team', 'Die Menschen dahinter', 'The people behind it'], 'board' => ['Ansprechpersonen', 'Contacts', 'Ihre Ansprechpersonen', 'Your contacts'], 'lawyers' => ['Kanzlei', 'Our lawyers', 'Ihre Ansprechpersonen', 'Your contacts'],
        'jobs' => ['Jobs', 'Jobs', 'Arbeiten bei uns', 'Work with us'], 'join' => ['Mitarbeit', 'Volunteer', 'Hier können Sie helfen', 'How you can help'],
        'area' => ['Einsatzgebiet', 'Service area', 'Hier sind wir für Sie unterwegs', 'Where we work for you'], 'routes' => ['Ziele', 'Destinations', 'Unsere Ziele', 'Our destinations'],
        'faq' => ['Häufige Fragen', 'Questions', 'Gut zu wissen', 'Good to know'],
    ];

    /** kind → name by industry or trade; the first entry is everybody else's. */
    private const CALLED = [
        'projects' => ['*' => 'references', 'engineering' => 'projects', 'architecture' => 'projects', 'creative' => 'work', 'consulting' => 'cases', 'finance' => 'cases', 'software' => 'cases', 'retail' => 'products', 'industry' => 'products', 'industry.logistics' => 'references', 'industry.automation' => 'projects', 'industry.taxi' => 'vehicles', 'industry.recycling' => 'references', 'industry.renewables' => 'projects',
            'real-estate' => 'homes', 'real-estate.developer' => 'projects', 'real-estate.coworking' => 'spaces', 'real-estate.home-staging' => 'work', 'retail.cars' => 'vehicles', 'retail.kitchens' => 'references', 'retail.florist' => 'work',
            'hospitality' => 'specials', 'hospitality.hotel' => 'rooms', 'hospitality.holiday-home' => 'stays', 'hospitality.camping' => 'stays', 'hospitality.catering' => 'references', 'hospitality.winery' => 'products', 'hospitality.brewery' => 'products', 'hospitality.coffee-roaster' => 'products',
            'health.optician' => 'products', 'health.pharmacy' => 'products', 'health.hearing' => 'products', 'health.medical-supplies' => 'products', 'wellness' => 'work', 'wellness.spa' => 'spaces', 'trades.goldsmith' => 'work', 'trades.tailor' => 'work', 'trades.shoemaker' => 'work', 'trades.watchmaker' => 'work', 'trades.upholstery' => 'work', 'trades.metalwork' => 'work', 'trades.stonemason' => 'work', 'trades.signs' => 'work',
            'education' => 'projects', 'nonprofit' => 'projects', 'nonprofit.animal-welfare' => 'animals', 'agriculture' => 'products', 'agriculture.forestry' => 'references', 'agriculture.tree-care' => 'references', 'agriculture.contractor' => 'references', 'agriculture.riding' => 'animals', 'animals' => 'animals', 'animals.pet-shop' => 'products',
            'events.venue' => 'spaces', 'events.speaker' => 'topics', 'mobility' => 'vehicles', 'leisure' => 'sights', 'leisure.travel-agency' => 'trips', 'leisure.tour-guide' => 'tours', 'leisure.water-sports' => 'tours',
            'culture' => 'works', 'culture.author' => 'books', 'culture.musician' => 'music', 'culture.theatre' => 'plays', 'culture.museum' => 'collection', 'culture.gallery' => 'artists', 'culture.cinema' => 'plays', 'public' => 'projects', 'public.tourism' => 'sights'],
        'dates' => ['*' => 'dates', 'hospitality' => 'events', 'hospitality.food-truck' => 'stops', 'hospitality.nightclub' => 'programme', 'retail' => 'events', 'education' => 'courses', 'education.school' => 'dates', 'education.daycare' => 'dates', 'education.academy' => 'courses', 'wellness' => 'courses', 'animals' => 'courses', 'agriculture' => 'events', 'agriculture.riding' => 'courses', 'health.midwife' => 'courses',
            'leisure' => 'programme', 'culture' => 'programme', 'culture.musician' => 'shows', 'culture.artist' => 'exhibitions', 'culture.gallery' => 'exhibitions', 'culture.museum' => 'exhibitions', 'culture.author' => 'dates', 'public' => 'events', 'events.dj' => 'shows', 'events.venue' => 'programme', 'mobility.bus-travel' => 'trips', 'nonprofit.church' => 'dates'],
        'prices' => ['*' => 'prices', 'hospitality' => 'carte', 'hospitality.bar' => 'drinks', 'hospitality.nightclub' => 'tickets', 'hospitality.hotel' => 'prices', 'hospitality.holiday-home' => 'prices', 'hospitality.camping' => 'prices', 'hospitality.butcher' => 'prices', 'hospitality.bakery' => 'prices', 'hospitality.mill' => 'prices', 'hospitality.brewery' => 'drinks', 'hospitality.winery' => 'prices', 'hospitality.coffee-roaster' => 'drinks', 'hospitality.private-chef' => 'prices', 'hospitality.ice-cream' => 'drinks',
            'software' => 'tariffs', 'software.computer-repair' => 'prices', 'real-estate.coworking' => 'tariffs', 'wellness.fitness' => 'tariffs', 'wellness.climbing' => 'tickets', 'leisure.attraction' => 'tickets', 'leisure.swimming-pool' => 'tickets', 'culture' => 'tickets', 'culture.artist' => 'prices', 'culture.author' => 'prices', 'culture.musician' => 'prices', 'public' => 'prices'],
        'team' => ['*' => 'team', 'nonprofit' => 'board', 'public' => 'board', 'legal' => 'lawyers'],
        'jobs' => ['*' => 'jobs', 'nonprofit' => 'join'],
        'area' => ['*' => 'area', 'industry.taxi' => 'routes', 'mobility.bus-travel' => 'routes'],
        'faq' => ['*' => 'faq'],
    ];

    /** What a visitor of this trade usually states: a preset of {@see self::fields()}. */
    private const ASKS = [
        'hospitality' => 'table', 'hospitality.hotel' => 'stay', 'hospitality.holiday-home' => 'stay', 'hospitality.camping' => 'stay', 'hospitality.catering' => 'event', 'hospitality.private-chef' => 'event', 'hospitality.food-truck' => 'event',
        'hospitality.butcher' => 'pickup', 'hospitality.bakery' => 'pickup', 'hospitality.mill' => 'topic', 'hospitality.winery' => 'topic', 'hospitality.brewery' => 'topic', 'hospitality.coffee-roaster' => 'topic',
        'events' => 'event', 'events.event-tech' => 'event', 'mobility.moving' => 'move', 'mobility.car-rental' => 'rental', 'mobility.bus-travel' => 'group', 'mobility.courier' => 'move', 'mobility.towing' => 'place', 'mobility.car-care' => 'appointment', 'industry.taxi' => 'ride',
        'trades' => 'place', 'trades.garage' => 'appointment', 'trades.bodyshop' => 'appointment', 'trades.tailor' => 'topic', 'trades.shoemaker' => 'topic', 'trades.goldsmith' => 'topic', 'trades.watchmaker' => 'topic',
        'services' => 'place', 'services.funeral' => 'none', 'services.laundry' => 'topic', 'agriculture.tree-care' => 'place', 'agriculture.contractor' => 'place', 'agriculture.forestry' => 'place',
        'health' => 'appointment', 'wellness' => 'appointment', 'legal' => 'appointment', 'finance' => 'appointment', 'animals' => 'appointment', 'animals.pet-boarding' => 'stay', 'retail.kitchens' => 'appointment', 'retail.cars' => 'appointment',
        'leisure' => 'group', 'leisure.travel-agency' => 'trip', 'real-estate' => 'place', 'real-estate.coworking' => 'topic', 'culture.museum' => 'group', 'architecture' => 'place', 'engineering' => 'place',
    ];

    private const FIELDS = [
        'table' => ['date', 'time', 'persons'], 'stay' => ['arrival', 'departure', 'persons'], 'event' => ['date', 'persons', 'place'], 'pickup' => ['topic', 'pickup'], 'move' => ['from', 'to', 'date'], 'rental' => ['topic', 'start', 'end'],
        'ride' => ['from', 'to', 'date', 'time'], 'group' => ['topic', 'date', 'persons'], 'trip' => ['arrival', 'departure', 'persons'], 'place' => ['topic', 'place'], 'appointment' => ['topic', 'date'], 'topic' => ['topic'], 'none' => [],
    ];

    /** @return list<string> the lists that suit this trade, most telling first, then the others */
    public static function order(string $trade): array
    {
        $first = self::ORDER[$trade] ?? self::ORDER[(string) strstr($trade, '.', true)] ?? self::ORDER['other'];

        return [...$first, ...array_values(array_diff(self::LISTS, $first))];
    }

    /** How many of {@see self::order()} are recommended. */
    public static function recommended(string $trade): int
    {
        return count(self::ORDER[$trade] ?? self::ORDER[(string) strstr($trade, '.', true)] ?? self::ORDER['other']);
    }

    /** What the trade calls a list, in a menu. */
    public static function name(string $kind, string $trade, string $locale): ?string
    {
        return self::called($kind, $trade)[str_starts_with($locale, 'de') ? 0 : 1] ?? null;
    }

    /** What the trade writes above it. */
    public static function heading(string $kind, string $trade, string $locale): ?string
    {
        return self::called($kind, $trade)[str_starts_with($locale, 'de') ? 2 : 3] ?? null;
    }

    /** @return array{0: string, 1: string, 2: string, 3: string}|null */
    private static function called(string $kind, string $trade): ?array
    {
        $names = self::CALLED[$kind] ?? null;

        return $names === null ? null : self::NAMES[$names[$trade] ?? $names[(string) strstr($trade, '.', true)] ?? $names['*']];
    }

    /**
     * What the contact form asks besides name, e-mail and message.
     *
     * @param list<string> $services titles the visitor can choose from
     * @return list<array<string, mixed>>
     */
    public static function fields(string $trade, bool $appointment, array $services, string $locale): array
    {
        $de = str_starts_with($locale, 'de');
        $ask = self::ASKS[$trade] ?? self::ASKS[(string) strstr($trade, '.', true)] ?? ($appointment ? 'appointment' : 'topic');
        $field = static fn (string $id, string $key, string $type, string $label, string $en, array $more = []): array => $more + ['id' => 'fld_' . $id, 'key' => $key, 'type' => $type, 'label' => $de ? $label : $en, 'required' => false, 'layout' => ['width' => 'half']];
        $out = [];
        foreach (self::FIELDS[$ask] as $name) {
            $out[] = match ($name) {
                'topic' => count($services) < 2 ? null : $field('topic', 'topic', 'select', 'Worum geht es?', 'What is it about?', ['options' => self::options([...$services, $de ? 'Etwas anderes' : 'Something else'])]),
                'date' => $field('date', 'preferred_date', 'date', $ask === 'event' ? 'Datum' : 'Wunschtermin', $ask === 'event' ? 'Date' : 'Preferred date'),
                'time' => $field('time', 'time', 'time', 'Uhrzeit', 'Time'),
                'persons' => $field('persons', 'persons', 'number', $ask === 'event' ? 'Zahl der Gäste' : 'Personen', $ask === 'event' ? 'Number of guests' : 'People', ['validation' => ['min' => 1, 'max' => 9999]]),
                'arrival' => $field('arrival', 'arrival', 'date', $ask === 'trip' ? 'Reisebeginn' : 'Anreise', $ask === 'trip' ? 'Departure' : 'Arrival'),
                'departure' => $field('departure', 'departure', 'date', $ask === 'trip' ? 'Reiseende' : 'Abreise', $ask === 'trip' ? 'Return' : 'Departure'),
                'from' => $field('from', 'from', 'text', 'Von', 'From'),
                'to' => $field('to', 'to', 'text', 'Nach', 'To'),
                'start' => $field('start', 'start', 'date', 'Ab wann?', 'From when?'),
                'end' => $field('end', 'end', 'date', 'Bis wann?', 'Until when?'),
                'pickup' => $field('pickup', 'pickup', 'date', 'Abholung am', 'Pick-up on'),
                'place' => $field('place', 'place', 'text', $ask === 'event' ? 'Ort der Feier' : 'Postleitzahl oder Ort', $ask === 'event' ? 'Venue' : 'Postcode or town'),
            };
        }

        return array_values(array_filter($out));
    }

    /** @param list<string> $labels @return list<array{value: string, label: string}> */
    private static function options(array $labels): array
    {
        $options = [];
        foreach (array_values(array_unique($labels)) as $i => $label) {
            $options[] = ['value' => 'option_' . ($i + 1), 'label' => $label];
        }

        return $options;
    }
}
