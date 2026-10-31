<?php

declare(strict_types=1);

namespace NCanvas\Engine\Blueprints\Kit;

/**
 * Inspector labels for the public props of generated Components.
 *
 * A generated Component is edited by the website's owner in the website's
 * language, so its prop labels are written in that language — the same way a
 * hand-built Component carries the words its author chose. Labels follow the
 * canonical field names of the section kinds; numbered item fields
 * (`item_3_title`) are composed from their parts.
 */
final class Labels
{
    /** @var array<string, array{de: string, en: string}> */
    private const FIELDS = [
        'anchor' => ['de' => 'Anker (id)', 'en' => 'Anchor (id)'],
        'index' => ['de' => 'Nummer', 'en' => 'Number'],
        'eyebrow' => ['de' => 'Überschrift (klein)', 'en' => 'Eyebrow'],
        'heading' => ['de' => 'Überschrift', 'en' => 'Heading'],
        'heading_level' => ['de' => 'Überschrift – Ebene', 'en' => 'Heading – level'],
        'headline' => ['de' => 'Überschrift', 'en' => 'Headline'],
        'intro' => ['de' => 'Einleitung', 'en' => 'Introduction'],
        'lead' => ['de' => 'Einleitung', 'en' => 'Lead'],
        'text' => ['de' => 'Text', 'en' => 'Text'],
        'text_1' => ['de' => 'Absatz 1', 'en' => 'Paragraph 1'],
        'text_2' => ['de' => 'Absatz 2', 'en' => 'Paragraph 2'],
        'text_3' => ['de' => 'Absatz 3', 'en' => 'Paragraph 3'],
        'text_4' => ['de' => 'Absatz 4', 'en' => 'Paragraph 4'],
        'note' => ['de' => 'Hinweis', 'en' => 'Note'],
        'primary_label' => ['de' => 'Button 1 – Text', 'en' => 'Button 1 – label'],
        'primary_href' => ['de' => 'Button 1 – Ziel', 'en' => 'Button 1 – link'],
        'secondary_label' => ['de' => 'Button 2 – Text', 'en' => 'Button 2 – label'],
        'secondary_href' => ['de' => 'Button 2 – Ziel', 'en' => 'Button 2 – link'],
        'cta_label' => ['de' => 'Button – Text', 'en' => 'Button – label'],
        'cta_href' => ['de' => 'Button – Ziel', 'en' => 'Button – link'],
        'link_label' => ['de' => 'Link – Text', 'en' => 'Link – label'],
        'link_href' => ['de' => 'Link – Ziel', 'en' => 'Link – link'],
        'image' => ['de' => 'Bild', 'en' => 'Image'],
        'image_alt' => ['de' => 'Bild – Alternativtext', 'en' => 'Image – alt text'],
        'drawing' => ['de' => 'Platzhalterzeichnung', 'en' => 'Placeholder drawing'],
        'caption' => ['de' => 'Bildunterschrift', 'en' => 'Caption'],
        'video' => ['de' => 'Video', 'en' => 'Video'],
        'logo' => ['de' => 'Logo', 'en' => 'Logo'],
        'brand' => ['de' => 'Markenname', 'en' => 'Brand name'],
        'tagline' => ['de' => 'Kurzbeschreibung', 'en' => 'Tagline'],
        'claim' => ['de' => 'Zeile rechts', 'en' => 'Right-hand line'],
        'copyright' => ['de' => 'Copyright', 'en' => 'Copyright'],
        'nav_title' => ['de' => 'Titel Navigation', 'en' => 'Navigation title'],
        'contact_title' => ['de' => 'Titel Kontakt', 'en' => 'Contact title'],
        'legal_title' => ['de' => 'Titel Rechtliches', 'en' => 'Legal title'],
        'facts_title' => ['de' => 'Titel Faktenkarte', 'en' => 'Fact card title'],
        'card_eyebrow' => ['de' => 'Karte – Überschrift (klein)', 'en' => 'Card – eyebrow'],
        'card_heading' => ['de' => 'Karte – Überschrift', 'en' => 'Card – heading'],
        'card_text' => ['de' => 'Karte – Text', 'en' => 'Card – text'],
        'card_label' => ['de' => 'Karte – Button-Text', 'en' => 'Card – button label'],
        'card_href' => ['de' => 'Karte – Button-Ziel', 'en' => 'Card – button link'],
        'badge' => ['de' => 'Hinweis-Etikett', 'en' => 'Badge'],
        'quote' => ['de' => 'Zitat', 'en' => 'Quote'],
        'quote_name' => ['de' => 'Zitat – Name', 'en' => 'Quote – name'],
        'quote_role' => ['de' => 'Zitat – Funktion', 'en' => 'Quote – role'],
        'logos_heading' => ['de' => 'Kundennamen – Überschrift', 'en' => 'Client names – heading'],
        'price' => ['de' => 'Preis', 'en' => 'Price'],
        'period' => ['de' => 'Zeitraum', 'en' => 'Period'],
        'form' => ['de' => 'Formular', 'en' => 'Form'],
        'form_id' => ['de' => 'Formular', 'en' => 'Form'],
        'hours' => ['de' => 'Öffnungszeiten', 'en' => 'Opening hours'],
        'address' => ['de' => 'Adresse', 'en' => 'Address'],
        'map_label' => ['de' => 'Karte – Beschriftung', 'en' => 'Map label'],
    ];

    /** @var array<string, array{de: string, en: string}> */
    private const ITEM_PARTS = [
        'title' => ['de' => 'Titel', 'en' => 'title'],
        'text' => ['de' => 'Text', 'en' => 'text'],
        'meta' => ['de' => 'Zusatz', 'en' => 'detail'],
        'label' => ['de' => 'Bezeichnung', 'en' => 'label'],
        'value' => ['de' => 'Wert', 'en' => 'value'],
        'href' => ['de' => 'Ziel', 'en' => 'link'],
        'link' => ['de' => 'Link-Text', 'en' => 'link label'],
        'image' => ['de' => 'Bild', 'en' => 'image'],
        'image_alt' => ['de' => 'Bild – Alternativtext', 'en' => 'image alt text'],
        'name' => ['de' => 'Name', 'en' => 'name'],
        'role' => ['de' => 'Funktion', 'en' => 'role'],
        'initials' => ['de' => 'Initialen', 'en' => 'initials'],
        'quote' => ['de' => 'Zitat', 'en' => 'quote'],
        'question' => ['de' => 'Frage', 'en' => 'question'],
        'answer' => ['de' => 'Antwort', 'en' => 'answer'],
        'price' => ['de' => 'Preis', 'en' => 'price'],
        'tag' => ['de' => 'Kategorie', 'en' => 'category'],
        'date' => ['de' => 'Datum', 'en' => 'date'],
        'year' => ['de' => 'Jahr', 'en' => 'year'],
        'place' => ['de' => 'Ort', 'en' => 'place'],
        'type' => ['de' => 'Art', 'en' => 'type'],
        'group' => ['de' => 'Gruppe', 'en' => 'group'],
    ];

    /** @var array<string, array{de: string, en: string}> */
    private const ITEM_NOUNS = [
        'item' => ['de' => 'Eintrag', 'en' => 'Item'],
        'feature' => ['de' => 'Merkmal', 'en' => 'Feature'],
        'plan' => ['de' => 'Paket', 'en' => 'Plan'],
        'stat' => ['de' => 'Kennzahl', 'en' => 'Figure'],
        'step' => ['de' => 'Schritt', 'en' => 'Step'],
        'fact' => ['de' => 'Fakt', 'en' => 'Fact'],
        'point' => ['de' => 'Punkt', 'en' => 'Point'],
        'logo' => ['de' => 'Logo', 'en' => 'Logo'],
        'card' => ['de' => 'Karte', 'en' => 'Card'],
        'image' => ['de' => 'Bild', 'en' => 'Image'],
        'group' => ['de' => 'Kategorie', 'en' => 'Category'],
    ];

    public static function for(string $name, string $locale): string
    {
        $locale = str_starts_with($locale, 'de') ? 'de' : 'en';
        if (isset(self::FIELDS[$name])) {
            return self::FIELDS[$name][$locale];
        }
        // plan_2_feature_3 → "Paket 2 – Merkmal 3"
        if (preg_match('/^([a-z]+)_(\d+)_([a-z]+)_(\d+)$/', $name, $m) === 1 && isset(self::ITEM_NOUNS[$m[1]], self::ITEM_NOUNS[$m[3]])) {
            return self::ITEM_NOUNS[$m[1]][$locale] . ' ' . $m[2] . ' – ' . self::ITEM_NOUNS[$m[3]][$locale] . ' ' . $m[4];
        }
        // item_3_title → "Eintrag 3 – Titel"
        if (preg_match('/^([a-z]+)_(\d+)_([a-z_]+)$/', $name, $m) === 1 && isset(self::ITEM_NOUNS[$m[1]])) {
            $part = self::ITEM_PARTS[$m[3]][$locale] ?? str_replace('_', ' ', $m[3]);

            return self::ITEM_NOUNS[$m[1]][$locale] . ' ' . $m[2] . ' – ' . $part;
        }
        // item_3 → "Eintrag 3"
        if (preg_match('/^([a-z]+)_(\d+)$/', $name, $m) === 1 && isset(self::ITEM_NOUNS[$m[1]])) {
            return self::ITEM_NOUNS[$m[1]][$locale] . ' ' . $m[2];
        }

        return ucfirst(str_replace('_', ' ', $name));
    }
}
