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
    'cleaning' => [
        'scenes' => ['water', 'spheres', 'room', 'facade', 'towels', 'stairs'], 'palette' => 'himmel',
        'find' => 'reinigungsfirma, putzfirma, fensterputzer, büroreinigung, hausreinigung, window cleaning',
        'de' => [
            'h' => ['Sauber. Und zwar überall.', 'Morgens glänzt es einfach.'],
            'l' => 'Wir reinigen Büros, Praxen, Treppenhäuser und Fenster, gründlich, leise und nach festem Plan.',
            't' => 'Sauberkeit fällt auf, wenn sie fehlt.',
            's' => ['Büroreinigung|Vor oder nach der Arbeit.', 'Glas und Fassade|Wieder klare Sicht.', 'Treppenhäuser|Regelmäßig und verlässlich.', 'Grundreinigung|Wenn es einmal richtig sein muss.', 'Bauendreinigung|Staub raus, Schlüssel rein.', 'Privathaushalte|Mehr freie Zeit am Wochenende.'],
        ],
        'en' => [
            'h' => ['Clean. All of it.', 'In the morning it simply shines.'],
            'l' => 'We clean offices, practices, stairwells and windows thoroughly, quietly and to a fixed plan.',
            't' => 'You notice cleanliness when it is missing.',
            's' => ['Office cleaning|Before or after work.', 'Glass and facade|A clear view again.', 'Stairwells|Regular and reliable.', 'Deep cleaning|When it has to be done properly.', 'After building work|Dust out, keys in.', 'Private homes|More free time at the weekend.'],
        ],
    ],
    'facility' => [
        'scenes' => ['house', 'door', 'leaves', 'copper', 'stairs', 'lamps'], 'palette' => 'tanne',
        'find' => 'hausmeister, objektbetreuung, winterdienst, facility management, janitor',
        'de' => [
            'h' => ['Jemand kümmert sich.', 'Tropft, klemmt, flackert? Gleich nicht mehr.'],
            'l' => 'Wir betreuen Häuser und Anlagen, erledigen kleine Reparaturen und haben ein Auge auf das Ganze.',
            't' => 'Ein Haus braucht jemanden, der es grüßt.',
            's' => ['Objektbetreuung|Regelmäßige Rundgänge mit offenen Augen.', 'Kleinreparaturen|Lampen, Schlösser, Wasserhähne.', 'Gartenpflege|Rasen, Hecken und Wege.', 'Winterdienst|Geräumt, bevor Sie losgehen.', 'Treppenhaus|Sauber und hell.', 'Mülltonnen|Raus und wieder rein.'],
        ],
        'en' => [
            'h' => ['Someone takes care.', 'Dripping, stuck, flickering? Not for long.'],
            'l' => 'We look after houses and grounds, do small repairs and keep an eye on the whole.',
            't' => 'A house needs someone who greets it.',
            's' => ['Property care|Regular rounds with open eyes.', 'Small repairs|Lamps, locks, taps.', 'Grounds|Lawns, hedges and paths.', 'Winter service|Cleared before you leave.', 'Stairwells|Clean and bright.', 'Bins|Out and back in.'],
        ],
    ],
    'locksmith' => [
        'scenes' => ['door', 'gears', 'copper', 'house', 'lens', 'cables'], 'palette' => 'marine',
        'find' => 'schlüsselnotdienst, schließanlage, alarmanlage, einbruchschutz, locksmith',
        'de' => [
            'h' => ['Zu ist zu. Außer für uns.', 'Die Tür geht wieder auf.'],
            'l' => 'Wir öffnen, sichern und tauschen Schlösser und sagen vorher, was es kostet.',
            't' => 'Der Schlüssel liegt drinnen. Das kennen alle.',
            's' => ['Türöffnung|Möglichst ohne Schaden.', 'Schlösser und Zylinder|Getauscht und erklärt.', 'Schließanlagen|Ein Schlüssel für das Richtige.', 'Einbruchschutz|Schwachstellen finden und schließen.', 'Alarm und Video|Passend zum Haus.', 'Schlüssel|Nachgemacht nach Muster.'],
        ],
        'en' => [
            'h' => ['Locked is locked. Except for us.', 'The door opens again.'],
            'l' => 'We open, secure and replace locks and tell you beforehand what it costs.',
            't' => 'The key is inside. We have all been there.',
            's' => ['Door opening|Without damage where possible.', 'Locks and cylinders|Replaced and explained.', 'Master key systems|One key for the right doors.', 'Burglary protection|Finding and closing weak points.', 'Alarm and video|To suit the building.', 'Keys|Copied from your pattern.'],
        ],
    ],
    'funeral' => [
        'scenes' => ['arches', 'stones', 'plant', 'water', 'door', 'folds'], 'palette' => 'pflaume',
        'find' => 'bestatter, bestattungsinstitut, beerdigung, trauerfeier, undertaker',
        'de' => [
            'h' => ['Abschied braucht Zeit.', 'Wir sind an Ihrer Seite.'],
            'l' => 'Wir begleiten Sie in den Tagen des Abschieds, nehmen Ihnen Wege ab und lassen Raum für das, was wichtig ist.',
            't' => 'Was bleibt, ist die Liebe und das Erzählen.',
            's' => ['Im Trauerfall|Was jetzt zu tun ist, Schritt für Schritt.', 'Bestattungsarten|Erde, Feuer, See oder Wald.', 'Trauerfeier|Persönlich gestaltet, mit Musik und Worten.', 'Formalitäten|Wir kümmern uns um Behörden und Papiere.', 'Vorsorge|Selbst bestimmen und andere entlasten.', 'Trauerbegleitung|Auch nach dem Abschied ansprechbar.'],
        ],
        'en' => [
            'h' => ['Saying goodbye takes time.', 'We are at your side.'],
            'l' => 'We accompany you in the days of farewell, take errands off your hands and leave room for what matters.',
            't' => 'What remains is love, and the telling.',
            's' => ['When someone dies|What to do now, step by step.', 'Kinds of funeral|Burial, cremation, sea or forest.', 'The ceremony|Personal, with music and words.', 'Formalities|We deal with authorities and papers.', 'Planning ahead|Deciding yourself and easing others.', 'Grief support|In reach after the farewell too.'],
        ],
    ],
    'clearance' => [
        'scenes' => ['parcels', 'furniture', 'door', 'house', 'shelf', 'stairs'], 'palette' => 'sand',
        'find' => 'haushaltsauflösung, wohnungsauflösung, sperrmüll, räumung, junk removal',
        'de' => [
            'h' => ['Wieder Platz.', 'Aus voll wird frei.'],
            'l' => 'Wir räumen Wohnungen, Keller und Häuser, sortieren mit Respekt und übergeben besenrein.',
            't' => 'Hinter jedem Gegenstand stand einmal ein Grund.',
            's' => ['Haushaltsauflösung|Diskret und mit Gefühl.', 'Keller und Dachboden|Endlich angehen.', 'Gewerbe|Lager, Büro und Laden.', 'Verwertung|Brauchbares bekommt ein neues Leben.', 'Entsorgung|Getrennt und ordentlich.', 'Übergabe|Leer, sauber, fertig.'],
        ],
        'en' => [
            'h' => ['Room again.', 'From full to free.'],
            'l' => 'We clear flats, cellars and houses, sort with respect and hand over swept clean.',
            't' => 'Behind every object there was once a reason.',
            's' => ['House clearance|Discreet and with feeling.', 'Cellars and lofts|Tackled at last.', 'Commercial|Stores, offices and shops.', 'Reuse|Useful things get a new life.', 'Disposal|Separated and proper.', 'Handover|Empty, clean, done.'],
        ],
    ],
    'laundry' => [
        'scenes' => ['folds', 'towels', 'bottles', 'water', 'bed', 'ribbons'], 'palette' => 'himmel',
        'find' => 'reinigung, chemische reinigung, hemdenservice, bügelservice, dry cleaner',
        'de' => [
            'h' => ['Flecken gehen. Lieblingsstücke bleiben.', 'Frisch gefaltet.'],
            'l' => 'Wir waschen, reinigen und bügeln Kleidung, Bettwäsche und empfindliche Stoffe.',
            't' => 'Nichts riecht so sehr nach Sonntag wie frische Wäsche.',
            's' => ['Textilreinigung|Anzüge, Kleider und Mäntel.', 'Hemden und Blusen|Gebügelt auf dem Bügel.', 'Haushaltswäsche|Bettwäsche, Tischdecken und Handtücher.', 'Leder und Besonderes|Sorgfältig geprüft und behandelt.', 'Teppiche|Gründlich bis in den Flor.', 'Betriebe|Wäsche für Hotel, Küche und Praxis.'],
        ],
        'en' => [
            'h' => ['Stains leave. Favourites stay.', 'Freshly folded.'],
            'l' => 'We wash, clean and iron clothes, bed linen and delicate fabrics.',
            't' => 'Nothing smells more like Sunday than fresh laundry.',
            's' => ['Dry cleaning|Suits, dresses and coats.', 'Shirts and blouses|Ironed and on the hanger.', 'Household linen|Bedding, tablecloths and towels.', 'Leather and specials|Carefully checked and treated.', 'Carpets|Thorough, down to the pile.', 'Businesses|Laundry for hotel, kitchen and practice.'],
        ],
    ],
    'security' => [
        'scenes' => ['door', 'city', 'lamps', 'facade', 'lens', 'columns'], 'palette' => 'nacht',
        'find' => 'wachdienst, objektschutz, veranstaltungsschutz, security, bewachung',
        'de' => [
            'h' => ['Wir sind wach.', 'Ruhe ist auch eine Leistung.'],
            'l' => 'Wir schützen Gebäude, Veranstaltungen und Menschen, aufmerksam, freundlich und gut vorbereitet.',
            't' => 'Ein ruhiger Abend ist ein guter Abend.',
            's' => ['Objektschutz|Präsenz, die auffällt, wenn sie soll.', 'Veranstaltungen|Einlass, Überblick und Gelassenheit.', 'Empfang|Der erste Eindruck Ihres Hauses.', 'Rundgänge|Unregelmäßig, damit es wirkt.', 'Baustellen|Material bleibt, wo es ist.', 'Konzepte|Risiken kennen, bevor sie eintreten.'],
        ],
        'en' => [
            'h' => ['We are awake.', 'Calm is a service too.'],
            'l' => 'We protect buildings, events and people, attentively, politely and well prepared.',
            't' => 'A quiet evening is a good evening.',
            's' => ['Site protection|Presence that shows when it should.', 'Events|Entry, overview and composure.', 'Reception|The first impression of your house.', 'Patrols|Irregular, so that they work.', 'Building sites|Materials stay where they are.', 'Concepts|Knowing risks before they occur.'],
        ],
    ],
    'pest-control' => [
        'scenes' => ['house', 'door', 'leaves', 'stones', 'lens', 'shelf'], 'palette' => 'moos',
        'find' => 'kammerjäger, wespennest, ungeziefer, mäuse, exterminator',
        'de' => [
            'h' => ['Unerwünschte Gäste?', 'Bald sind Sie wieder allein.'],
            'l' => 'Wir finden die Ursache, handeln gezielt und sorgen dafür, dass es nicht wieder passiert.',
            't' => 'Sie waren zuerst da. Sagen sie.',
            's' => ['Wespen und Hornissen|Umsiedeln, wenn es geht.', 'Mäuse und Ratten|Finden, fangen, Zugänge schließen.', 'Insekten|Schaben, Ameisen, Bettwanzen.', 'Holzschädlinge|Balken prüfen und behandeln.', 'Gastronomie und Betriebe|Vorbeugen und dokumentieren.', 'Taubenabwehr|Sauber und tiergerecht.'],
        ],
        'en' => [
            'h' => ['Unwanted guests?', 'Soon you will be alone again.'],
            'l' => 'We find the cause, act precisely and make sure it does not happen again.',
            't' => 'They were here first. They say.',
            's' => ['Wasps and hornets|Relocated where possible.', 'Mice and rats|Find, catch, close the gaps.', 'Insects|Cockroaches, ants, bedbugs.', 'Wood pests|Checking and treating beams.', 'Restaurants and businesses|Preventing and documenting.', 'Pigeons|Clean and humane deterrents.'],
        ],
    ],
    'household-help' => [
        'scenes' => ['coffee', 'room', 'plant', 'towels', 'door', 'bread'], 'palette' => 'rose',
        'find' => 'seniorenbetreuung, alltagshilfe, haushaltshilfe, einkaufshilfe, babysitter, home care',
        'de' => [
            'h' => ['Ein bisschen Hilfe tut gut.', 'Damit Zuhause Zuhause bleibt.'],
            'l' => 'Wir helfen im Haushalt, begleiten zu Terminen und bringen Zeit für ein Gespräch mit.',
            't' => 'Manchmal ist der Kaffee wichtiger als das Staubsaugen.',
            's' => ['Haushalt|Putzen, waschen, aufräumen.', 'Einkaufen|Mit Ihnen oder für Sie.', 'Begleitung|Zum Arzt, zum Amt, ins Café.', 'Gesellschaft|Reden, spielen, spazieren.', 'Familien|Unterstützung in vollen Zeiten.', 'Entlastung|Für alle, die sonst pflegen.'],
        ],
        'en' => [
            'h' => ['A little help feels good.', 'So that home stays home.'],
            'l' => 'We help around the house, come along to appointments and bring time for a chat.',
            't' => 'Sometimes the coffee matters more than the vacuuming.',
            's' => ['Housework|Cleaning, washing, tidying.', 'Shopping|With you or for you.', 'Company on the way|To the doctor, the office, the café.', 'Company at home|Talking, playing, walking.', 'Families|Support in busy times.', 'Relief|For all who usually do the caring.'],
        ],
    ],
];
