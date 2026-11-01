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
    'dog-school' => [
        'scenes' => ['bowl', 'leaves', 'circle', 'pitch', 'stones', 'door'], 'palette' => 'tanne',
        'find' => 'hundetrainer, welpenkurs, hundeerziehung, puppy training',
        'de' => [
            'h' => ['Er hört. Wenn er weiß, worauf.', 'Zwei lernen. Einer bekommt Leckerli.'],
            'l' => 'Training für Hunde und die Menschen am anderen Ende der Leine.',
            't' => 'Der Hund versteht Sie besser, als Sie denken.',
            's' => ['Welpenkurs|Die ersten Schritte gemeinsam.', 'Grundkurs|Sitzen, bleiben, zurückkommen.', 'Einzeltraining|Bei Ihnen oder im Gelände.', 'Problemverhalten|Ursachen verstehen, Wege üben.', 'Beschäftigung|Nasenarbeit und Spiele.', 'Spaziergänge|Gemeinsam üben, wo es zählt.'],
        ],
        'en' => [
            'h' => ['He listens. Once he knows to what.', 'Two learn. One gets treats.'],
            'l' => 'Training for dogs and the people at the other end of the lead.',
            't' => 'Your dog understands you better than you think.',
            's' => ['Puppy class|The first steps together.', 'Basic course|Sit, stay, come back.', 'One-to-one|At your home or outdoors.', 'Difficult behaviour|Finding causes, practising ways.', 'Activities|Scent work and games.', 'Walks|Practising together where it counts.'],
        ],
    ],
    'grooming' => [
        'scenes' => ['bowl', 'towels', 'bottles', 'strands', 'water', 'shelf'], 'palette' => 'rose',
        'find' => 'hundefriseur, fellpflege, tierpflege, groomer',
        'de' => [
            'h' => ['Frisch gebürstet.', 'Einmal schön, bitte.'],
            'l' => 'Waschen, schneiden und bürsten mit ruhiger Hand und Pausen, wenn der Vierbeiner sie braucht.',
            't' => 'Manche Kunden wedeln.',
            's' => ['Baden|Mildes Shampoo und warmes Wasser.', 'Schnitt|Nach Rasse oder nach Gefühl.', 'Entfilzen|Behutsam und ohne Eile.', 'Krallen und Ohren|Gepflegt und kontrolliert.', 'Welpen|Langsam an alles gewöhnen.', 'Katzen|Auf Anfrage und mit Geduld.'],
        ],
        'en' => [
            'h' => ['Freshly brushed.', 'One makeover, please.'],
            'l' => 'Washing, cutting and brushing with a calm hand and breaks when a customer needs them.',
            't' => 'Some customers wag.',
            's' => ['Bathing|Mild shampoo and warm water.', 'Trimming|By breed or by feel.', 'Detangling|Gentle and unhurried.', 'Claws and ears|Cared for and checked.', 'Puppies|Getting used to it slowly.', 'Cats|On request and with patience.'],
        ],
    ],
    'pet-boarding' => [
        'scenes' => ['bowl', 'bed', 'plant', 'leaves', 'door', 'house'], 'palette' => 'salbei',
        'find' => 'hundepension, tiersitter, katzenpension, gassi service, pet sitter, dog walker',
        'de' => [
            'h' => ['Gut aufgehoben, bis Sie zurück sind.', 'Ferien für Vierbeiner.'],
            'l' => 'Wir betreuen Hunde, Katzen und Kleintiere mit Zeit, Auslauf und festen Gewohnheiten.',
            't' => 'Sie packen den Koffer. Wir packen das Spielzeug aus.',
            's' => ['Tagesbetreuung|Spielen, laufen, ausruhen.', 'Urlaubsbetreuung|Schlafen, wo jemand da ist.', 'Hausbesuche|Füttern und kuscheln bei Ihnen.', 'Spaziergänge|Regelmäßig oder wenn es eng wird.', 'Kleintiere|Käfig, Futter und Streicheleinheiten.', 'Kennenlernen|Bevor es losgeht, einmal beschnuppern.'],
        ],
        'en' => [
            'h' => ['In good hands until you return.', 'Holidays on four legs.'],
            'l' => 'We look after dogs, cats and small pets with time, exercise and steady habits.',
            't' => 'You pack the suitcase. We unpack the toys.',
            's' => ['Day care|Playing, running, resting.', 'Holiday care|Sleeping where someone is there.', 'Home visits|Feeding and cuddles at your place.', 'Walks|Regularly or when time is short.', 'Small pets|Cage, food and affection.', 'First meeting|A good sniff before we start.'],
        ],
    ],
    'breeder' => [
        'scenes' => ['bowl', 'leaves', 'towels', 'bed', 'plant', 'folds'], 'palette' => 'sand',
        'find' => 'züchter, hundezucht, katzenzucht, welpen, puppies',
        'de' => [
            'h' => ['Aus gutem Haus.', 'Mit Liebe großgezogen.'],
            'l' => 'Wir züchten mit Verantwortung und begleiten unsere Tiere und ihre Menschen auch nach dem Auszug.',
            't' => 'Ein Welpe zieht ein, und alles wird anders. Zum Glück.',
            's' => ['Unsere Tiere|Eltern, Wesen und Herkunft.', 'Wurfplanung|Was wir vorhaben und wann.', 'Aufzucht|Mitten im Familienleben.', 'Gesundheit|Untersucht, geimpft, dokumentiert.', 'Auszug|Gut vorbereitet ins neue Zuhause.', 'Danach|Wir bleiben ansprechbar.'],
        ],
        'en' => [
            'h' => ['From a good home.', 'Raised with love.'],
            'l' => 'We breed responsibly and stay in touch with our animals and their people after they move out.',
            't' => 'A puppy moves in and everything changes. Luckily.',
            's' => ['Our animals|Parents, character and origin.', 'Litters|What we plan and when.', 'Upbringing|In the middle of family life.', 'Health|Examined, vaccinated, documented.', 'Moving out|Well prepared for the new home.', 'Afterwards|We stay in reach.'],
        ],
    ],
    'pet-shop' => [
        'scenes' => ['bowl', 'shelf', 'water', 'leaves', 'parcels', 'spheres'], 'palette' => 'petrol',
        'find' => 'tierbedarf, tierfutter, aquaristik, zoohandlung, pet food',
        'de' => [
            'h' => ['Für alle mit Fell, Federn und Flossen.', 'Gutes Futter, guter Rat.'],
            'l' => 'Futter, Zubehör und Beratung für Tiere, die zur Familie gehören.',
            't' => 'Das glücklichste Familienmitglied kann nicht lesen. Wir beraten Sie trotzdem.',
            's' => ['Hunde|Futter, Leinen und Lager.', 'Katzen|Kratzen, klettern, schlafen.', 'Kleintiere|Gehege mit Platz.', 'Aquaristik|Technik, Pflanzen und Wasserwerte.', 'Vögel|Futter und Zubehör, auch für draußen.', 'Ernährung|Passend zu Alter und Verträglichkeit.'],
        ],
        'en' => [
            'h' => ['For all with fur, feathers and fins.', 'Good food, good advice.'],
            'l' => 'Food, supplies and advice for animals who belong to the family.',
            't' => 'The happiest family member cannot read. We advise you anyway.',
            's' => ['Dogs|Food, leads and beds.', 'Cats|Scratching, climbing, sleeping.', 'Small pets|Enclosures with space.', 'Aquariums|Equipment, plants and water quality.', 'Birds|Food and supplies, for the garden too.', 'Nutrition|To suit age and tolerance.'],
        ],
    ],
];
