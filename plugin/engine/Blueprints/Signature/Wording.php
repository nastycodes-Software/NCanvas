<?php

declare(strict_types=1);

// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Messages are sent as JSON and escaped where they are shown.

namespace NCanvas\Engine\Blueprints\Signature;

/**
 * The words every website needs whatever its trade: the names of its controls
 * and the structure of its legal pages.
 */
final class Wording
{
    /** @var array<string, array{de: string, en: string}> */
    private const UI = [
        'skip_link' => ['de' => 'Zum Inhalt springen', 'en' => 'Skip to content'],
        'home_link' => ['de' => 'Zur Startseite', 'en' => 'Home'],
        'open_menu' => ['de' => 'Menü öffnen', 'en' => 'Open menu'],
        'language' => ['de' => 'Sprache', 'en' => 'Language'],
        'theme_dark' => ['de' => 'Dunkler Modus', 'en' => 'Dark mode'],
        'theme_light' => ['de' => 'Heller Modus', 'en' => 'Light mode'],
        'scroll_region' => ['de' => 'Seitlich scrollbarer Bereich', 'en' => 'Horizontally scrollable area'],
        'menu' => ['de' => 'Menü', 'en' => 'Menu'],
        // The contact details, named by the fact they show.
        'address' => ['de' => 'Adresse', 'en' => 'Address'],
        'phone' => ['de' => 'Telefon', 'en' => 'Phone'],
        'email' => ['de' => 'E-Mail', 'en' => 'E-mail'],
        'hours' => ['de' => 'Erreichbar', 'en' => 'Hours'],
        'opening_hours' => ['de' => 'Öffnungszeiten', 'en' => 'Opening hours'],
        'motion_pause' => ['de' => 'Bewegung anhalten', 'en' => 'Pause motion'],
        'motion_play' => ['de' => 'Bewegung fortsetzen', 'en' => 'Resume motion'],
    ];

    /**
     * A structure to complete, not legal advice: every bracket is the owner's
     * to fill or to delete.
     *
     * @var array<string, list<array{de: string, en: string}>>
     */
    private const LEGAL = [
        'imprint' => [
            [
                'de' => "Angaben gemäß § 5 DDG\n[Firmenname] [Rechtsform]\n[Straße Hausnummer]\n[PLZ Ort]\n\nVertreten durch: [Vor- und Nachname der vertretungsberechtigten Person, z. B. der Geschäftsführung]",
                'en' => "Provider of this website\n[Company name] [legal form]\n[Street and number]\n[Postcode and city]\n[Country]\n\nRepresented by: [Name of the person authorised to represent the company, e.g. the managing director]",
            ],
            [
                'de' => "Kontakt\nTelefon: [Telefonnummer]\nE-Mail: [E-Mail-Adresse]\n\nRegistereintrag (falls vorhanden)\nRegistergericht: [Amtsgericht]\nRegisternummer: [z. B. HRB …]\n\nUmsatzsteuer-Identifikationsnummer gemäß § 27a UStG: [USt-IdNr.]\nWirtschafts-Identifikationsnummer gemäß § 139c AO: [W-IdNr., falls vorhanden]",
                'en' => "Contact\nPhone: [Phone number]\nE-mail: [E-mail address]\n\nRegister entry (if any)\nRegister court: [Court]\nRegistration number: [Number]\n\nVAT identification number: [VAT ID, if any]",
            ],
            [
                'de' => "Berufsrechtliche Angaben (nur für reglementierte Berufe)\nBerufsbezeichnung: [Berufsbezeichnung], verliehen in [Staat]\nZuständige Kammer: [Name und Anschrift der Kammer]\nBerufsrechtliche Regelungen: [Bezeichnung der Regelungen und wo sie zu finden sind]\nAufsichtsbehörde: [falls Ihre Tätigkeit einer Zulassung bedarf]\nBerufshaftpflichtversicherung: [Versicherer, Anschrift, räumlicher Geltungsbereich – falls vorgeschrieben]\n\nVerantwortlich für den Inhalt nach § 18 Abs. 2 MStV (nur bei journalistisch-redaktionellen Inhalten, etwa einem Blog)\n[Vor- und Nachname], [Anschrift]",
                'en' => "Professional information (regulated professions only)\nProfessional title: [Title], awarded in [country]\nProfessional body: [Name and address of the chamber]\nProfessional rules: [Name of the rules and where to find them]\nSupervisory authority: [if your activity requires a licence]\nProfessional liability insurance: [Insurer, address, territorial scope – if required]\n\nResponsible for editorial content (only for journalistic content such as a blog)\n[Name], [address]",
            ],
            [
                'de' => "Verbraucherstreitbeilegung\n[Geben Sie an, ob Sie bereit oder verpflichtet sind, an Streitbeilegungsverfahren vor einer Verbraucherschlichtungsstelle teilzunehmen (§ 36 VSBG). Kleinere Unternehmen sind von dieser Hinweispflicht unter bestimmten Voraussetzungen ausgenommen.]\n\nHinweis: Diese Vorlage zeigt die übliche Gliederung eines Impressums und ersetzt keine Rechtsberatung. Prüfen Sie, welche Angaben für Ihr Unternehmen gelten, streichen Sie, was nicht zutrifft, und entfernen Sie diesen Hinweis vor der Veröffentlichung.",
                'en' => "Consumer dispute resolution\n[State whether you are willing or obliged to take part in dispute resolution proceedings before a consumer arbitration board.]\n\nNote: This template shows the usual structure of a legal notice. For a business based in Germany, the details required by § 5 DDG apply. It is not legal advice: check which details apply to you, delete what does not, and remove this note before publishing.",
            ],
        ],
        'privacy' => [
            [
                'de' => "Verantwortliche Stelle\n[Firmenname] [Rechtsform]\n[Straße Hausnummer], [PLZ Ort]\nE-Mail: [E-Mail-Adresse]\n\nDatenschutzbeauftragte Person (falls benannt): [Name und Kontaktdaten]\n\nDiese Erklärung informiert Sie darüber, welche personenbezogenen Daten beim Besuch dieser Website verarbeitet werden, zu welchem Zweck und auf welcher Rechtsgrundlage.",
                'en' => "Controller\n[Company name] [legal form]\n[Street and number], [postcode and city]\nE-mail: [E-mail address]\n\nData protection officer (if appointed): [Name and contact details]\n\nThis policy explains which personal data is processed when you visit this website, for what purpose and on what legal basis.",
            ],
            [
                'de' => "Hosting und Server-Protokolle\n[Nennen Sie Ihren Hosting-Anbieter und dessen Sitz.] Beim Aufruf der Website werden technisch notwendige Daten wie IP-Adresse, Datum und Uhrzeit, die aufgerufene Seite und Angaben zum Browser verarbeitet, um die Website bereitzustellen und ihre Sicherheit zu gewährleisten (Art. 6 Abs. 1 lit. f DSGVO). [Geben Sie an, wie lange diese Protokolle gespeichert werden.]\n\nKontaktformular und E-Mail\nWenn Sie uns schreiben, verarbeiten wir Ihre Angaben, um Ihre Anfrage zu beantworten (Art. 6 Abs. 1 lit. b oder lit. f DSGVO). [Geben Sie an, wie lange Anfragen gespeichert und wann sie gelöscht werden.]",
                'en' => "Hosting and server logs\n[Name your hosting provider and where it is based.] When you open the website, technically necessary data such as your IP address, date and time, the page requested and browser details is processed to provide the website and keep it secure (Art. 6(1)(f) GDPR). [State how long these logs are kept.]\n\nContact form and e-mail\nWhen you write to us, we process your details to answer your enquiry (Art. 6(1)(b) or (f) GDPR). [State how long enquiries are kept and when they are deleted.]",
            ],
            [
                'de' => "Cookies und eingebundene Dienste\n[Führen Sie alle Cookies, Analysewerkzeuge, Karten, Schriften oder Videos von Drittanbietern auf, die Ihre Website einsetzt – jeweils mit Anbieter, Zweck, Rechtsgrundlage und Speicherdauer. Setzt die Website nur technisch notwendige Cookies, halten Sie das hier fest.]\n\nEmpfänger und Übermittlung in Drittländer\n[Nennen Sie Dienstleister, die in Ihrem Auftrag Daten verarbeiten, und ob Daten in Länder außerhalb der EU übermittelt werden – und auf welcher Grundlage.]",
                'en' => "Cookies and embedded services\n[List every cookie, analytics tool, map, font or video from third parties your website uses – each with provider, purpose, legal basis and retention period. If the website only sets technically necessary cookies, say so here.]\n\nRecipients and transfers to third countries\n[Name the service providers that process data on your behalf, and whether data is transferred to countries outside the EU – and on what basis.]",
            ],
            [
                'de' => "Ihre Rechte\nSie haben das Recht auf Auskunft, Berichtigung, Löschung und Einschränkung der Verarbeitung, auf Datenübertragbarkeit und auf Widerspruch gegen die Verarbeitung (Art. 15 bis 21 DSGVO). Eine erteilte Einwilligung können Sie jederzeit mit Wirkung für die Zukunft widerrufen. Außerdem können Sie sich bei einer Datenschutz-Aufsichtsbehörde beschweren (Art. 77 DSGVO).\n\nHinweis: Diese Vorlage zeigt die übliche Gliederung einer Datenschutzerklärung und ersetzt keine Rechtsberatung. Passen Sie sie an die Dienste an, die Ihre Website tatsächlich nutzt, und entfernen Sie diesen Hinweis vor der Veröffentlichung.",
                'en' => "Your rights\nYou have the right of access, rectification, erasure and restriction of processing, the right to data portability and the right to object to processing (Art. 15 to 21 GDPR). You can withdraw any consent you have given at any time with effect for the future. You can also lodge a complaint with a data protection supervisory authority (Art. 77 GDPR).\n\nNote: This template shows the usual structure of a privacy policy and is not legal advice. Adapt it to the services your website actually uses, and remove this note before publishing.",
            ],
        ],
    ];

    /** The name of a control, in German or English. */
    public static function ui(string $key, string $locale): string
    {
        $words = self::UI[$key] ?? throw new \InvalidArgumentException("No wording for the control [{$key}].");

        return $words[str_starts_with($locale, 'de') ? 'de' : 'en'];
    }

    /** @return list<string> the paragraphs of a legal page; none for any other page */
    public static function legal(string $page, bool $de): array
    {
        return array_column(self::LEGAL[$page] ?? [], $de ? 'de' : 'en');
    }
}
