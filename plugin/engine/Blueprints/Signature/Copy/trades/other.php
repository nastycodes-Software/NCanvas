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
    '*' => [
        'scenes' => ['ribbons', 'arches', 'room', 'desk', 'plant', 'stairs'], 'palette' => null,
        'find' => '',
        'de' => [
            'h' => ['Gute Arbeit. Gut gemacht.', 'Wir machen es richtig.'],
            'l' => 'Wir hören zu, denken mit und erledigen, was wir zusagen.',
            't' => 'Am Ende zählt, dass es stimmt.',
            's' => ['Beratung|Erst verstehen, dann empfehlen.', 'Planung|Ein klarer Weg vom Wunsch zum Ergebnis.', 'Umsetzung|Sorgfältig ausgeführt und gut abgestimmt.', 'Betreuung|Auch danach sind wir ansprechbar.', 'Individuelle Lösungen|Passend zu dem, was Sie wirklich brauchen.', 'Zusammenarbeit|Offen, verlässlich und auf Augenhöhe.'],
        ],
        'en' => [
            'h' => ['Good work. Done well.', 'We do it properly.'],
            'l' => 'We listen, think along and do what we say.',
            't' => 'In the end, what counts is that it is right.',
            's' => ['Advice|First understand, then recommend.', 'Planning|A clear way from wish to result.', 'Delivery|Carefully done and well coordinated.', 'Support|We are still there afterwards.', 'Individual solutions|To suit what you really need.', 'Working together|Open, reliable and as equals.'],
        ],
    ],
];
