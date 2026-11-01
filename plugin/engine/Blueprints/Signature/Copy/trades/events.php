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
    'event-agency' => [
        'scenes' => ['lamps', 'circle', 'ribbons', 'glasses', 'city', 'table'], 'palette' => 'flieder',
        'find' => 'veranstaltungsagentur, messebau, firmenevent, tagung, conference',
        'de' => [
            'h' => ['Der Abend, von dem alle reden.', 'Sie laden ein. Wir den Rest.'],
            'l' => 'Wir planen Firmenfeste, Tagungen und Auftritte, von der ersten Idee bis zum letzten Gast.',
            't' => 'Gute Planung sieht aus wie Zufall.',
            's' => ['Konzept|Eine Idee, die den Abend trägt.', 'Firmenfeiern|Feste, zu denen man gern geht.', 'Tagungen|Ablauf, Technik und Verpflegung.', 'Messen|Stände, an denen man stehen bleibt.', 'Technik|Licht, Ton und Bühne.', 'Gästemanagement|Einladung, Anmeldung, Empfang.'],
        ],
        'en' => [
            'h' => ['The evening everyone talks about.', 'You invite. We do the rest.'],
            'l' => 'We plan company parties, conferences and appearances, from the first idea to the last guest.',
            't' => 'Good planning looks like chance.',
            's' => ['Concept|One idea that carries the evening.', 'Company parties|Events people like to attend.', 'Conferences|Schedule, technology and catering.', 'Trade fairs|Stands where people stop.', 'Technology|Light, sound and stage.', 'Guests|Invitation, registration, welcome.'],
        ],
    ],
    'wedding-planner' => [
        'scenes' => ['folds', 'glasses', 'plant', 'table', 'lamps', 'arches'], 'palette' => 'rose',
        'find' => 'hochzeitsplaner, hochzeit, trauung, hochzeitsdeko, wedding planner',
        'de' => [
            'h' => ['Ja. Und jetzt ganz entspannt.', 'Ihr Tag, ohne Klemmbrett.'],
            'l' => 'Wir planen Hochzeiten, die nach Ihnen aussehen, und halten Ihnen am großen Tag den Rücken frei.',
            't' => 'Geplant haben wir. Geweint wird spontan.',
            's' => ['Komplettplanung|Von der Verlobung bis zum letzten Tanz.', 'Teilplanung|Hilfe, wo Sie sie brauchen.', 'Tag der Hochzeit|Wir sind da, Sie feiern.', 'Dekoration|Blumen, Licht und Papier.', 'Orte und Partner|Passend zu Stil und Budget.', 'Trauung im Freien|Mit Plan für jedes Wetter.'],
        ],
        'en' => [
            'h' => ['Yes. And now relax.', 'Your day, no clipboard.'],
            'l' => 'We plan weddings that look like you and have your back on the big day.',
            't' => 'We did the planning. The tears are spontaneous.',
            's' => ['Full planning|From engagement to the last dance.', 'Partial planning|Help where you need it.', 'On the day|We are there, you celebrate.', 'Decoration|Flowers, light and paper.', 'Venues and partners|To suit style and budget.', 'Outdoor ceremonies|With a plan for any weather.'],
        ],
    ],
    'venue' => [
        'scenes' => ['arches', 'lamps', 'table', 'glasses', 'beams', 'stairs'], 'palette' => 'ton',
        'find' => 'festsaal, partyraum, hochzeitslocation, stadthalle, tagungsraum, scheune, party room',
        'de' => [
            'h' => ['Platz für große Momente.', 'Der Raum steht. Das Fest fehlt noch.'],
            'l' => 'Ein Ort für Hochzeiten, Feiern und Tagungen, den Sie so nutzen, wie Ihr Tag es braucht.',
            't' => 'Räume merken sich Feste.',
            's' => ['Die Räume|Größe, Ausstattung und Möglichkeiten.', 'Hochzeiten|Trauen, essen, tanzen.', 'Firmen|Tagung am Tag, Fest am Abend.', 'Private Feiern|Geburtstag, Jubiläum, Taufe.', 'Küche und Service|Mit unseren oder Ihren Partnern.', 'Besichtigung|Kommen Sie und stellen Sie es sich vor.'],
        ],
        'en' => [
            'h' => ['Room for big moments.', 'The room is ready. The party is missing.'],
            'l' => 'A place for weddings, parties and conferences to use the way your day needs it.',
            't' => 'Rooms remember parties.',
            's' => ['The rooms|Size, equipment and possibilities.', 'Weddings|Marry, dine, dance.', 'Companies|Conference by day, party by night.', 'Private parties|Birthdays, anniversaries, christenings.', 'Kitchen and service|With our partners or yours.', 'Viewing|Come and picture it.'],
        ],
    ],
    'dj' => [
        'scenes' => ['lamps', 'ribbons', 'glasses', 'cables', 'spheres', 'circle'], 'palette' => 'nacht',
        'find' => 'hochzeits-dj, discjockey, partyband, musik mieten',
        'de' => [
            'h' => ['Die Tanzfläche füllt sich.', 'Lauter wird es von allein.'],
            'l' => 'Musik für Hochzeiten, Geburtstage und Firmenfeste, abgestimmt auf Gäste, Raum und Uhrzeit.',
            't' => 'Es gibt immer ein Lied, bei dem alle aufstehen.',
            's' => ['Hochzeiten|Vom Empfang bis zum letzten Lied.', 'Geburtstage|Musik aus allen Ihren Jahrzehnten.', 'Firmenfeste|Dezent beim Essen, laut danach.', 'Technik|Ton und Licht bringen wir mit.', 'Vorgespräch|Wünsche, Verbote, Lieblingslieder.', 'Clubs|Sets mit eigener Handschrift.'],
        ],
        'en' => [
            'h' => ['The dance floor is filling.', 'It gets louder by itself.'],
            'l' => 'Music for weddings, birthdays and company parties, matched to guests, room and hour.',
            't' => 'There is always one song that gets everyone up.',
            's' => ['Weddings|From the reception to the last song.', 'Birthdays|Music from all your decades.', 'Company parties|Discreet at dinner, loud after.', 'Equipment|We bring sound and light.', 'First talk|Wishes, no-gos, favourite songs.', 'Clubs|Sets with their own signature.'],
        ],
    ],
    'event-tech' => [
        'scenes' => ['lamps', 'cables', 'ribbons', 'servers', 'beams', 'lens'], 'palette' => 'azur',
        'find' => 'tontechnik, lichttechnik, bühnenbau, zeltverleih, partyverleih, equipment rental',
        'de' => [
            'h' => ['Licht an. Ton ab.', 'Technik, die niemand bemerkt.'],
            'l' => 'Wir verleihen, bauen auf und bedienen, was eine Veranstaltung hörbar und sichtbar macht.',
            't' => 'Applaus gilt der Bühne. Das ist uns recht.',
            's' => ['Tontechnik|Verständlich bis in die letzte Reihe.', 'Lichttechnik|Stimmung auf Knopfdruck.', 'Bühnen|Aufgebaut, geprüft, sicher.', 'Video|Bild auf jeder Fläche.', 'Verleih|Abholen oder liefern lassen.', 'Zelte und Möbel|Dach, Tische und Stühle.'],
        ],
        'en' => [
            'h' => ['Lights up. Sound on.', 'Technology nobody notices.'],
            'l' => 'We hire out, set up and run what makes an event heard and seen.',
            't' => 'The applause goes to the stage. That suits us.',
            's' => ['Sound|Clear to the last row.', 'Lighting|Atmosphere at the touch of a button.', 'Stages|Built, checked, safe.', 'Video|Pictures on any surface.', 'Hire|Collect or have it delivered.', 'Tents and furniture|Roof, tables and chairs.'],
        ],
    ],
    'speaker' => [
        'scenes' => ['books', 'folds', 'circle', 'arches', 'plant', 'glasses'], 'palette' => 'salbei',
        'find' => 'freie trauung, redner, moderator, traurednerin, speaker, wedding celebrant',
        'de' => [
            'h' => ['Worte für Ihren Moment.', 'Ihre Geschichte, gut erzählt.'],
            'l' => 'Reden für Hochzeiten, Abschiede und Bühnen, persönlich vorbereitet und frei gesprochen.',
            't' => 'Die beste Rede klingt, als wäre sie gerade erst eingefallen.',
            's' => ['Freie Trauung|Ihre Geschichte, an Ihrem Ort.', 'Abschied|Würdig und nah am Menschen.', 'Willkommensfeiern|Ein Fest für ein neues Leben.', 'Moderation|Durch Abend und Programm.', 'Vorträge|Ein Thema, das hängen bleibt.', 'Kennenlernen|Erst zuhören, dann reden.'],
        ],
        'en' => [
            'h' => ['Words for your moment.', 'Your story, well told.'],
            'l' => 'Speeches for weddings, farewells and stages, personally prepared and freely spoken.',
            't' => 'The best speech sounds as if it had only just occurred to someone.',
            's' => ['Wedding ceremonies|Your story, in your place.', 'Farewells|Dignified and close to the person.', 'Naming ceremonies|Celebrating a new life.', 'Hosting|Through evening and programme.', 'Talks|A subject that stays with you.', 'First meeting|Listening first, then speaking.'],
        ],
    ],
];
