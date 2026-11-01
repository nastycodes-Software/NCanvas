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
    'travel-agency' => [
        'scenes' => ['arches', 'water', 'door', 'city', 'stones', 'layers'], 'palette' => 'azur',
        'find' => 'reisen, urlaub buchen, reiseveranstalter, kreuzfahrt, tour operator, holidays',
        'de' => [
            'h' => ['Wohin möchten Sie gern?', 'Fernweh ist heilbar.'],
            'l' => 'Wir hören zu, fragen nach und stellen Reisen zusammen, die zu Ihnen passen statt zu allen.',
            't' => 'Die Vorfreude ist im Preis enthalten.',
            's' => ['Strandurlaub|Nichts tun, gut geplant.', 'Städtereisen|Drei Tage, viele Eindrücke.', 'Rundreisen|Etappe für Etappe durchdacht.', 'Kreuzfahrten|Das Hotel legt ab.', 'Gruppenreisen|Gemeinsam und gut organisiert.', 'Unterwegs|Ansprechbar, falls etwas schiefgeht.'],
        ],
        'en' => [
            'h' => ['Where would you like to go?', 'Wanderlust can be cured.'],
            'l' => 'We listen, ask and put together journeys that suit you rather than everyone.',
            't' => 'Anticipation is included in the price.',
            's' => ['Beach holidays|Doing nothing, well planned.', 'City breaks|Three days, many impressions.', 'Round trips|Thought through, stage by stage.', 'Cruises|The hotel casts off.', 'Group travel|Together and well organised.', 'On the road|In reach if something goes wrong.'],
        ],
    ],
    'tour-guide' => [
        'scenes' => ['city', 'arches', 'bridge', 'door', 'stones', 'columns'], 'palette' => 'ton',
        'find' => 'stadtführer, gästeführer, wanderführer, sightseeing, city tour',
        'de' => [
            'h' => ['Kennen Sie die Stelle?', 'Um die Ecke wird es interessant.'],
            'l' => 'Führungen zu Fuß, mit dem Rad oder abends, mit Geschichten, die nicht im Reiseführer stehen.',
            't' => 'Eine Stadt erzählt gern. Man muss nur langsam gehen.',
            's' => ['Klassische Führung|Das Wichtigste und das Schönste.', 'Thementouren|Eine Frage, viele Orte.', 'Kulinarische Touren|Kosten, zuhören, weitergehen.', 'Abendführungen|Wenn die Lichter angehen.', 'Gruppen und Schulen|Passend zu Alter und Interesse.', 'Private Touren|Ihr Tempo, Ihre Fragen.'],
        ],
        'en' => [
            'h' => ['Do you know this spot?', 'It gets interesting round the corner.'],
            'l' => 'Tours on foot, by bike or at night, with stories that are not in the guidebook.',
            't' => 'A city likes to talk. You only need to walk slowly.',
            's' => ['Classic tour|The essential and the beautiful.', 'Themed tours|One question, many places.', 'Food tours|Taste, listen, walk on.', 'Evening tours|When the lights come on.', 'Groups and schools|To suit age and interest.', 'Private tours|Your pace, your questions.'],
        ],
    ],
    'attraction' => [
        'scenes' => ['swatches', 'spheres', 'circle', 'stairs', 'lamps', 'ribbons'], 'palette' => 'himmel',
        'find' => 'freizeitpark, indoorspielplatz, escape room, minigolf, zoo, bowling, lasertag, amusement park',
        'de' => [
            'h' => ['Heute ist Spieltag.', 'Rein. Staunen. Nochmal.'],
            'l' => 'Ein Ort für Familien, Freunde und alle, die etwas erleben möchten, statt davon zu hören.',
            't' => 'Müde Kinder sind das beste Lob.',
            's' => ['Attraktionen|Was Sie bei uns erwartet.', 'Kindergeburtstage|Wir kümmern uns, alle feiern.', 'Gruppen|Schulen, Vereine und Firmen.', 'Essen und Trinken|Kraft für die nächste Runde.', 'Besuch planen|Zeiten, Anfahrt und Tipps.', 'Gutscheine|Ein Tag zum Verschenken.'],
        ],
        'en' => [
            'h' => ['Today is play day.', 'In. Marvel. Again.'],
            'l' => 'A place for families, friends and all who want to live something rather than hear about it.',
            't' => 'Tired children are the best praise.',
            's' => ['Attractions|What awaits you.', 'Children\'s birthdays|We take care, everyone celebrates.', 'Groups|Schools, clubs and companies.', 'Food and drink|Strength for the next round.', 'Plan your visit|Times, directions and tips.', 'Vouchers|A day to give away.'],
        ],
    ],
    'water-sports' => [
        'scenes' => ['water', 'stones', 'towels', 'bridge', 'ribbons', 'timber'], 'palette' => 'petrol',
        'find' => 'bootsverleih, tauchschule, surfschule, segelschule, kanu, sup, diving, sailing',
        'de' => [
            'h' => ['Leinen los.', 'Vom Ufer aus ist es nur halb so schön.'],
            'l' => 'Boote, Bretter und Kurse für alle, die lieber auf dem Wasser sind als daneben.',
            't' => 'Nasse Haare zählen als Andenken.',
            's' => ['Verleih|Boote, Kanus und Bretter.', 'Einsteigerkurse|Sicher auf dem Wasser.', 'Geführte Touren|Wege, die nur Boote kennen.', 'Führerschein|Theorie an Land, Praxis an Bord.', 'Kinder|Mit Weste, Spaß und Aufsicht.', 'Gruppen|Ein Ausflug, der verbindet.'],
        ],
        'en' => [
            'h' => ['Cast off.', 'From the shore it is only half as good.'],
            'l' => 'Boats, boards and courses for people who prefer being on the water to being beside it.',
            't' => 'Wet hair counts as a souvenir.',
            's' => ['Hire|Boats, canoes and boards.', 'Beginner courses|Safe on the water.', 'Guided tours|Routes only boats know.', 'Licence|Theory ashore, practice on board.', 'Children|With life jacket, fun and supervision.', 'Groups|An outing that brings people together.'],
        ],
    ],
    'golf' => [
        'scenes' => ['pitch', 'leaves', 'layers', 'circle', 'water', 'towels'], 'palette' => 'tanne',
        'find' => 'golfclub, golfplatz, tennisverein, tennisschule, padel, tennis court',
        'de' => [
            'h' => ['Ein guter Schlag genügt.', 'Zeit für eine Runde.'],
            'l' => 'Plätze, Training und ein Clubhaus, in dem man nach dem Spiel gern noch sitzen bleibt.',
            't' => 'Der Ball lag vorher schlechter. Bestimmt.',
            's' => ['Der Platz|Bahnen, Regeln und Zustand.', 'Schnupperkurs|Ausprobieren ohne Verpflichtung.', 'Training|Einzeln oder in der Gruppe.', 'Mitgliedschaft|Modelle für jede Spielhäufigkeit.', 'Turniere|Ernsthaft und mit Vergnügen.', 'Clubhaus|Essen, trinken, analysieren.'],
        ],
        'en' => [
            'h' => ['One good shot is enough.', 'Time for a round.'],
            'l' => 'Courses, coaching and a clubhouse where people like to linger after the game.',
            't' => 'The ball was lying worse before. Surely.',
            's' => ['The course|Holes, rules and condition.', 'Taster course|Trying it without obligation.', 'Coaching|Alone or in a group.', 'Membership|Options for every kind of player.', 'Tournaments|Serious and enjoyable.', 'Clubhouse|Eating, drinking, analysing.'],
        ],
    ],
    'swimming-pool' => [
        'scenes' => ['water', 'towels', 'stones', 'stairs', 'folds', 'lamps'], 'palette' => 'azur',
        'find' => 'freibad, hallenbad, therme, sauna, schwimmkurs, schwimmschule, lido',
        'de' => [
            'h' => ['Kopf unter Wasser.', 'Ein Tag blau.'],
            'l' => 'Bahnen ziehen, planschen oder schwitzen: ein Bad für Frühaufsteher, Familien und Genießer.',
            't' => 'Unter Wasser klingelt kein Telefon.',
            's' => ['Becken|Sportlich, flach oder warm.', 'Sauna|Heiß, still, erholsam.', 'Schwimmkurse|Für Kinder und Erwachsene.', 'Aquafitness|Kraft ohne Gewicht auf den Gelenken.', 'Familien|Platz zum Toben und Ausruhen.', 'Besuch planen|Zeiten, Preise und Anfahrt.'],
        ],
        'en' => [
            'h' => ['Head under water.', 'A day in blue.'],
            'l' => 'Swim lengths, splash or sweat: a pool for early birds, families and those who enjoy.',
            't' => 'No phone rings under water.',
            's' => ['Pools|Sporty, shallow or warm.', 'Sauna|Hot, quiet, restful.', 'Swimming lessons|For children and adults.', 'Aqua fitness|Strength without weight on the joints.', 'Families|Room to romp and to rest.', 'Plan your visit|Times, prices and directions.'],
        ],
    ],
];
