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
    'broker' => [
        'scenes' => ['house', 'door', 'room', 'stairs', 'city', 'furniture'], 'palette' => null,
        'find' => 'immobilienmakler, immobilien, haus verkaufen, wohnung, realtor',
        'de' => [
            'h' => ['Der Schlüssel zum nächsten Zuhause.', 'Immobilien mit gutem Gefühl.'],
            'l' => 'Wir begleiten Verkauf, Kauf und Vermietung, mit ehrlicher Einschätzung und offenen Gesprächen.',
            't' => 'Ein Zuhause findet man selten beim Rechnen. Aber gerechnet wird trotzdem richtig.',
            's' => ['Verkauf|Von der Bewertung bis zum Notartermin.', 'Bewertung|Ein realistischer Preis, nachvollziehbar erklärt.', 'Vermietung|Passende Menschen für Ihre Räume.', 'Suche|Wir hören zu und melden uns, wenn es passt.', 'Präsentation|Bilder und Unterlagen, die Lust auf den Termin machen.', 'Kapitalanlage|Objekte mit klarem Blick auf Zahlen und Lage.'],
        ],
        'en' => [
            'h' => ['The key to your next home.', 'Property with a good feeling.'],
            'l' => 'We guide sales, purchases and lettings, with an honest assessment and open conversations.',
            't' => 'You rarely find a home by doing sums. We still do them properly.',
            's' => ['Selling|From the valuation to the signature.', 'Valuation|A realistic price, clearly explained.', 'Letting|The right people for your rooms.', 'Searching|We listen and get in touch when it fits.', 'Presentation|Pictures and documents that make people want to visit.', 'Investment|Properties with a clear view of figures and location.'],
        ],
    ],
    'developer' => [
        'scenes' => ['city', 'facade', 'house', 'stairs', 'layers', 'arches'], 'palette' => null,
        'find' => 'bauträger, neubau, wohnbau',
        'de' => [
            'h' => ['Neue Orte zum Leben.', 'Wir bauen Nachbarschaften.'],
            'l' => 'Wir entwickeln Wohn- und Gewerbeprojekte, die zu ihrer Umgebung passen und lange gefragt bleiben.',
            't' => 'Ein gutes Quartier beginnt mit der Frage, wer hier wohnen möchte.',
            's' => ['Projektentwicklung|Vom Grundstück zum genehmigten Konzept.', 'Wohnungsbau|Grundrisse, die sich im Alltag bewähren.', 'Gewerbe|Flächen für Arbeit, Handel und Praxis.', 'Bestand entwickeln|Vorhandenes neu denken und nutzen.', 'Grundstücksankauf|Wir suchen Flächen mit Potenzial.', 'Vertrieb|Persönliche Beratung bis zur Übergabe.'],
        ],
        'en' => [
            'h' => ['New places to live.', 'We build neighbourhoods.'],
            'l' => 'We develop homes and commercial projects that suit their surroundings and stay in demand.',
            't' => 'A good neighbourhood begins with asking who would like to live here.',
            's' => ['Project development|From the plot to an approved concept.', 'Housing|Layouts that prove themselves every day.', 'Commercial|Space for work, trade and practices.', 'Existing buildings|Rethinking and reusing what is there.', 'Buying land|We are looking for plots with potential.', 'Sales|Personal advice right up to the handover.'],
        ],
    ],
    'management' => [
        'scenes' => ['facade', 'house', 'door', 'stairs', 'desk', 'room'], 'palette' => null,
        'find' => 'weg verwaltung, mietverwaltung, hausverwalter',
        'de' => [
            'h' => ['Häuser in guter Verwaltung.', 'Wir kümmern uns ums Haus.'],
            'l' => 'Wir verwalten Wohn- und Gewerbeimmobilien so, dass Abrechnung, Technik und Menschen gleichermaßen im Blick bleiben.',
            't' => 'Ein Haus ist gut verwaltet, wenn Anrufe etwas bewirken.',
            's' => ['Mietverwaltung|Verträge, Zahlungen und Kontakt zu den Mietparteien.', 'Eigentümergemeinschaft|Versammlung, Beschluss und Umsetzung.', 'Abrechnung|Nebenkosten, nachvollziehbar aufgeschlüsselt.', 'Instandhaltung|Schäden aufnehmen, Handwerk beauftragen, Arbeit prüfen.', 'Neuvermietung|Von der Anzeige bis zur Übergabe.', 'Digitale Akte|Unterlagen, die sich wiederfinden.'],
        ],
        'en' => [
            'h' => ['Buildings well managed.', 'We look after the house.'],
            'l' => 'We manage homes and commercial property so that accounts, upkeep and people all get the attention they need.',
            't' => 'A building is well managed when a phone call makes a difference.',
            's' => ['Rental management|Contracts, payments and contact with tenants.', 'Owners’ associations|Meetings, decisions and carrying them out.', 'Service charges|Broken down so that you can follow them.', 'Maintenance|Record damage, hire trades, check the work.', 'New lettings|From the advert to the handover.', 'Digital records|Documents that can be found again.'],
        ],
    ],
    'coworking' => [
        'scenes' => ['desk', 'coffee', 'room', 'lamps', 'laptop', 'circle'], 'palette' => 'petrol',
        'find' => 'bürovermietung, shared office, meetingraum, office space',
        'de' => [
            'h' => ['Ein Platz zum Arbeiten.', 'Kommen, einstecken, loslegen.'],
            'l' => 'Schreibtische, Büros und Besprechungsräume, die man so lange nutzt, wie man sie braucht.',
            't' => 'Zu Hause arbeitet es sich gut. Bis die Waschmaschine piept.',
            's' => ['Flexibler Platz|Kommen und einen freien Tisch nehmen.', 'Fester Schreibtisch|Ihr Platz, jeden Tag.', 'Eigene Büros|Tür zu, Ruhe an.', 'Besprechungsräume|Mit Bildschirm und gutem Licht.', 'Veranstaltungen|Räume für Workshops und Abende.', 'Geschäftsadresse|Post kommt an.'],
        ],
        'en' => [
            'h' => ['A place to work.', 'Arrive, plug in, begin.'],
            'l' => 'Desks, offices and meeting rooms to use for as long as you need them.',
            't' => 'Working from home is fine. Until the washing machine beeps.',
            's' => ['Hot desk|Come in and take a free table.', 'Fixed desk|Your place, every day.', 'Private offices|Close the door, find quiet.', 'Meeting rooms|With a screen and good light.', 'Events|Rooms for workshops and evenings.', 'Business address|Your post arrives.'],
        ],
    ],
    'valuation' => [
        'scenes' => ['house', 'desk', 'facade', 'layers', 'city', 'door'], 'palette' => 'marine',
        'find' => 'wertgutachten, immobiliengutachter, verkehrswert, appraisal',
        'de' => [
            'h' => ['Was ist es wert?', 'Eine Zahl, die man erklären kann.'],
            'l' => 'Wir ermitteln Immobilienwerte für Verkauf, Erbe, Trennung und Finanzierung, nachvollziehbar und neutral.',
            't' => 'Der Preis ist eine Verhandlung. Der Wert ist eine Rechnung.',
            's' => ['Verkehrswertgutachten|Ausführlich und belastbar begründet.', 'Kurzbewertung|Eine schnelle, solide Einschätzung.', 'Erbe und Schenkung|Klarheit für alle Beteiligten.', 'Scheidung|Eine neutrale Grundlage.', 'Beleihung|Werte für die Finanzierung.', 'Mietwert|Was eine Fläche erzielen kann.'],
        ],
        'en' => [
            'h' => ['What is it worth?', 'A figure that can be explained.'],
            'l' => 'We determine property values for sale, inheritance, separation and finance, traceably and neutrally.',
            't' => 'The price is a negotiation. The value is a calculation.',
            's' => ['Market value report|Detailed and soundly reasoned.', 'Short valuation|A quick, solid estimate.', 'Inheritance and gifts|Clarity for everyone involved.', 'Divorce|A neutral basis.', 'Lending|Values for financing.', 'Rental value|What a space can achieve.'],
        ],
    ],
    'home-staging' => [
        'scenes' => ['room', 'furniture', 'lamps', 'plant', 'folds', 'bed'], 'palette' => 'sand',
        'find' => 'wohnberatung, einrichtungsberatung, einrichter, möblierte wohnung, interior styling',
        'de' => [
            'h' => ['Der erste Eindruck wohnt mit.', 'Räume, die ankommen.'],
            'l' => 'Wir richten Immobilien so ein, dass Käufer und Gäste sich sofort vorstellen können, dort zu leben.',
            't' => 'Leere Räume wirken klein. Schöne Räume wirken richtig.',
            's' => ['Home Staging|Möbel auf Zeit für den Verkauf.', 'Bewohnte Immobilien|Mit dem arbeiten, was da ist.', 'Ferienwohnungen|Einrichtung, die Gäste erwähnen.', 'Fotovorbereitung|Alles am Platz, bevor es klickt.', 'Einrichtungsberatung|Für Ihr eigenes Zuhause.', 'Möbelverleih|Einzelne Stücke oder ganze Räume.'],
        ],
        'en' => [
            'h' => ['The first impression moves in too.', 'Rooms that arrive.'],
            'l' => 'We furnish properties so that buyers and guests can at once imagine living there.',
            't' => 'Empty rooms look small. Lovely rooms look right.',
            's' => ['Home staging|Furniture on loan for the sale.', 'Occupied homes|Working with what is there.', 'Holiday lets|Interiors guests will mention.', 'Photo preparation|Everything in place before the click.', 'Styling advice|For your own home.', 'Furniture hire|Single pieces or whole rooms.'],
        ],
    ],
];
