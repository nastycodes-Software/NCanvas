<?php

declare(strict_types=1);

namespace NCanvas\Engine\Support;

/**
 * The curated Google Fonts catalogue the font library and the website wizard
 * offer.
 *
 * Every family here is published under the SIL Open Font License or the
 * Apache License, carries the latin and latin-ext subsets (German needs
 * both for a finished page), and has a name a theme can write unquoted:
 * the theme contract refuses quotes, and an unquoted CSS family name cannot
 * start a word with a digit. The weights and italic weights are the ones the
 * Google Fonts css2 API actually serves — checked against the API on
 * 2026-09-24, family by family, weight by weight — so a plan never asks for
 * a cut that does not exist.
 *
 * Styles are the vocabulary the wizard filters and suggests with; roles say
 * where a family belongs (a display face such as Anton is a heading, never a
 * body text). Notes are one line of character in the admin's languages.
 *
 * A few families predate this rule in the font library and stay importable
 * there ({@see importable()}), but they are never offered to the wizard.
 */
final class WebFontCatalog
{
    public const CATEGORIES = ['sans-serif', 'serif', 'display', 'monospace'];

    public const STYLES = [
        'grotesk', 'technical', 'editorial', 'humanist', 'geometric', 'elegant',
        'classic', 'sober', 'experimental', 'friendly', 'rounded', 'condensed',
    ];

    public const ROLES = ['heading', 'body', 'mono'];

    /** @var array<string, array{de: string, en: string}> */
    public const STYLE_LABELS = [
        'grotesk' => ['de' => 'Grotesk', 'en' => 'Grotesque'],
        'technical' => ['de' => 'Technisch', 'en' => 'Technical'],
        'editorial' => ['de' => 'Redaktionell', 'en' => 'Editorial'],
        'humanist' => ['de' => 'Humanistisch', 'en' => 'Humanist'],
        'geometric' => ['de' => 'Geometrisch', 'en' => 'Geometric'],
        'elegant' => ['de' => 'Elegant', 'en' => 'Elegant'],
        'classic' => ['de' => 'Klassisch', 'en' => 'Classic'],
        'sober' => ['de' => 'Sachlich', 'en' => 'Sober'],
        'experimental' => ['de' => 'Experimentell', 'en' => 'Experimental'],
        'friendly' => ['de' => 'Freundlich', 'en' => 'Friendly'],
        'rounded' => ['de' => 'Abgerundet', 'en' => 'Rounded'],
        'condensed' => ['de' => 'Schmal', 'en' => 'Condensed'],
    ];

    /** @var array<string, array{de: string, en: string}> */
    public const CATEGORY_LABELS = [
        'sans-serif' => ['de' => 'Serifenlos', 'en' => 'Sans serif'],
        'serif' => ['de' => 'Serifen', 'en' => 'Serif'],
        'display' => ['de' => 'Display', 'en' => 'Display'],
        'monospace' => ['de' => 'Monospace', 'en' => 'Monospace'],
    ];

    // Fallback stacks: unquoted, no word starting with a digit, the shape
    // closest to the family first so a late font swap moves little.
    private const SANS = 'system-ui, Segoe UI, Helvetica Neue, Arial, sans-serif';
    private const SANS_GEOMETRIC = 'Avenir Next, Avenir, Segoe UI, system-ui, Arial, sans-serif';
    private const SANS_HUMANIST = 'Segoe UI, Calibri, system-ui, Helvetica Neue, Arial, sans-serif';
    private const SANS_ROUNDED = 'ui-rounded, Segoe UI, system-ui, Arial, sans-serif';
    private const SANS_CONDENSED = 'Arial Narrow, Helvetica Neue, system-ui, sans-serif';
    private const SANS_IMPACT = 'Impact, Arial Narrow, Helvetica Neue, sans-serif';
    private const SERIF = 'Georgia, Cambria, Times New Roman, serif';
    private const SERIF_OLDSTYLE = 'Garamond, Georgia, Times New Roman, serif';
    private const SERIF_DIDONE = 'Didot, Bodoni MT, Georgia, Times New Roman, serif';
    private const MONO = 'ui-monospace, SFMono-Regular, Menlo, Consolas, monospace';

    private const W_ALL = [100, 200, 300, 400, 500, 600, 700, 800, 900];

    /**
     * @var list<array{
     *   family: string, category: string, styles: list<string>, roles: list<string>,
     *   weights: list<int>, italic: list<int>, subsets: list<string>, fallback: string,
     *   note: array{de: string, en: string}
     * }>
     */
    private const FAMILIES = [
        // Grotesques and neutral sans
        ['family' => 'Inter', 'category' => 'sans-serif', 'styles' => ['grotesk', 'sober', 'technical'], 'roles' => ['heading', 'body'],
            'weights' => self::W_ALL, 'italic' => self::W_ALL,
            'subsets' => ['cyrillic', 'cyrillic-ext', 'greek', 'greek-ext', 'latin', 'latin-ext', 'vietnamese'], 'fallback' => self::SANS,
            'note' => ['de' => 'Neutrale, sehr gut lesbare Arbeitsschrift für Oberflächen und Fließtext – bleibt in jeder Größe ruhig.', 'en' => 'A neutral, highly legible workhorse for interfaces and body copy that stays calm at every size.']],
        ['family' => 'Geist', 'category' => 'sans-serif', 'styles' => ['grotesk', 'technical', 'sober'], 'roles' => ['heading', 'body'],
            'weights' => self::W_ALL, 'italic' => self::W_ALL,
            'subsets' => ['cyrillic', 'cyrillic-ext', 'latin', 'latin-ext', 'vietnamese'], 'fallback' => self::SANS,
            'note' => ['de' => 'Sachliche, präzise Grotesk aus der Entwicklerwelt – klar für Produkte und Dokumentation.', 'en' => 'A sober, precise grotesque from the developer world — clear for products and documentation.']],
        ['family' => 'Instrument Sans', 'category' => 'sans-serif', 'styles' => ['grotesk', 'sober', 'elegant'], 'roles' => ['heading', 'body'],
            'weights' => [400, 500, 600, 700], 'italic' => [400, 500, 600, 700],
            'subsets' => ['latin', 'latin-ext'], 'fallback' => self::SANS,
            'note' => ['de' => 'Präzise, ausgewogene Grotesk mit feinen Proportionen – sachlich und hochwertig.', 'en' => 'A precise, balanced grotesque with refined proportions — sober and polished.']],
        ['family' => 'Hanken Grotesk', 'category' => 'sans-serif', 'styles' => ['grotesk', 'sober', 'friendly'], 'roles' => ['heading', 'body'],
            'weights' => self::W_ALL, 'italic' => self::W_ALL,
            'subsets' => ['cyrillic-ext', 'latin', 'latin-ext', 'vietnamese'], 'fallback' => self::SANS,
            'note' => ['de' => 'Klare, leicht warme Grotesk – ein unaufdringlicher Allrounder für Text und Überschriften.', 'en' => 'A clear, slightly warm grotesque — an unobtrusive all-rounder for text and headings.']],
        ['family' => 'Schibsted Grotesk', 'category' => 'sans-serif', 'styles' => ['grotesk', 'editorial'], 'roles' => ['heading', 'body'],
            'weights' => [400, 500, 600, 700, 800, 900], 'italic' => [400, 500, 600, 700, 800, 900],
            'subsets' => ['latin', 'latin-ext'], 'fallback' => self::SANS,
            'note' => ['de' => 'Redaktionelle Grotesk aus dem Medienumfeld: kompakt, direkt, mit Charakter in großen Graden.', 'en' => 'An editorial grotesque from the news world: compact, direct, with character at large sizes.']],
        ['family' => 'Familjen Grotesk', 'category' => 'sans-serif', 'styles' => ['grotesk', 'editorial', 'experimental'], 'roles' => ['heading', 'body'],
            'weights' => [400, 500, 600, 700], 'italic' => [400, 500, 600, 700],
            'subsets' => ['latin', 'latin-ext', 'vietnamese'], 'fallback' => self::SANS,
            'note' => ['de' => 'Eigenwillige Grotesk aus einer Stockholmer Agentur – markant, mit redaktionellem Ton.', 'en' => 'An idiosyncratic grotesque from a Stockholm agency — distinctive, with an editorial tone.']],
        ['family' => 'Bricolage Grotesque', 'category' => 'sans-serif', 'styles' => ['grotesk', 'friendly', 'experimental'], 'roles' => ['heading'],
            'weights' => [200, 300, 400, 500, 600, 700, 800], 'italic' => [],
            'subsets' => ['latin', 'latin-ext', 'vietnamese'], 'fallback' => self::SANS,
            'note' => ['de' => 'Grotesk mit Eigenheiten und feinen Tintenfallen – freundlich, lebendig und unverwechselbar.', 'en' => 'A grotesque with quirks and subtle ink traps — friendly, lively and unmistakable.']],
        ['family' => 'Space Grotesk', 'category' => 'sans-serif', 'styles' => ['grotesk', 'technical', 'experimental'], 'roles' => ['heading', 'body'],
            'weights' => [300, 400, 500, 600, 700], 'italic' => [],
            'subsets' => ['latin', 'latin-ext', 'vietnamese'], 'fallback' => self::SANS,
            'note' => ['de' => 'Aus der Space Mono abgeleitete Grotesk mit eigenwilligen Details – technisch und markant.', 'en' => 'A grotesque derived from Space Mono with idiosyncratic details — technical and distinctive.']],
        ['family' => 'IBM Plex Sans', 'category' => 'sans-serif', 'styles' => ['grotesk', 'technical', 'sober'], 'roles' => ['heading', 'body'],
            'weights' => [100, 200, 300, 400, 500, 600, 700], 'italic' => [100, 200, 300, 400, 500, 600, 700],
            'subsets' => ['cyrillic', 'cyrillic-ext', 'greek', 'latin', 'latin-ext', 'vietnamese'], 'fallback' => self::SANS,
            'note' => ['de' => 'Technische Grotesk mit markanten Details, entworfen für IBM – ingenieurhaft und klar.', 'en' => 'A technical grotesque with distinctive details, designed for IBM — engineered and clear.']],
        ['family' => 'Archivo', 'category' => 'sans-serif', 'styles' => ['grotesk', 'technical'], 'roles' => ['heading', 'body'],
            'weights' => self::W_ALL, 'italic' => self::W_ALL,
            'subsets' => ['latin', 'latin-ext', 'vietnamese'], 'fallback' => self::SANS,
            'note' => ['de' => 'Kräftige Grotesk mit technischer Anmutung – stark in Überschriften und Tabellen.', 'en' => 'A sturdy grotesque with a technical feel — strong in headlines and tables.']],
        ['family' => 'Work Sans', 'category' => 'sans-serif', 'styles' => ['grotesk', 'friendly'], 'roles' => ['heading', 'body'],
            'weights' => self::W_ALL, 'italic' => self::W_ALL,
            'subsets' => ['latin', 'latin-ext', 'vietnamese'], 'fallback' => self::SANS,
            'note' => ['de' => 'Grotesk mit Anklängen an frühe Groteskschriften – in großen Graden markant, im Text sachlich.', 'en' => 'A grotesque with echoes of early grotesques — distinctive when large, matter-of-fact in text.']],
        ['family' => 'Public Sans', 'category' => 'sans-serif', 'styles' => ['grotesk', 'sober'], 'roles' => ['heading', 'body'],
            'weights' => self::W_ALL, 'italic' => self::W_ALL,
            'subsets' => ['latin', 'latin-ext', 'vietnamese'], 'fallback' => self::SANS,
            'note' => ['de' => 'Strenge, neutrale Grotesk aus einem öffentlichen Designsystem – verlässlich und unauffällig.', 'en' => 'A strict, neutral grotesque from a public-sector design system — dependable and unobtrusive.']],
        ['family' => 'Onest', 'category' => 'sans-serif', 'styles' => ['grotesk', 'friendly', 'sober'], 'roles' => ['heading', 'body'],
            'weights' => self::W_ALL, 'italic' => [],
            'subsets' => ['cyrillic', 'cyrillic-ext', 'latin', 'latin-ext', 'math', 'symbols', 'vietnamese'], 'fallback' => self::SANS,
            'note' => ['de' => 'Offene, freundliche Grotesk mit großer x-Höhe – sehr gut lesbar auf Bildschirmen.', 'en' => 'An open, friendly grotesque with a large x-height — very readable on screens.']],
        ['family' => 'Chivo', 'category' => 'sans-serif', 'styles' => ['grotesk', 'editorial'], 'roles' => ['heading', 'body'],
            'weights' => self::W_ALL, 'italic' => self::W_ALL,
            'subsets' => ['latin', 'latin-ext', 'vietnamese'], 'fallback' => self::SANS,
            'note' => ['de' => 'Grotesk mit kräftigen Schnitten und eigenständigen Details – für prägnante Überschriften.', 'en' => 'A grotesque with strong weights and distinctive details — for punchy headlines.']],
        ['family' => 'Libre Franklin', 'category' => 'sans-serif', 'styles' => ['grotesk', 'classic', 'sober'], 'roles' => ['heading', 'body'],
            'weights' => self::W_ALL, 'italic' => self::W_ALL,
            'subsets' => ['cyrillic', 'cyrillic-ext', 'latin', 'latin-ext', 'vietnamese'], 'fallback' => self::SANS,
            'note' => ['de' => 'Interpretation der Franklin Gothic – klassische amerikanische Grotesk, kräftig und sachlich.', 'en' => 'An interpretation of Franklin Gothic — a classic American grotesque, sturdy and sober.']],
        ['family' => 'Epilogue', 'category' => 'sans-serif', 'styles' => ['grotesk', 'editorial', 'experimental'], 'roles' => ['heading', 'body'],
            'weights' => self::W_ALL, 'italic' => self::W_ALL,
            'subsets' => ['latin', 'latin-ext', 'vietnamese'], 'fallback' => self::SANS,
            'note' => ['de' => 'Grotesk mit redaktionellem Anspruch und breitem Gewichtsspektrum – markant in fetten Schnitten.', 'en' => 'A grotesque with editorial ambition and a wide weight range — striking in heavy weights.']],
        ['family' => 'Karla', 'category' => 'sans-serif', 'styles' => ['grotesk', 'friendly'], 'roles' => ['heading', 'body'],
            'weights' => [200, 300, 400, 500, 600, 700, 800], 'italic' => [200, 300, 400, 500, 600, 700, 800],
            'subsets' => ['latin', 'latin-ext'], 'fallback' => self::SANS,
            'note' => ['de' => 'Grotesk mit leicht eigenwilligen Formen – freundlich, lässig und gut lesbar.', 'en' => 'A grotesque with slightly quirky shapes — friendly, relaxed and readable.']],
        ['family' => 'Roboto', 'category' => 'sans-serif', 'styles' => ['grotesk', 'sober'], 'roles' => ['heading', 'body'],
            'weights' => self::W_ALL, 'italic' => self::W_ALL,
            'subsets' => ['cyrillic', 'cyrillic-ext', 'greek', 'greek-ext', 'latin', 'latin-ext', 'math', 'symbols', 'vietnamese'], 'fallback' => self::SANS,
            'note' => ['de' => 'Mechanische Grotesk mit offenen Bögen – neutral und aus Android vertraut.', 'en' => 'A mechanical grotesque with open curves — neutral and familiar from Android.']],
        ['family' => 'Barlow', 'category' => 'sans-serif', 'styles' => ['grotesk', 'technical'], 'roles' => ['heading', 'body'],
            'weights' => self::W_ALL, 'italic' => self::W_ALL,
            'subsets' => ['latin', 'latin-ext', 'vietnamese'], 'fallback' => self::SANS,
            'note' => ['de' => 'Leicht gerundete Grotesk nach dem Vorbild von Verkehrsschildern – technisch, robust und klar.', 'en' => 'A slightly rounded grotesque modelled on road signage — technical, robust and clear.']],

        // Geometric sans
        ['family' => 'Manrope', 'category' => 'sans-serif', 'styles' => ['geometric', 'technical', 'sober'], 'roles' => ['heading', 'body'],
            'weights' => [200, 300, 400, 500, 600, 700, 800], 'italic' => [],
            'subsets' => ['cyrillic', 'cyrillic-ext', 'greek', 'latin', 'latin-ext', 'vietnamese'], 'fallback' => self::SANS_GEOMETRIC,
            'note' => ['de' => 'Moderne Grotesk mit geometrischem Einschlag – leicht schmal und präzise.', 'en' => 'A modern grotesque with a geometric touch — slightly narrow and precise.']],
        ['family' => 'Plus Jakarta Sans', 'category' => 'sans-serif', 'styles' => ['geometric', 'friendly', 'grotesk'], 'roles' => ['heading', 'body'],
            'weights' => [200, 300, 400, 500, 600, 700, 800], 'italic' => [200, 300, 400, 500, 600, 700, 800],
            'subsets' => ['cyrillic-ext', 'latin', 'latin-ext', 'vietnamese'], 'fallback' => self::SANS_GEOMETRIC,
            'note' => ['de' => 'Geometrisch und freundlich, mit offenen Formen – zeitgemäß, ohne kühl zu wirken.', 'en' => 'Geometric and friendly with open shapes — contemporary without feeling cold.']],
        ['family' => 'DM Sans', 'category' => 'sans-serif', 'styles' => ['geometric', 'friendly', 'sober'], 'roles' => ['heading', 'body'],
            'weights' => self::W_ALL, 'italic' => self::W_ALL,
            'subsets' => ['latin', 'latin-ext'], 'fallback' => self::SANS_GEOMETRIC,
            'note' => ['de' => 'Geringer Kontrast auf geometrischer Basis, auch klein gut lesbar – unaufgeregt und sympathisch.', 'en' => 'Low contrast on a geometric base, legible at small sizes — understated and likeable.']],
        ['family' => 'Figtree', 'category' => 'sans-serif', 'styles' => ['geometric', 'friendly'], 'roles' => ['heading', 'body'],
            'weights' => [300, 400, 500, 600, 700, 800, 900], 'italic' => [300, 400, 500, 600, 700, 800, 900],
            'subsets' => ['latin', 'latin-ext'], 'fallback' => self::SANS_GEOMETRIC,
            'note' => ['de' => 'Geometrische Sans mit weichen Übergängen – freundlich, klar und leicht.', 'en' => 'A geometric sans with soft transitions — friendly, clear and light.']],
        ['family' => 'Outfit', 'category' => 'sans-serif', 'styles' => ['geometric', 'friendly'], 'roles' => ['heading', 'body'],
            'weights' => self::W_ALL, 'italic' => [],
            'subsets' => ['latin', 'latin-ext'], 'fallback' => self::SANS_GEOMETRIC,
            'note' => ['de' => 'Reduzierte geometrische Sans mit runden Formen – modern und markenstark in Überschriften.', 'en' => 'A reduced geometric sans with round forms — modern and brand-forward in headlines.']],
        ['family' => 'Sora', 'category' => 'sans-serif', 'styles' => ['geometric', 'technical'], 'roles' => ['heading', 'body'],
            'weights' => [100, 200, 300, 400, 500, 600, 700, 800], 'italic' => [],
            'subsets' => ['latin', 'latin-ext'], 'fallback' => self::SANS_GEOMETRIC,
            'note' => ['de' => 'Geometrische Sans mit technischer Präzision, gebaut für digitale Produkte.', 'en' => 'A geometric sans with technical precision, built for digital products.']],
        ['family' => 'Albert Sans', 'category' => 'sans-serif', 'styles' => ['geometric', 'grotesk', 'sober'], 'roles' => ['heading', 'body'],
            'weights' => self::W_ALL, 'italic' => self::W_ALL,
            'subsets' => ['latin', 'latin-ext'], 'fallback' => self::SANS_GEOMETRIC,
            'note' => ['de' => 'Geometrische Grotesk mit skandinavischer Nüchternheit – klar und zeitlos.', 'en' => 'A geometric grotesque with Scandinavian restraint — clear and timeless.']],
        ['family' => 'Red Hat Display', 'category' => 'sans-serif', 'styles' => ['geometric', 'friendly', 'grotesk'], 'roles' => ['heading'],
            'weights' => [300, 400, 500, 600, 700, 800, 900], 'italic' => [300, 400, 500, 600, 700, 800, 900],
            'subsets' => ['latin', 'latin-ext'], 'fallback' => self::SANS_GEOMETRIC,
            'note' => ['de' => 'Freundliche, leicht geometrische Grotesk mit offenem Charakter – stark in Überschriften.', 'en' => 'A friendly, slightly geometric grotesque with an open character — strong in headings.']],
        ['family' => 'Urbanist', 'category' => 'sans-serif', 'styles' => ['geometric', 'sober'], 'roles' => ['heading', 'body'],
            'weights' => self::W_ALL, 'italic' => self::W_ALL,
            'subsets' => ['latin', 'latin-ext'], 'fallback' => self::SANS_GEOMETRIC,
            'note' => ['de' => 'Geometrische Sans, aus Kreis und Quadrat gebaut – aufgeräumt und modern.', 'en' => 'A geometric sans built from circle and square — tidy and modern.']],
        ['family' => 'Lexend', 'category' => 'sans-serif', 'styles' => ['geometric', 'friendly', 'sober'], 'roles' => ['heading', 'body'],
            'weights' => self::W_ALL, 'italic' => [],
            'subsets' => ['latin', 'latin-ext', 'vietnamese'], 'fallback' => self::SANS_GEOMETRIC,
            'note' => ['de' => 'Für leichteres Lesen entwickelt: großzügige Abstände, klare Formen, sehr zugänglich.', 'en' => 'Designed for easier reading: generous spacing, clear forms, very accessible.']],
        ['family' => 'Poppins', 'category' => 'sans-serif', 'styles' => ['geometric', 'friendly'], 'roles' => ['heading', 'body'],
            'weights' => self::W_ALL, 'italic' => self::W_ALL,
            'subsets' => ['devanagari', 'latin', 'latin-ext'], 'fallback' => self::SANS_GEOMETRIC,
            'note' => ['de' => 'Streng geometrische Sans mit runden Bögen – freundlich, gut erkennbar, weit verbreitet.', 'en' => 'A strictly geometric sans with round bowls — friendly, recognisable, widely used.']],
        ['family' => 'Montserrat', 'category' => 'sans-serif', 'styles' => ['geometric', 'classic'], 'roles' => ['heading', 'body'],
            'weights' => self::W_ALL, 'italic' => self::W_ALL,
            'subsets' => ['cyrillic', 'cyrillic-ext', 'latin', 'latin-ext', 'vietnamese'], 'fallback' => self::SANS_GEOMETRIC,
            'note' => ['de' => 'Breite, geometrische Sans nach dem Vorbild alter Stadtschilder – selbstbewusst in Überschriften.', 'en' => 'A wide geometric sans modelled on old urban signage — confident in headings.']],
        ['family' => 'Raleway', 'category' => 'sans-serif', 'styles' => ['elegant', 'geometric'], 'roles' => ['heading', 'body'],
            'weights' => self::W_ALL, 'italic' => self::W_ALL,
            'subsets' => ['cyrillic', 'cyrillic-ext', 'latin', 'latin-ext', 'vietnamese'], 'fallback' => self::SANS_GEOMETRIC,
            'note' => ['de' => 'Elegante, schlanke Sans – in leichten Schnitten besonders fein, in fetten plakativ.', 'en' => 'An elegant, slender sans — especially refined in light weights, poster-like in heavy ones.']],
        ['family' => 'Josefin Sans', 'category' => 'sans-serif', 'styles' => ['geometric', 'elegant'], 'roles' => ['heading'],
            'weights' => [100, 200, 300, 400, 500, 600, 700], 'italic' => [100, 200, 300, 400, 500, 600, 700],
            'subsets' => ['latin', 'latin-ext', 'vietnamese'], 'fallback' => self::SANS_GEOMETRIC,
            'note' => ['de' => 'Geometrisch, mit Vintage-Anmutung und niedriger x-Höhe – elegant und eigen.', 'en' => 'Geometric, with a vintage feel and a low x-height — elegant and distinctive.']],

        // Humanist and rounded sans
        ['family' => 'Open Sans', 'category' => 'sans-serif', 'styles' => ['humanist', 'sober', 'classic'], 'roles' => ['heading', 'body'],
            'weights' => [300, 400, 500, 600, 700, 800], 'italic' => [300, 400, 500, 600, 700, 800],
            'subsets' => ['cyrillic', 'cyrillic-ext', 'greek', 'greek-ext', 'hebrew', 'latin', 'latin-ext', 'math', 'symbols', 'vietnamese'], 'fallback' => self::SANS_HUMANIST,
            'note' => ['de' => 'Humanistische Allzweck-Sans mit offenen Formen – neutral, vertraut und sehr gut lesbar.', 'en' => 'A humanist all-purpose sans with open forms — neutral, familiar and very legible.']],
        ['family' => 'Lato', 'category' => 'sans-serif', 'styles' => ['humanist', 'friendly', 'classic'], 'roles' => ['heading', 'body'],
            'weights' => [100, 300, 400, 700, 900], 'italic' => [100, 300, 400, 700, 900],
            'subsets' => ['latin', 'latin-ext'], 'fallback' => self::SANS_HUMANIST,
            'note' => ['de' => 'Humanistische Sans mit warmem, rundem Charakter – seriös, aber nicht streng.', 'en' => 'A humanist sans with a warm, rounded character — serious but not stern.']],
        ['family' => 'Atkinson Hyperlegible', 'category' => 'sans-serif', 'styles' => ['humanist', 'sober', 'friendly'], 'roles' => ['heading', 'body'],
            'weights' => [400, 700], 'italic' => [400, 700],
            'subsets' => ['latin', 'latin-ext'], 'fallback' => self::SANS_HUMANIST,
            'note' => ['de' => 'Für bestmögliche Erkennbarkeit entworfen – unverwechselbare Buchstabenformen, sehr barrierearm.', 'en' => 'Designed for maximum legibility — unmistakable letterforms, highly accessible.']],
        ['family' => 'Nunito Sans', 'category' => 'sans-serif', 'styles' => ['humanist', 'friendly', 'sober'], 'roles' => ['heading', 'body'],
            'weights' => [200, 300, 400, 500, 600, 700, 800, 900], 'italic' => [200, 300, 400, 500, 600, 700, 800, 900],
            'subsets' => ['cyrillic', 'cyrillic-ext', 'latin', 'latin-ext', 'vietnamese'], 'fallback' => self::SANS_HUMANIST,
            'note' => ['de' => 'Ausgewogene, freundliche Sans ohne die Rundungen der Nunito – angenehm in langen Texten.', 'en' => 'A balanced, friendly sans without Nunito\'s rounded terminals — comfortable in long texts.']],
        ['family' => 'Mulish', 'category' => 'sans-serif', 'styles' => ['sober', 'friendly', 'humanist'], 'roles' => ['heading', 'body'],
            'weights' => [200, 300, 400, 500, 600, 700, 800, 900], 'italic' => [200, 300, 400, 500, 600, 700, 800, 900],
            'subsets' => ['cyrillic', 'cyrillic-ext', 'latin', 'latin-ext', 'vietnamese'], 'fallback' => self::SANS_HUMANIST,
            'note' => ['de' => 'Minimalistische Sans mit klaren Linien – zurückhaltend und gut lesbar.', 'en' => 'A minimalist sans with clean lines — restrained and readable.']],
        ['family' => 'Nunito', 'category' => 'sans-serif', 'styles' => ['rounded', 'friendly'], 'roles' => ['heading', 'body'],
            'weights' => [200, 300, 400, 500, 600, 700, 800, 900], 'italic' => [200, 300, 400, 500, 600, 700, 800, 900],
            'subsets' => ['cyrillic', 'cyrillic-ext', 'latin', 'latin-ext', 'vietnamese'], 'fallback' => self::SANS_ROUNDED,
            'note' => ['de' => 'Sans mit abgerundeten Strichenden – weich, zugänglich und freundlich.', 'en' => 'A sans with rounded terminals — soft, approachable and friendly.']],
        ['family' => 'Rubik', 'category' => 'sans-serif', 'styles' => ['rounded', 'friendly'], 'roles' => ['heading', 'body'],
            'weights' => [300, 400, 500, 600, 700, 800, 900], 'italic' => [300, 400, 500, 600, 700, 800, 900],
            'subsets' => ['arabic', 'cyrillic', 'cyrillic-ext', 'hebrew', 'latin', 'latin-ext'], 'fallback' => self::SANS_ROUNDED,
            'note' => ['de' => 'Sans mit leicht gerundeten Ecken – weich, freundlich und kompakt.', 'en' => 'A sans with slightly rounded corners — soft, friendly and compact.']],
        ['family' => 'Quicksand', 'category' => 'sans-serif', 'styles' => ['rounded', 'geometric', 'friendly'], 'roles' => ['heading'],
            'weights' => [300, 400, 500, 600, 700], 'italic' => [],
            'subsets' => ['latin', 'latin-ext', 'vietnamese'], 'fallback' => self::SANS_ROUNDED,
            'note' => ['de' => 'Runde, geometrische Sans mit leichtem Duktus – verspielt und freundlich.', 'en' => 'A rounded geometric sans with a light touch — playful and friendly.']],

        // Condensed and display
        ['family' => 'Barlow Condensed', 'category' => 'sans-serif', 'styles' => ['condensed', 'technical', 'grotesk'], 'roles' => ['heading'],
            'weights' => self::W_ALL, 'italic' => self::W_ALL,
            'subsets' => ['latin', 'latin-ext', 'vietnamese'], 'fallback' => self::SANS_CONDENSED,
            'note' => ['de' => 'Die schmale Barlow: platzsparend und kräftig für Kennzahlen, Labels und Überschriften.', 'en' => 'The condensed Barlow: space-saving and strong for figures, labels and headings.']],
        ['family' => 'Oswald', 'category' => 'sans-serif', 'styles' => ['condensed', 'grotesk', 'classic'], 'roles' => ['heading'],
            'weights' => [200, 300, 400, 500, 600, 700], 'italic' => [],
            'subsets' => ['cyrillic', 'cyrillic-ext', 'latin', 'latin-ext', 'vietnamese'], 'fallback' => self::SANS_CONDENSED,
            'note' => ['de' => 'Schmale Grotesk in der Tradition klassischer Plakatschriften – kraftvoll in Versalien.', 'en' => 'A condensed grotesque in the tradition of classic poster type — powerful in capitals.']],
        ['family' => 'Anton', 'category' => 'display', 'styles' => ['condensed', 'experimental'], 'roles' => ['heading'],
            'weights' => [400], 'italic' => [],
            'subsets' => ['latin', 'latin-ext', 'vietnamese'], 'fallback' => self::SANS_IMPACT,
            'note' => ['de' => 'Sehr schmale, fette Display-Grotesk – maximale Wirkung für kurze Überschriften.', 'en' => 'A very condensed, heavy display grotesque — maximum impact for short headlines.']],
        ['family' => 'Syne', 'category' => 'display', 'styles' => ['experimental', 'geometric'], 'roles' => ['heading'],
            'weights' => [400, 500, 600, 700, 800], 'italic' => [],
            'subsets' => ['greek', 'latin', 'latin-ext'], 'fallback' => self::SANS,
            'note' => ['de' => 'Expressive Display-Schrift, die in den schweren Schnitten immer breiter wird – für mutige Auftritte.', 'en' => 'An expressive display face that grows wider in its heavier weights — for bold statements.']],
        ['family' => 'Unbounded', 'category' => 'display', 'styles' => ['experimental', 'geometric', 'rounded'], 'roles' => ['heading'],
            'weights' => [200, 300, 400, 500, 600, 700, 800, 900], 'italic' => [],
            'subsets' => ['cyrillic', 'cyrillic-ext', 'latin', 'latin-ext', 'vietnamese'], 'fallback' => self::SANS_GEOMETRIC,
            'note' => ['de' => 'Breite, geometrische Display-Schrift mit runden Formen – laut, verspielt und plakativ.', 'en' => 'A wide, geometric display face with rounded forms — loud, playful and poster-like.']],

        // Serifs
        ['family' => 'Fraunces', 'category' => 'serif', 'styles' => ['editorial', 'friendly', 'experimental'], 'roles' => ['heading', 'body'],
            'weights' => self::W_ALL, 'italic' => self::W_ALL,
            'subsets' => ['latin', 'latin-ext', 'vietnamese'], 'fallback' => self::SERIF,
            'note' => ['de' => 'Weiche Old-Style-Antiqua mit Eigenheiten – warm, verspielt und redaktionell.', 'en' => 'A soft, wonky Old Style serif — warm, playful and editorial.']],
        ['family' => 'Newsreader', 'category' => 'serif', 'styles' => ['editorial', 'classic'], 'roles' => ['heading', 'body'],
            'weights' => [200, 300, 400, 500, 600, 700, 800], 'italic' => [200, 300, 400, 500, 600, 700, 800],
            'subsets' => ['latin', 'latin-ext', 'vietnamese'], 'fallback' => self::SERIF,
            'note' => ['de' => 'Für das Lesen am Bildschirm gezeichnete Zeitungsantiqua – ruhig und redaktionell.', 'en' => 'A news serif drawn for reading on screen — calm and editorial.']],
        ['family' => 'Instrument Serif', 'category' => 'serif', 'styles' => ['editorial', 'elegant', 'condensed'], 'roles' => ['heading'],
            'weights' => [400], 'italic' => [400],
            'subsets' => ['latin', 'latin-ext'], 'fallback' => self::SERIF_DIDONE,
            'note' => ['de' => 'Schmale, kontrastreiche Display-Antiqua – elegant, zeitgemäß und redaktionell.', 'en' => 'A condensed, high-contrast display serif — elegant, contemporary and editorial.']],
        ['family' => 'DM Serif Display', 'category' => 'serif', 'styles' => ['elegant', 'editorial', 'classic'], 'roles' => ['heading'],
            'weights' => [400], 'italic' => [400],
            'subsets' => ['latin', 'latin-ext'], 'fallback' => self::SERIF_DIDONE,
            'note' => ['de' => 'Kontrastreiche Display-Antiqua mit weichen Rundungen – elegant in großen Überschriften.', 'en' => 'A high-contrast display serif with soft curves — elegant in large headlines.']],
        ['family' => 'DM Serif Text', 'category' => 'serif', 'styles' => ['editorial', 'classic'], 'roles' => ['heading', 'body'],
            'weights' => [400], 'italic' => [400],
            'subsets' => ['latin', 'latin-ext'], 'fallback' => self::SERIF,
            'note' => ['de' => 'Die Textvariante der DM Serif – kontrastreich und dennoch für kurze Texte geeignet.', 'en' => 'The text cut of DM Serif — high contrast yet suited to short passages.']],
        ['family' => 'Playfair Display', 'category' => 'serif', 'styles' => ['elegant', 'editorial', 'classic'], 'roles' => ['heading'],
            'weights' => [400, 500, 600, 700, 800, 900], 'italic' => [400, 500, 600, 700, 800, 900],
            'subsets' => ['cyrillic', 'latin', 'latin-ext', 'vietnamese'], 'fallback' => self::SERIF_DIDONE,
            'note' => ['de' => 'Kontrastreiche Übergangsantiqua für große Grade – elegant und klassisch.', 'en' => 'A high-contrast transitional serif for large sizes — elegant and classic.']],
        ['family' => 'Bodoni Moda', 'category' => 'serif', 'styles' => ['elegant', 'classic'], 'roles' => ['heading'],
            'weights' => [400, 500, 600, 700, 800, 900], 'italic' => [400, 500, 600, 700, 800, 900],
            'subsets' => ['latin', 'latin-ext', 'math', 'symbols'], 'fallback' => self::SERIF_DIDONE,
            'note' => ['de' => 'Bodoni-Revival mit starkem Kontrast und optischen Größen – mondän und luxuriös.', 'en' => 'A Bodoni revival with strong contrast and optical sizes — glamorous and luxurious.']],
        ['family' => 'Cormorant Garamond', 'category' => 'serif', 'styles' => ['elegant', 'classic'], 'roles' => ['heading'],
            'weights' => [300, 400, 500, 600, 700], 'italic' => [300, 400, 500, 600, 700],
            'subsets' => ['cyrillic', 'cyrillic-ext', 'latin', 'latin-ext', 'vietnamese'], 'fallback' => self::SERIF_OLDSTYLE,
            'note' => ['de' => 'Garamond für große Grade mit feinen Details – luxuriös und elegant.', 'en' => 'A display Garamond with delicate details — luxurious and elegant.']],
        ['family' => 'EB Garamond', 'category' => 'serif', 'styles' => ['classic', 'elegant', 'editorial'], 'roles' => ['heading', 'body'],
            'weights' => [400, 500, 600, 700, 800], 'italic' => [400, 500, 600, 700, 800],
            'subsets' => ['cyrillic', 'cyrillic-ext', 'greek', 'greek-ext', 'latin', 'latin-ext', 'vietnamese'], 'fallback' => self::SERIF_OLDSTYLE,
            'note' => ['de' => 'Garamond-Revival mit feiner Renaissance-Anmutung – zeitlos und literarisch.', 'en' => 'A Garamond revival with a fine Renaissance feel — timeless and literary.']],
        ['family' => 'Libre Baskerville', 'category' => 'serif', 'styles' => ['classic', 'editorial'], 'roles' => ['heading', 'body'],
            'weights' => [400, 500, 600, 700], 'italic' => [400, 500, 600, 700],
            'subsets' => ['latin', 'latin-ext'], 'fallback' => self::SERIF,
            'note' => ['de' => 'Baskerville-Interpretation für den Bildschirm – klassisch, seriös und gut lesbar.', 'en' => 'A Baskerville interpretation for the screen — classic, serious and readable.']],
        ['family' => 'Lora', 'category' => 'serif', 'styles' => ['classic', 'editorial', 'friendly'], 'roles' => ['heading', 'body'],
            'weights' => [400, 500, 600, 700], 'italic' => [400, 500, 600, 700],
            'subsets' => ['cyrillic', 'cyrillic-ext', 'latin', 'latin-ext', 'math', 'symbols', 'vietnamese'], 'fallback' => self::SERIF,
            'note' => ['de' => 'Gut ausbalancierte Antiqua mit kalligrafischen Wurzeln – für Text wie Überschrift.', 'en' => 'A well-balanced serif with calligraphic roots — for body text and headings alike.']],
        ['family' => 'Merriweather', 'category' => 'serif', 'styles' => ['classic', 'sober', 'editorial'], 'roles' => ['heading', 'body'],
            'weights' => [300, 400, 500, 600, 700, 800, 900], 'italic' => [300, 400, 500, 600, 700, 800, 900],
            'subsets' => ['cyrillic', 'cyrillic-ext', 'latin', 'latin-ext', 'vietnamese'], 'fallback' => self::SERIF,
            'note' => ['de' => 'Kräftige Antiqua für das Lesen am Bildschirm – robust, sachlich und vertrauenswürdig.', 'en' => 'A sturdy serif for reading on screen — robust, sober and trustworthy.']],
        ['family' => 'Crimson Pro', 'category' => 'serif', 'styles' => ['classic', 'editorial'], 'roles' => ['heading', 'body'],
            'weights' => [200, 300, 400, 500, 600, 700, 800, 900], 'italic' => [200, 300, 400, 500, 600, 700, 800, 900],
            'subsets' => ['latin', 'latin-ext', 'vietnamese'], 'fallback' => self::SERIF_OLDSTYLE,
            'note' => ['de' => 'Klassische Buchantiqua mit ruhigem Grauwert – ideal für lange Texte.', 'en' => 'A classic book serif with an even texture — ideal for long reads.']],
        ['family' => 'Spectral', 'category' => 'serif', 'styles' => ['elegant', 'editorial'], 'roles' => ['heading', 'body'],
            'weights' => [200, 300, 400, 500, 600, 700, 800], 'italic' => [200, 300, 400, 500, 600, 700, 800],
            'subsets' => ['cyrillic', 'cyrillic-ext', 'latin', 'latin-ext', 'vietnamese'], 'fallback' => self::SERIF,
            'note' => ['de' => 'Schlanke, kühle Antiqua für den Bildschirm – elegant und präzise.', 'en' => 'A slender, cool serif for screens — elegant and precise.']],
        ['family' => 'Literata', 'category' => 'serif', 'styles' => ['editorial', 'classic', 'sober'], 'roles' => ['heading', 'body'],
            'weights' => [200, 300, 400, 500, 600, 700, 800, 900], 'italic' => [200, 300, 400, 500, 600, 700, 800, 900],
            'subsets' => ['cyrillic', 'cyrillic-ext', 'greek', 'greek-ext', 'latin', 'latin-ext', 'vietnamese'], 'fallback' => self::SERIF,
            'note' => ['de' => 'Für das Lesen auf Geräten entwickelte Textantiqua – angenehm in langen Texten, seriös im Ton.', 'en' => 'A text serif developed for reading on devices — comfortable in long texts, serious in tone.']],
        ['family' => 'IBM Plex Serif', 'category' => 'serif', 'styles' => ['technical', 'editorial', 'sober'], 'roles' => ['heading', 'body'],
            'weights' => [100, 200, 300, 400, 500, 600, 700], 'italic' => [100, 200, 300, 400, 500, 600, 700],
            'subsets' => ['cyrillic', 'cyrillic-ext', 'latin', 'latin-ext', 'vietnamese'], 'fallback' => self::SERIF,
            'note' => ['de' => 'Die technische Antiqua der Plex-Familie – sachlich, klar und gut kombinierbar.', 'en' => 'The technical serif of the Plex family — matter-of-fact, clear and easy to pair.']],
        ['family' => 'Young Serif', 'category' => 'serif', 'styles' => ['editorial', 'friendly', 'classic'], 'roles' => ['heading'],
            'weights' => [400], 'italic' => [],
            'subsets' => ['latin', 'latin-ext'], 'fallback' => self::SERIF,
            'note' => ['de' => 'Kräftige Old-Style-Antiqua mit weichem Kontrast – warm und einprägsam in Überschriften.', 'en' => 'A heavy Old Style serif with soft contrast — warm and memorable in headings.']],
        ['family' => 'Gloock', 'category' => 'serif', 'styles' => ['editorial', 'elegant', 'experimental'], 'roles' => ['heading'],
            'weights' => [400], 'italic' => [],
            'subsets' => ['cyrillic-ext', 'latin', 'latin-ext'], 'fallback' => self::SERIF_DIDONE,
            'note' => ['de' => 'Kontrastreiche, kräftige Display-Antiqua – ausdrucksstark und redaktionell.', 'en' => 'A high-contrast, heavy display serif — expressive and editorial.']],

        // Monospace
        ['family' => 'JetBrains Mono', 'category' => 'monospace', 'styles' => ['technical', 'sober'], 'roles' => ['mono'],
            'weights' => [100, 200, 300, 400, 500, 600, 700, 800], 'italic' => [100, 200, 300, 400, 500, 600, 700, 800],
            'subsets' => ['cyrillic', 'cyrillic-ext', 'greek', 'latin', 'latin-ext', 'vietnamese'], 'fallback' => self::MONO,
            'note' => ['de' => 'Monospace für Entwickler mit großer x-Höhe – klar für Code, Daten und Labels.', 'en' => 'A developer monospace with a tall x-height — clear for code, data and labels.']],
        ['family' => 'IBM Plex Mono', 'category' => 'monospace', 'styles' => ['technical', 'sober'], 'roles' => ['mono'],
            'weights' => [100, 200, 300, 400, 500, 600, 700], 'italic' => [100, 200, 300, 400, 500, 600, 700],
            'subsets' => ['cyrillic', 'cyrillic-ext', 'latin', 'latin-ext', 'vietnamese'], 'fallback' => self::MONO,
            'note' => ['de' => 'Die Monospace der Plex-Familie – für Code, Kennzahlen und technische Beschriftungen.', 'en' => 'The monospace of the Plex family — for code, figures and technical labels.']],
        ['family' => 'Geist Mono', 'category' => 'monospace', 'styles' => ['technical', 'sober'], 'roles' => ['mono'],
            'weights' => self::W_ALL, 'italic' => self::W_ALL,
            'subsets' => ['cyrillic', 'cyrillic-ext', 'latin', 'latin-ext', 'symbols2', 'vietnamese'], 'fallback' => self::MONO,
            'note' => ['de' => 'Die Monospace zur Geist – ruhig und gut lesbar für Code und Daten.', 'en' => 'The monospace companion to Geist — calm and readable for code and data.']],
        ['family' => 'DM Mono', 'category' => 'monospace', 'styles' => ['technical', 'friendly'], 'roles' => ['mono'],
            'weights' => [300, 400, 500], 'italic' => [300, 400, 500],
            'subsets' => ['latin', 'latin-ext'], 'fallback' => self::MONO,
            'note' => ['de' => 'Leichte, freundliche Monospace der DM-Familie – dezent für Labels und Zahlen.', 'en' => 'A light, friendly monospace from the DM family — subtle for labels and figures.']],
        ['family' => 'Space Mono', 'category' => 'monospace', 'styles' => ['technical', 'experimental'], 'roles' => ['mono'],
            'weights' => [400, 700], 'italic' => [400, 700],
            'subsets' => ['latin', 'latin-ext', 'vietnamese'], 'fallback' => self::MONO,
            'note' => ['de' => 'Eigenwillige, geometrische Monospace mit Retro-Charakter – für technische Akzente.', 'en' => 'A quirky geometric monospace with retro character — for technical accents.']],
    ];

    /**
     * Families the font library has always offered whose names break the
     * unquoted-name rule. They stay importable into a workspace library;
     * the wizard never proposes them.
     *
     * @var list<array<string, mixed>>
     */
    private const LIBRARY_ONLY = [
        ['family' => 'Source Sans 3', 'category' => 'sans-serif', 'styles' => ['humanist', 'sober'], 'roles' => ['heading', 'body'],
            'weights' => [200, 300, 400, 500, 600, 700, 800, 900], 'italic' => [200, 300, 400, 500, 600, 700, 800, 900],
            'subsets' => ['cyrillic', 'cyrillic-ext', 'greek', 'greek-ext', 'latin', 'latin-ext', 'vietnamese'], 'fallback' => self::SANS_HUMANIST,
            'note' => ['de' => 'Humanistische Allzweck-Sans. Nur für die Schriftbibliothek: Der Name enthält ein Wort, das mit einer Ziffer beginnt.', 'en' => 'A humanist all-purpose sans. Library only: its name contains a word that starts with a digit.']],
    ];

    /** @var array<string, list<array<string, mixed>>> */
    private static array $cache = [];

    /**
     * Every curated family, in catalogue order.
     *
     * @return list<array{
     *   family: string, category: string, styles: list<string>, roles: list<string>, weights: list<int>,
     *   italic: list<int>, subsets: list<string>, fallback: string, note: array{de: string, en: string},
     *   variants: list<string>, curated: bool
     * }>
     */
    public static function all(): array
    {
        return self::$cache['curated'] ??= array_map(static fn (array $entry): array => self::entry($entry, true), self::FAMILIES);
    }

    /**
     * The curated families plus the library-only ones — what the font
     * library may import.
     *
     * @return list<array<string, mixed>>
     */
    public static function importable(): array
    {
        return self::$cache['importable'] ??= [
            ...self::all(),
            ...array_map(static fn (array $entry): array => self::entry($entry, false), self::LIBRARY_ONLY),
        ];
    }

    /** @return list<string> */
    public static function families(): array
    {
        return array_column(self::all(), 'family');
    }

    /** A curated family by name (case-insensitive), or null. */
    public static function find(string $family): ?array
    {
        return self::lookup(self::all(), $family);
    }

    /** A curated or library-only family by name (case-insensitive), or null. */
    public static function findImportable(string $family): ?array
    {
        return self::lookup(self::importable(), $family);
    }

    public static function has(string $family): bool
    {
        return self::find($family) !== null;
    }

    /**
     * Families matching a name query and optional filters, best match first:
     * the exact name, then names starting with the query, then names with a
     * word starting with it, then any other containing name — each group in
     * catalogue order. An empty query keeps catalogue order.
     *
     * @return list<array<string, mixed>>
     */
    public static function search(string $query = '', ?string $style = null, ?string $category = null, ?string $role = null, int $limit = 0, bool $includeLibraryOnly = false): array
    {
        $query = mb_strtolower(trim($query));
        $ranked = [];
        foreach ($includeLibraryOnly ? self::importable() : self::all() as $position => $entry) {
            if ($style !== null && $style !== '' && !in_array($style, $entry['styles'], true)) {
                continue;
            }
            if ($category !== null && $category !== '' && $entry['category'] !== $category) {
                continue;
            }
            if ($role !== null && $role !== '' && !in_array($role, $entry['roles'], true)) {
                continue;
            }
            $rank = self::rank(mb_strtolower($entry['family']), $query);
            if ($rank === null) {
                continue;
            }
            $ranked[] = [$rank, $position, $entry];
        }
        usort($ranked, static fn (array $a, array $b): int => [$a[0], $a[1]] <=> [$b[0], $b[1]]);
        $result = array_column($ranked, 2);

        return $limit > 0 ? array_slice($result, 0, $limit) : $result;
    }

    /**
     * The weights of a family closest to the wanted ones, without
     * duplicates, ascending — what a plan imports when a direction asks for
     * 400/500/600/700 and the family is cut only at 400.
     *
     * @param list<int> $wanted
     * @return list<int>
     */
    public static function nearestWeights(string $family, array $wanted, bool $italic = false): array
    {
        $entry = self::findImportable($family);
        $available = $entry === null ? [] : ($italic ? $entry['italic'] : $entry['weights']);
        if ($available === []) {
            return [];
        }
        $result = [];
        foreach ($wanted as $weight) {
            $weight = (int) $weight;
            $best = $available[0];
            foreach ($available as $candidate) {
                $delta = abs($candidate - $weight) <=> abs($best - $weight);
                // On a tie the heavier cut wins: a 500 asked of 400/600 reads as emphasis.
                if ($delta < 0 || ($delta === 0 && $candidate > $best)) {
                    $best = $candidate;
                }
            }
            $result[$best] = $best;
        }
        ksort($result);

        return array_values($result);
    }

    /** The family followed by its fallback stack, ready for a theme font token. */
    public static function stack(string $family): string
    {
        $entry = self::find($family);

        return $entry === null ? $family : $entry['family'] . ', ' . $entry['fallback'];
    }

    /** A file-system and URL safe slug: "IBM Plex Sans" → "ibm-plex-sans". */
    public static function slug(string $family): string
    {
        return trim((string) preg_replace('/[^a-z0-9]+/', '-', strtolower($family)), '-');
    }

    /**
     * Whether a family name can be written unquoted in a CSS font stack:
     * letters, digits, spaces and hyphens only, and no word starting with a
     * digit.
     */
    public static function isUnquotedSafe(string $family): bool
    {
        return preg_match('/^[A-Za-z][A-Za-z0-9 -]{0,99}$/', $family) === 1 && preg_match('/(^|[\s-])\d/', $family) !== 1;
    }

    /**
     * @param array<string, mixed> $entry
     * @return array<string, mixed>
     */
    private static function entry(array $entry, bool $curated): array
    {
        $variants = array_map('strval', $entry['weights']);
        foreach ($entry['italic'] as $weight) {
            $variants[] = $weight . 'italic';
        }

        return [
            'family' => $entry['family'],
            'category' => $entry['category'],
            'styles' => $entry['styles'],
            'roles' => $entry['roles'],
            'weights' => $entry['weights'],
            'italic' => $entry['italic'],
            'subsets' => $entry['subsets'],
            'fallback' => $entry['fallback'],
            'note' => $entry['note'],
            'variants' => $variants,
            'curated' => $curated,
        ];
    }

    /** @param list<array<string, mixed>> $entries */
    private static function lookup(array $entries, string $family): ?array
    {
        $family = trim($family);
        foreach ($entries as $entry) {
            if (strcasecmp($entry['family'], $family) === 0) {
                return $entry;
            }
        }

        return null;
    }

    private static function rank(string $name, string $query): ?int
    {
        if ($query === '') {
            return 3;
        }
        if ($name === $query) {
            return 0;
        }
        if (str_starts_with($name, $query)) {
            return 1;
        }
        if (str_contains(' ' . $name, ' ' . $query)) {
            return 2;
        }

        return str_contains($name, $query) ? 3 : null;
    }
}
