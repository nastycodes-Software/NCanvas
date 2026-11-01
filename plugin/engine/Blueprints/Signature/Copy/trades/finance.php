<?php

declare(strict_types=1);

/**
 * The trades of one industry: pictures (strongest first), own palette, the other
 * names people look for, and the finished wording in both languages — `h` two
 * headlines, `l` the lead, `t` the statement, `s` the services as `Titel|Text`.
 *
 * Nothing here claims a fact only the owner can know (years, figures, awards,
 * round-the-clock service). Every line can go online as it stands.
 */
return [
    'tax' => [
        'scenes' => ['desk', 'books', 'stairs', 'laptop', 'coffee', 'arches'], 'palette' => null,
        'find' => 'steuerberater, steuerkanzlei, steuererklärung, lohnsteuerhilfe, tax advisor',
        'de' => [
            'h' => ['Steuern, verständlich gemacht.', 'Mehr Überblick. Weniger Papier.'],
            'l' => 'Wir kümmern uns um Buchhaltung, Abschlüsse und Erklärungen und sagen Ihnen rechtzeitig, was wichtig wird.',
            't' => 'Gute Zahlen erzählen eine Geschichte. Wir lesen sie mit Ihnen.',
            's' => ['Steuererklärung|Vollständig vorbereitet und fristgerecht eingereicht.', 'Jahresabschluss|Ein klares Bild Ihres Unternehmens.', 'Finanzbuchhaltung|Laufend, digital und nachvollziehbar.', 'Lohnabrechnung|Pünktlich und korrekt für Ihr Team.', 'Existenzgründung|Der richtige Start mit der passenden Rechtsform.', 'Steuerliche Gestaltung|Entscheidungen treffen, bevor sie Steuern kosten.'],
        ],
        'en' => [
            'h' => ['Tax, made understandable.', 'More overview. Less paper.'],
            'l' => 'We take care of bookkeeping, accounts and returns, and tell you in good time what is about to matter.',
            't' => 'Good figures tell a story. We read it with you.',
            's' => ['Tax returns|Fully prepared and filed on time.', 'Annual accounts|A clear picture of your company.', 'Bookkeeping|Continuous, digital and easy to follow.', 'Payroll|On time and correct for your team.', 'Starting a business|The right start with the right legal form.', 'Tax planning|Making decisions before they cost tax.'],
        ],
    ],
    'accounting' => [
        'scenes' => ['laptop', 'desk', 'books', 'coffee', 'shelf', 'stairs'], 'palette' => null,
        'find' => 'buchhalter, lohnabrechnung, bookkeeping',
        'de' => [
            'h' => ['Ihre Zahlen. Jederzeit klar.', 'Ordnung, die Zeit schenkt.'],
            'l' => 'Wir führen Ihre laufenden Bücher digital und zuverlässig, damit Sie den Kopf für Ihr Geschäft frei haben.',
            't' => 'Ordnung in den Zahlen ist Freiheit im Kopf.',
            's' => ['Laufende Buchungen|Belege erfasst und zugeordnet, Monat für Monat.', 'Digitale Belege|Fotografieren, hochladen, erledigt.', 'Auswertungen|Berichte, die man auf einen Blick versteht.', 'Offene Posten|Zahlungseingänge im Auge behalten.', 'Lohnabrechnung|Abrechnungen und Meldungen, pünktlich vorbereitet.', 'Zusammenarbeit|Saubere Übergabe an Ihre Steuerberatung.'],
        ],
        'en' => [
            'h' => ['Your figures. Always clear.', 'Order that gives you time.'],
            'l' => 'We keep your day-to-day books digitally and reliably, so your mind is free for your business.',
            't' => 'Order in the figures is freedom in the head.',
            's' => ['Day-to-day entries|Receipts recorded and assigned, month by month.', 'Digital receipts|Photograph, upload, done.', 'Reports|Reports you understand at a glance.', 'Open items|Keeping an eye on incoming payments.', 'Payroll|Payslips and filings, prepared on time.', 'Working together|A clean handover to your tax adviser.'],
        ],
    ],
    'financial' => [
        'scenes' => ['stairs', 'desk', 'layers', 'laptop', 'arches', 'coffee'], 'palette' => null,
        'find' => 'finanzberater, bank, altersvorsorge, financial advisor',
        'de' => [
            'h' => ['Geld braucht einen Plan.', 'Finanzen mit Weitblick.'],
            'l' => 'Wir schauen auf Ihre Ziele, Ihre Möglichkeiten und Ihre Risiken und machen daraus einen Plan, den Sie verstehen.',
            't' => 'Die beste Entscheidung ist eine, die Sie selbst erklären können.',
            's' => ['Finanzplanung|Einnahmen, Ziele und Reserven in einem Bild.', 'Altersvorsorge|Heute ordnen, was später tragen soll.', 'Vermögensaufbau|Passend zu Zeit, Zielen und Risikobereitschaft.', 'Finanzierung|Angebote vergleichen und die Raten im Blick behalten.', 'Absicherung|Nur, was wirklich nötig ist.', 'Regelmäßiger Blick|Pläne anpassen, wenn sich das Leben ändert.'],
        ],
        'en' => [
            'h' => ['Money needs a plan.', 'Finance with foresight.'],
            'l' => 'We look at your goals, your means and your risks and turn them into a plan you understand.',
            't' => 'The best decision is one you can explain yourself.',
            's' => ['Financial planning|Income, goals and reserves in one picture.', 'Retirement|Sorting out today what should carry you later.', 'Building wealth|To suit your time, goals and appetite for risk.', 'Loans|Comparing offers and keeping an eye on the instalments.', 'Protection|Only what is truly needed.', 'Regular reviews|Adjusting plans when life changes.'],
        ],
    ],
    'insurance' => [
        'scenes' => ['house', 'door', 'desk', 'room', 'coffee', 'stones'], 'palette' => null,
        'find' => 'versicherungsmakler, versicherungsagentur, insurance broker',
        'de' => [
            'h' => ['Gut abgesichert. Einfach erklärt.', 'Für den Fall der Fälle.'],
            'l' => 'Wir prüfen, was Sie haben, zeigen, was fehlt, und sind da, wenn wirklich etwas passiert.',
            't' => 'Eine gute Versicherung versteht man, bevor man sie braucht.',
            's' => ['Haus und Wohnung|Schutz für das, was Ihnen gehört.', 'Fahrzeuge|Passend zu Ihrem Alltag und Ihrer Nutzung.', 'Gesundheit|Leistungen vergleichen und richtig einordnen.', 'Berufsunfähigkeit|Das eigene Einkommen absichern.', 'Betriebe|Haftung, Inhalt und Ausfall im Zusammenhang.', 'Schadenfall|Wir helfen beim Melden und bleiben dran.'],
        ],
        'en' => [
            'h' => ['Well covered. Simply explained.', 'Just in case.'],
            'l' => 'We check what you have, show what is missing and are there when something really happens.',
            't' => 'You should understand good insurance before you need it.',
            's' => ['Home and contents|Protection for what is yours.', 'Vehicles|To suit your everyday life and how you drive.', 'Health|Comparing benefits and putting them in context.', 'Loss of income|Protecting what you earn.', 'Businesses|Liability, contents and downtime, seen together.', 'Claims|We help you report them and stay on the case.'],
        ],
    ],
    'auditor' => [
        'scenes' => ['columns', 'facade', 'desk', 'books', 'stairs', 'layers'], 'palette' => 'marine',
        'find' => 'wirtschaftsprüfer, jahresabschlussprüfung, auditor, prüfungsgesellschaft',
        'de' => [
            'h' => ['Zahlen, auf die andere bauen.', 'Geprüft. Und verstanden.'],
            'l' => 'Wir prüfen Abschlüsse und beraten Unternehmen so, dass Zahlen verlässlich sind und Entscheidungen leichter fallen.',
            't' => 'Vertrauen entsteht, wenn jemand genau hingesehen hat.',
            's' => ['Abschlussprüfung|Gründlich, planbar und gut dokumentiert.', 'Bewertung|Was ein Unternehmen wert ist und warum.', 'Nachfolge|Übergaben vorbereiten und begleiten.', 'Interne Kontrollen|Abläufe, die Fehler früh zeigen.', 'Sonderprüfungen|Klarheit in besonderen Situationen.', 'Beratung|Steuern, Struktur und Finanzierung im Blick.'],
        ],
        'en' => [
            'h' => ['Figures others build on.', 'Audited. And understood.'],
            'l' => 'We audit accounts and advise companies so that figures are reliable and decisions come easier.',
            't' => 'Trust arises when someone has looked closely.',
            's' => ['Audits|Thorough, predictable and well documented.', 'Valuation|What a company is worth and why.', 'Succession|Preparing and guiding handovers.', 'Internal controls|Processes that show errors early.', 'Special audits|Clarity in special situations.', 'Advice|Tax, structure and funding in view.'],
        ],
    ],
    'mortgage' => [
        'scenes' => ['house', 'door', 'stairs', 'desk', 'room', 'city'], 'palette' => 'tanne',
        'find' => 'immobilienfinanzierung, hypothek, kredit, anschlussfinanzierung, home loan',
        'de' => [
            'h' => ['Der Weg ins eigene Haus.', 'Finanzieren, ohne den Schlaf zu verlieren.'],
            'l' => 'Wir vergleichen Angebote, rechnen ehrlich und begleiten Sie vom ersten Gespräch bis zur Auszahlung.',
            't' => 'Eine gute Finanzierung passt auch in schlechten Jahren.',
            's' => ['Eigenheim|Kaufen oder bauen mit einem klaren Plan.', 'Anschlussfinanzierung|Rechtzeitig an morgen denken.', 'Modernisierung|Geld für Dach, Heizung und Bad.', 'Förderung|Wir prüfen, was für Sie infrage kommt.', 'Kapitalanlage|Vermietete Immobilien solide finanziert.', 'Haushaltsrechnung|Was Sie sich leisten möchten, nicht nur können.'],
        ],
        'en' => [
            'h' => ['The way into your own home.', 'Finance without losing sleep.'],
            'l' => 'We compare offers, calculate honestly and stay with you from the first talk to the payout.',
            't' => 'Good finance also fits the bad years.',
            's' => ['Own home|Buying or building with a clear plan.', 'Follow-on finance|Thinking of tomorrow in time.', 'Renovation|Money for roof, heating and bathroom.', 'Grants|We check what you may qualify for.', 'Investment property|Rented homes, soundly financed.', 'Household budget|What you want to afford, not just can.'],
        ],
    ],
    'wealth' => [
        'scenes' => ['arches', 'stairs', 'layers', 'columns', 'desk', 'water'], 'palette' => 'pflaume',
        'find' => 'geldanlage, vermögensberatung, family office, asset management',
        'de' => [
            'h' => ['Vermögen braucht Ruhe.', 'Langfristig gedacht.'],
            'l' => 'Wir begleiten Familien und Unternehmer dabei, Vermögen zu ordnen, zu erhalten und weiterzugeben.',
            't' => 'Geduld ist eine Anlageklasse, die selten empfohlen wird.',
            's' => ['Bestandsaufnahme|Alles auf einen Blick, zum ersten Mal.', 'Anlagestrategie|Ziele zuerst, Produkte zuletzt.', 'Vermögensverwaltung|Regeln, an die wir uns halten.', 'Nachfolge|Weitergeben, wie Sie es möchten.', 'Immobilien|Teil des Ganzen, nicht das Ganze.', 'Berichte|Verständlich, regelmäßig, ehrlich.'],
        ],
        'en' => [
            'h' => ['Wealth needs calm.', 'Thinking long term.'],
            'l' => 'We help families and entrepreneurs to order, preserve and pass on what they own.',
            't' => 'Patience is an asset class that is rarely recommended.',
            's' => ['Overview|Everything at a glance, for the first time.', 'Investment strategy|Aims first, products last.', 'Portfolio management|Rules we keep to.', 'Succession|Passing it on the way you wish.', 'Property|Part of the whole, not the whole.', 'Reports|Clear, regular and honest.'],
        ],
    ],
];
