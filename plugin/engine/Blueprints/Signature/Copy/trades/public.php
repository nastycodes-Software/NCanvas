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
    'municipality' => [
        'scenes' => ['arches', 'city', 'columns', 'bridge', 'leaves', 'circle'], 'palette' => 'marine',
        'find' => 'stadtverwaltung, gemeindeverwaltung, rathaus, bürgerbüro, landkreis, town hall',
        'de' => [
            'h' => ['Hier leben wir.', 'Ihr Rathaus, verständlich erklärt.'],
            'l' => 'Informationen, Dienste und Ansprechpersonen für alle, die hier wohnen, arbeiten oder zu Besuch sind.',
            't' => 'Eine Gemeinde ist mehr als ihre Formulare.',
            's' => ['Bürgerservice|Ausweis, Anmeldung und Bescheinigungen.', 'Bauen und Wohnen|Grundstücke, Anträge und Pläne.', 'Familie und Bildung|Betreuung, Schulen und Angebote.', 'Freizeit und Kultur|Vereine, Feste und Orte.', 'Wirtschaft|Flächen und Unterstützung für Betriebe.', 'Rat und Verwaltung|Wer entscheidet und wer hilft.'],
        ],
        'en' => [
            'h' => ['This is where we live.', 'Your town hall, clearly explained.'],
            'l' => 'Information, services and contacts for everyone who lives, works or visits here.',
            't' => 'A community is more than its forms.',
            's' => ['Citizen services|Identity cards, registration and certificates.', 'Building and living|Plots, applications and plans.', 'Family and education|Childcare, schools and activities.', 'Leisure and culture|Clubs, festivals and places.', 'Business|Sites and support for companies.', 'Council and administration|Who decides and who helps.'],
        ],
    ],
    'library' => [
        'scenes' => ['books', 'shelf', 'lamps', 'circle', 'arches', 'desk'], 'palette' => 'tanne',
        'find' => 'bücherei, stadtbibliothek, mediathek, archiv, public library',
        'de' => [
            'h' => ['Leise ist es nur manchmal.', 'Alles zum Ausleihen.'],
            'l' => 'Bücher, Medien und Plätze zum Lernen, offen für alle, die neugierig sind.',
            't' => 'Der günstigste Weg um die Welt führt durch ein Regal.',
            's' => ['Ausleihe|Bücher, Spiele, Filme und mehr.', 'Digitale Angebote|Lesen und hören von zu Hause.', 'Lernplätze|Ruhe, Licht und Steckdosen.', 'Kinder|Vorlesen, stöbern, entdecken.', 'Veranstaltungen|Lesungen, Kurse und Treffen.', 'Anmeldung|So bekommen Sie Ihren Ausweis.'],
        ],
        'en' => [
            'h' => ['It is only sometimes quiet.', 'Everything on loan.'],
            'l' => 'Books, media and places to study, open to all who are curious.',
            't' => 'The cheapest way round the world runs through a shelf.',
            's' => ['Lending|Books, games, films and more.', 'Digital|Reading and listening from home.', 'Study places|Quiet, light and sockets.', 'Children|Reading aloud, browsing, discovering.', 'Events|Readings, courses and meetings.', 'Joining|How to get your card.'],
        ],
    ],
    'tourism' => [
        'scenes' => ['layers', 'leaves', 'water', 'arches', 'stones', 'city'], 'palette' => 'petrol',
        'find' => 'touristinfo, tourist information, urlaubsregion, ferienort, kurort, destination',
        'de' => [
            'h' => ['Bleiben Sie ruhig länger.', 'Hier ist gut unterwegs sein.'],
            'l' => 'Wege, Orte und Tipps für Ihren Besuch, gesammelt von Menschen, die hier zu Hause sind.',
            't' => 'Die schönsten Umwege stehen auf keiner Karte.',
            's' => ['Entdecken|Orte, die man gesehen haben sollte.', 'Wandern und Rad fahren|Touren für jeden Tag.', 'Übernachten|Vom Zelt bis zum Hotel.', 'Essen und Trinken|Was hier auf den Tisch kommt.', 'Mit Kindern|Spielen, baden, staunen.', 'Anreise|Hinkommen und herumkommen.'],
        ],
        'en' => [
            'h' => ['Do stay longer.', 'A good place to be out and about.'],
            'l' => 'Routes, places and tips for your visit, gathered by people who are at home here.',
            't' => 'The loveliest detours are on no map.',
            's' => ['Discover|Places you should have seen.', 'Walking and cycling|Routes for every day.', 'Stay|From tent to hotel.', 'Eat and drink|What is on the table here.', 'With children|Playing, swimming, marvelling.', 'Getting here|Arriving and getting around.'],
        ],
    ],
];
