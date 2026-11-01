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
    'artist' => [
        'scenes' => ['easel', 'folds', 'swatches', 'room', 'spheres', 'stones'], 'palette' => 'tinte',
        'find' => 'maler, bildhauerei, kunst, keramikkünstler, atelier, painter, sculptor',
        'de' => [
            'h' => ['Arbeiten aus dem Atelier.', 'Hinsehen genügt.'],
            'l' => 'Malerei, Objekte und Skizzen, entstanden aus Neugier, Material und langen Nachmittagen.',
            't' => 'Ein Bild ist fertig, wenn es zurückschaut.',
            's' => ['Arbeiten|Eine Auswahl aus dem Atelier.', 'Serien|Themen, die nicht loslassen.', 'Auftragsarbeiten|Für Räume und Menschen.', 'Ausstellungen|Wo etwas zu sehen ist.', 'Atelierbesuch|Nach Absprache und mit Kaffee.', 'Drucke|Kleine Auflagen auf gutem Papier.'],
        ],
        'en' => [
            'h' => ['Work from the studio.', 'Looking is enough.'],
            'l' => 'Paintings, objects and sketches born of curiosity, material and long afternoons.',
            't' => 'A picture is finished when it looks back.',
            's' => ['Works|A selection from the studio.', 'Series|Themes that will not let go.', 'Commissions|For rooms and people.', 'Exhibitions|Where something is on show.', 'Studio visits|By arrangement and with coffee.', 'Prints|Small editions on good paper.'],
        ],
    ],
    'musician' => [
        'scenes' => ['ribbons', 'lamps', 'folds', 'cables', 'circle', 'strands'], 'palette' => 'nacht',
        'find' => 'band, sänger, orchester, chor, songwriter, konzert, singer, choir',
        'de' => [
            'h' => ['Hören Sie selbst.', 'Laut gedacht.'],
            'l' => 'Lieder, Konzerte und Neuigkeiten, direkt von denen, die sie spielen.',
            't' => 'Zwischen zwei Tönen passiert das Meiste.',
            's' => ['Musik|Aufnahmen zum Reinhören.', 'Konzerte|Abende, an denen wir spielen.', 'Über die Musik|Woher sie kommt.', 'Buchen|Für Bühne, Fest und Kirche.', 'Presse|Texte und Bilder zum Verwenden.', 'Unterricht|Weitergeben, was wir können.'],
        ],
        'en' => [
            'h' => ['Listen for yourself.', 'Thinking out loud.'],
            'l' => 'Songs, concerts and news straight from the people who play them.',
            't' => 'Most of it happens between two notes.',
            's' => ['Music|Recordings to listen to.', 'Concerts|Evenings when we play.', 'About the music|Where it comes from.', 'Booking|For stage, party and church.', 'Press|Texts and pictures to use.', 'Lessons|Passing on what we know.'],
        ],
    ],
    'theatre' => [
        'scenes' => ['folds', 'lamps', 'stairs', 'circle', 'arches', 'books'], 'palette' => 'rubin',
        'find' => 'theater, kabarett, oper, schauspiel, kleinkunst, bühne, comedy, playhouse',
        'de' => [
            'h' => ['Der Vorhang geht auf.', 'Heute Abend, nur einmal.'],
            'l' => 'Schauspiel, Musik und Wortkunst auf einer Bühne, die nah am Publikum ist.',
            't' => 'Im Dunkeln sitzen und gemeinsam sehen. Mehr ist es nicht. Weniger auch nicht.',
            's' => ['Spielplan|Was auf dem Programm steht.', 'Ensemble|Menschen auf und hinter der Bühne.', 'Karten|Reservieren und abholen.', 'Junges Theater|Stücke für Kinder und Jugendliche.', 'Gastspiele|Wir kommen, wir laden ein.', 'Vermietung|Die Bühne für Ihr Programm.'],
        ],
        'en' => [
            'h' => ['The curtain rises.', 'Tonight, only once.'],
            'l' => 'Drama, music and spoken word on a stage close to its audience.',
            't' => 'Sitting in the dark and seeing together. No more than that. No less.',
            's' => ['Programme|What is on.', 'Ensemble|People on and behind the stage.', 'Tickets|Reserve and collect.', 'Young theatre|Plays for children and teens.', 'Guest performances|We visit, we invite.', 'Hire|The stage for your programme.'],
        ],
    ],
    'museum' => [
        'scenes' => ['columns', 'arches', 'spheres', 'stairs', 'lamps', 'books'], 'palette' => 'beton',
        'find' => 'heimatmuseum, ausstellung, gedenkstätte, science center, exhibition',
        'de' => [
            'h' => ['Dinge, die etwas zu sagen haben.', 'Bitte nähertreten.'],
            'l' => 'Eine Sammlung, wechselnde Ausstellungen und Räume, in denen Fragen länger bleiben dürfen als Antworten.',
            't' => 'Jedes Objekt war einmal ganz gewöhnlich.',
            's' => ['Sammlung|Stücke und ihre Geschichten.', 'Ausstellungen|Neues auf Zeit.', 'Führungen|Gemeinsam mehr sehen.', 'Schulen und Kitas|Lernen zum Anfassen.', 'Besuch planen|Zeiten, Eintritt und Anfahrt.', 'Shop und Café|Etwas mitnehmen, etwas trinken.'],
        ],
        'en' => [
            'h' => ['Things with something to say.', 'Please come closer.'],
            'l' => 'A collection, changing exhibitions and rooms where questions may stay longer than answers.',
            't' => 'Every object was once quite ordinary.',
            's' => ['Collection|Pieces and their stories.', 'Special exhibitions|New things for a time.', 'Guided tours|Seeing more together.', 'Schools and nurseries|Hands-on learning.', 'Plan your visit|Times, admission and directions.', 'Shop and café|Take something, drink something.'],
        ],
    ],
    'gallery' => [
        'scenes' => ['room', 'arches', 'spheres', 'easel', 'lamps', 'folds'], 'palette' => 'tinte',
        'find' => 'kunstgalerie, kunsthändler, vernissage, art dealer',
        'de' => [
            'h' => ['Kunst braucht Wand.', 'Sehen. Bleiben. Mitnehmen.'],
            'l' => 'Wir zeigen und vermitteln Kunst, die uns nicht mehr losgelassen hat.',
            't' => 'Man kauft kein Bild. Man nimmt einen Blick mit nach Hause.',
            's' => ['Künstlerinnen und Künstler|Positionen, die wir vertreten.', 'Aktuelle Ausstellung|Was gerade an den Wänden hängt.', 'Eröffnungen|Kunst, Gespräche, ein Glas Wein.', 'Beratung|Für Sammlungen und erste Käufe.', 'Unternehmen|Kunst für Räume, in denen gearbeitet wird.', 'Rahmung|Passend zu Bild und Raum.'],
        ],
        'en' => [
            'h' => ['Art needs a wall.', 'See. Stay. Take home.'],
            'l' => 'We show and place art that would not let us go.',
            't' => 'You do not buy a picture. You take a view home.',
            's' => ['Artists|Positions we represent.', 'Current exhibition|What is on the walls now.', 'Openings|Art, conversation, a glass of wine.', 'Advice|For collections and first purchases.', 'Companies|Art for rooms where people work.', 'Framing|To suit picture and room.'],
        ],
    ],
    'cinema' => [
        'scenes' => ['lamps', 'folds', 'ribbons', 'glasses', 'stairs', 'circle'], 'palette' => 'nacht',
        'find' => 'filmtheater, programmkino, open air kino, movie theater',
        'de' => [
            'h' => ['Licht aus.', 'Film ab, Welt aus.'],
            'l' => 'Filme auf großer Leinwand, in guter Gesellschaft und ohne Pausentaste.',
            't' => 'Zu Hause ist der Bildschirm größer geworden. Das Kino auch.',
            's' => ['Programm|Was diese Woche läuft.', 'Besondere Vorstellungen|Klassiker, Originalfassung, Gäste.', 'Kinderkino|Der erste große Film.', 'Karten|Plätze reservieren.', 'Bar|Popcorn, süß oder salzig.', 'Vermietung|Ein Saal nur für Sie.'],
        ],
        'en' => [
            'h' => ['Lights out.', 'Film on, world off.'],
            'l' => 'Films on a big screen, in good company and without a pause button.',
            't' => 'Screens at home have grown. So has the cinema.',
            's' => ['Programme|What is on this week.', 'Special screenings|Classics, original versions, guests.', 'Children\'s cinema|The first big film.', 'Tickets|Reserve your seats.', 'Bar|Popcorn, sweet or salted.', 'Hire|A whole auditorium for you.'],
        ],
    ],
    'author' => [
        'scenes' => ['books', 'desk', 'coffee', 'lamps', 'folds', 'plant'], 'palette' => 'pflaume',
        'find' => 'schriftsteller, verlag, blog, lesung, writer, publishing house',
        'de' => [
            'h' => ['Eine Seite noch.', 'Geschichten, die bleiben möchten.'],
            'l' => 'Bücher, Lesungen und Notizen vom Schreibtisch, für alle, die gern zwischen Zeilen wohnen.',
            't' => 'Jedes Buch beginnt mit einem leeren Nachmittag.',
            's' => ['Bücher|Erschienenes und Kommendes.', 'Leseproben|Die ersten Seiten.', 'Lesungen|Orte und Abende.', 'Für Buchhandlungen|Bestellung und Material.', 'Presse|Bilder, Texte, Kontakt.', 'Briefe|Neuigkeiten vom Schreibtisch.'],
        ],
        'en' => [
            'h' => ['One more page.', 'Stories that want to stay.'],
            'l' => 'Books, readings and notes from the desk, for all who like to live between the lines.',
            't' => 'Every book begins with an empty afternoon.',
            's' => ['Books|Published and forthcoming.', 'Extracts|The first pages.', 'Readings|Places and evenings.', 'For bookshops|Orders and material.', 'Press|Pictures, texts, contact.', 'Letters|News from the desk.'],
        ],
    ],
];
