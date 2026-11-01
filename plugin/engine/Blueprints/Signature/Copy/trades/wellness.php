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
    'hair' => [
        'scenes' => ['strands', 'bottles', 'plant', 'room', 'shelf', 'towels'], 'palette' => 'kupfer',
        'find' => 'friseur, friseurin, haarschnitt, balayage, hairdresser',
        'de' => [
            'h' => ['Haare, die zu Ihnen passen.', 'Ein Schnitt, der sitzt.'],
            'l' => 'Wir nehmen uns Zeit für Beratung, Schnitt und Farbe, damit Ihre Frisur auch nach dem Waschen noch stimmt.',
            't' => 'Ein guter Schnitt erinnert daran, wie leicht sich ein Tag anfühlen kann.',
            's' => ['Schnitt|Beraten, waschen, schneiden, stylen.', 'Farbe|Von der feinen Strähne bis zur neuen Nuance.', 'Balayage|Weiche Übergänge, wie von der Sonne.', 'Pflege|Behandlungen für Glanz und Kraft.', 'Hochstecken|Für Hochzeiten und besondere Abende.', 'Bart|Form und Pflege mit ruhiger Hand.'],
        ],
        'en' => [
            'h' => ['Hair that suits you.', 'A cut that sits right.'],
            'l' => 'We take time for advice, cut and colour, so your hair still looks right after you wash it.',
            't' => 'A good cut reminds you how light a day can feel.',
            's' => ['Cut|Advice, wash, cut, style.', 'Colour|From fine highlights to a whole new shade.', 'Balayage|Soft transitions, as if from the sun.', 'Care|Treatments for shine and strength.', 'Updos|For weddings and special evenings.', 'Beards|Shape and care with a steady hand.'],
        ],
    ],
    'beauty' => [
        'scenes' => ['bottles', 'towels', 'plant', 'folds', 'water', 'shelf'], 'palette' => 'rose',
        'find' => 'kosmetikstudio, gesichtsbehandlung, wimpern, waxing, beautician',
        'de' => [
            'h' => ['Schönheit, die nach Ihnen aussieht.', 'Zeit für Ihre Haut.'],
            'l' => 'Behandlungen, die auf Ihre Haut abgestimmt sind, in einer Umgebung, in der man gern einen Moment länger bleibt.',
            't' => 'Gepflegte Haut erzählt von Zeit, die man sich genommen hat.',
            's' => ['Gesichtsbehandlung|Reinigung und Pflege nach Hauttyp.', 'Maniküre|Gepflegte Hände, natürlich oder mit Farbe.', 'Pediküre|Leichte Schritte zu jeder Jahreszeit.', 'Wimpern und Brauen|Form, die den Blick öffnet.', 'Make-up|Für den Alltag oder den großen Auftritt.', 'Haarentfernung|Schonend und gründlich.'],
        ],
        'en' => [
            'h' => ['Beauty that looks like you.', 'Time for your skin.'],
            'l' => 'Treatments matched to your skin, in a place where you will gladly stay a moment longer.',
            't' => 'Cared-for skin tells of time you allowed yourself.',
            's' => ['Facials|Cleansing and care for your skin type.', 'Manicure|Well-kept hands, natural or with colour.', 'Pedicure|Light steps in every season.', 'Lashes and brows|Shape that opens up the eyes.', 'Make-up|For every day or the big occasion.', 'Hair removal|Gentle and thorough.'],
        ],
    ],
    'spa' => [
        'scenes' => ['towels', 'stones', 'water', 'bottles', 'plant', 'folds'], 'palette' => null,
        'find' => 'wellness, day spa, floating',
        'de' => [
            'h' => ['Ankommen. Durchatmen.', 'Stille, die guttut.'],
            'l' => 'Wärme, Wasser und ruhige Hände. Ein Ort, an dem der Tag langsamer wird.',
            't' => 'Erholung beginnt in dem Moment, in dem niemand mehr etwas will.',
            's' => ['Massagen|Vom sanften Streichen bis zum tiefen Druck.', 'Sauna|Wärme, die Körper und Kopf löst.', 'Bäder|Kräuter, Öl und genug Zeit.', 'Gesichtspflege|Frische für müde Haut.', 'Zeit zu zweit|Gemeinsam nichts tun.', 'Gutscheine|Ruhe zum Verschenken.'],
        ],
        'en' => [
            'h' => ['Arrive. Breathe out.', 'Quiet that does you good.'],
            'l' => 'Warmth, water and calm hands. A place where the day slows down.',
            't' => 'Rest begins the moment nobody wants anything from you.',
            's' => ['Massage|From gentle strokes to deep pressure.', 'Sauna|Warmth that loosens body and mind.', 'Baths|Herbs, oils and time enough.', 'Facial care|Freshness for tired skin.', 'Time for two|Doing nothing, together.', 'Vouchers|Peace and quiet to give away.'],
        ],
    ],
    'fitness' => [
        'scenes' => ['weights', 'mat-roll', 'room', 'water', 'towels', 'stairs'], 'palette' => 'signal',
        'find' => 'fitnessstudio, gym, pilates',
        'de' => [
            'h' => ['Stärker als gestern.', 'Training, das zu Ihrem Leben passt.'],
            'l' => 'Ob erster Versuch oder nächstes Ziel: Wir zeigen, wie es richtig geht, und bleiben an Ihrer Seite.',
            't' => 'Der schwerste Weg ist der bis zur Tür. Danach wird es leichter.',
            's' => ['Krafttraining|Sauber lernen, sicher steigern.', 'Ausdauer|Mehr Luft für den Alltag.', 'Kurse|Zusammen macht es mehr Spaß.', 'Personal Training|Volle Aufmerksamkeit für Ihr Ziel.', 'Trainingsplan|Ein Plan, den man wirklich durchhält.', 'Beweglichkeit|Dehnen, mobilisieren, erholen.'],
        ],
        'en' => [
            'h' => ['Stronger than yesterday.', 'Training that fits your life.'],
            'l' => 'Whether it is your first try or your next goal: we show you how to do it right and stay by your side.',
            't' => 'The hardest part is getting to the door. After that it gets easier.',
            's' => ['Strength training|Learn it properly, build up safely.', 'Endurance|More breath for everyday life.', 'Classes|It is more fun together.', 'Personal training|Full attention on your goal.', 'Training plans|A plan you will actually stick to.', 'Mobility|Stretch, mobilise, recover.'],
        ],
    ],
    'yoga' => [
        'scenes' => ['mat-roll', 'stones', 'plant', 'water', 'folds', 'room'], 'palette' => null,
        'find' => 'yogastudio, meditation, pilates, yoga teacher',
        'de' => [
            'h' => ['Atmen. Strecken. Da sein.', 'Eine Stunde nur für Sie.'],
            'l' => 'Yoga für Anfänger und Geübte, in kleinen Gruppen und in einem Raum, der ruhig macht.',
            't' => 'Auf der Matte ist genug Platz für alles, was der Tag mitgebracht hat.',
            's' => ['Hatha Yoga|Klare Haltungen, ruhig geübt.', 'Vinyasa|Fließende Bewegung im Rhythmus des Atems.', 'Yin Yoga|Lange halten, tief loslassen.', 'Meditation|Stille üben, Minute für Minute.', 'Einsteigerkurse|Alles Wichtige von Anfang an.', 'Einzelstunden|Üben mit Blick auf Ihren Körper.'],
        ],
        'en' => [
            'h' => ['Breathe. Stretch. Be here.', 'An hour just for you.'],
            'l' => 'Yoga for beginners and the practised, in small groups and in a room that makes you calm.',
            't' => 'There is room on the mat for everything the day has brought.',
            's' => ['Hatha yoga|Clear postures, practised calmly.', 'Vinyasa|Flowing movement in time with the breath.', 'Yin yoga|Hold for long, let go deeply.', 'Meditation|Practising stillness, minute by minute.', 'Beginners’ courses|Everything that matters, from the start.', 'Private lessons|Practice with an eye on your body.'],
        ],
    ],
    'barber' => [
        'scenes' => ['strands', 'bottles', 'shelf', 'towels', 'lamps', 'door'], 'palette' => 'nacht',
        'find' => 'barbier, herrenfriseur, bart, rasur, men\'s haircut',
        'de' => [
            'h' => ['Messer. Schere. Ruhe.', 'Eine halbe Stunde nur für Sie.'],
            'l' => 'Haarschnitt, Bart und Rasur mit warmem Tuch, sauberer Kante und einem guten Gespräch, wenn Sie möchten.',
            't' => 'Ein guter Schnitt sitzt auch noch nach zwei Wochen.',
            's' => ['Haarschnitt|Klassisch oder modern, sauber geschnitten.', 'Bart|Form, Kontur und Pflege.', 'Nassrasur|Warme Tücher und eine ruhige Hand.', 'Schnitt und Bart|Alles in einem Termin.', 'Junge Kunden|Geduld für die Kleinen.', 'Pflege|Öle und Pomaden, die wir selbst benutzen.'],
        ],
        'en' => [
            'h' => ['Razor. Scissors. Calm.', 'Half an hour just for you.'],
            'l' => 'Haircut, beard and shave with a hot towel, a clean edge and good conversation if you feel like it.',
            't' => 'A good cut still sits after two weeks.',
            's' => ['Haircut|Classic or modern, cleanly cut.', 'Beard|Shape, outline and care.', 'Wet shave|Hot towels and a steady hand.', 'Cut and beard|All in one appointment.', 'Young customers|Patience for the little ones.', 'Grooming|Oils and pomades we use ourselves.'],
        ],
    ],
    'nails' => [
        'scenes' => ['bottles', 'swatches', 'towels', 'folds', 'spheres', 'shelf'], 'palette' => 'rose',
        'find' => 'maniküre, pediküre, gelnägel, manicure',
        'de' => [
            'h' => ['Bis in die Fingerspitzen.', 'Hände, die man gern zeigt.'],
            'l' => 'Maniküre, Modellage und Design in ruhiger Atmosphäre, sorgfältig und hygienisch gearbeitet.',
            't' => 'Hände reden mit. Sie dürfen gut aussehen dabei.',
            's' => ['Maniküre|Form, Pflege und Lack.', 'Modellage|Gel oder Acryl, natürlich oder lang.', 'Shellac|Farbe, die wochenlang hält.', 'Pediküre|Gepflegte Füße zu jeder Jahreszeit.', 'Design|Von zart bis auffällig.', 'Auffüllen|Nachwuchs sauber ausgeglichen.'],
        ],
        'en' => [
            'h' => ['To your fingertips.', 'Hands worth showing.'],
            'l' => 'Manicure, extensions and design in a calm setting, done carefully and hygienically.',
            't' => 'Hands join in the talking. They may look good doing it.',
            's' => ['Manicure|Shape, care and polish.', 'Extensions|Gel or acrylic, natural or long.', 'Shellac|Colour that lasts for weeks.', 'Pedicure|Well-kept feet in every season.', 'Nail design|From delicate to striking.', 'Refills|Regrowth neatly evened out.'],
        ],
    ],
    'tattoo' => [
        'scenes' => ['easel', 'swatches', 'lamps', 'books', 'folds', 'spheres'], 'palette' => 'nacht',
        'find' => 'tätowierer, tattoostudio, piercer, permanent make-up, body art',
        'de' => [
            'h' => ['Bleibt. Ein Leben lang.', 'Ihre Idee, unter der Haut.'],
            'l' => 'Wir zeichnen eigene Entwürfe, stechen sauber und nehmen uns Zeit, bevor die Nadel ins Spiel kommt.',
            't' => 'Ein gutes Tattoo beginnt mit einem guten Gespräch.',
            's' => ['Beratung|Motiv, Stelle, Größe und Ablauf.', 'Eigene Entwürfe|Für Sie gezeichnet, nur einmal gestochen.', 'Fine Line|Feine Linien und kleine Motive.', 'Cover-up|Altes wird zu etwas Neuem.', 'Piercing|Sorgfältig gesetzt, gut erklärt.', 'Nachsorge|Damit alles gut abheilt.'],
        ],
        'en' => [
            'h' => ['It stays. For life.', 'Your idea, under the skin.'],
            'l' => 'We draw our own designs, work cleanly and take time before the needle comes into play.',
            't' => 'A good tattoo starts with a good conversation.',
            's' => ['Consultation|Motif, place, size and procedure.', 'Custom designs|Drawn for you, tattooed only once.', 'Fine line|Delicate lines and small motifs.', 'Cover-ups|Turning the old into something new.', 'Piercing|Carefully placed, well explained.', 'Aftercare|So that everything heals well.'],
        ],
    ],
    'massage' => [
        'scenes' => ['towels', 'stones', 'folds', 'water', 'bottles', 'mat-roll'], 'palette' => 'salbei',
        'find' => 'masseur, thai massage, wellnessmassage, massage therapist',
        'de' => [
            'h' => ['Loslassen.', 'Eine Stunde, in der nichts muss.'],
            'l' => 'Massagen, die sich nach Ihnen richten: kräftig oder sanft, für den Rücken oder den ganzen Körper.',
            't' => 'Schultern erzählen, wie die Woche war.',
            's' => ['Klassische Massage|Verspannungen gezielt angehen.', 'Rücken und Nacken|Für alle, die viel sitzen.', 'Aromaölmassage|Warmes Öl, ruhige Griffe.', 'Hot Stone|Wärme, die tief ankommt.', 'Fußreflexzonen|Entspannung von unten.', 'Gutscheine|Ein Geschenk, das niemand umtauscht.'],
        ],
        'en' => [
            'h' => ['Let go.', 'One hour with nothing to do.'],
            'l' => 'Massages that follow you: firm or gentle, for the back or the whole body.',
            't' => 'Shoulders tell you how the week went.',
            's' => ['Classic massage|Addressing tension precisely.', 'Back and neck|For everyone who sits a lot.', 'Aromatic oil massage|Warm oil and calm hands.', 'Hot stone|Warmth that reaches deep.', 'Foot reflexology|Relaxing from the ground up.', 'Vouchers|A present nobody returns.'],
        ],
    ],
    'personal-training' => [
        'scenes' => ['weights', 'mat-roll', 'stairs', 'room', 'water', 'towels'], 'palette' => 'signal',
        'find' => 'personal trainer, einzeltraining, fitnesscoach, ems, crossfit',
        'de' => [
            'h' => ['Ihr Ziel. Unser Plan.', 'Training, das zu Ihnen passt.'],
            'l' => 'Einzeltraining mit klarem Aufbau, ehrlicher Rückmeldung und Terminen, die in Ihren Kalender passen.',
            't' => 'Der schwerste Schritt ist der durch die Tür.',
            's' => ['Standortbestimmung|Wo Sie stehen und wohin Sie möchten.', 'Einzeltraining|Volle Aufmerksamkeit, saubere Technik.', 'Kleine Gruppen|Zusammen mehr schaffen.', 'Kraft und Haltung|Stark im Alltag.', 'Ausdauer|Vom ersten Kilometer bis zum Lauf.', 'Online-Betreuung|Pläne und Rückmeldung von überall.'],
        ],
        'en' => [
            'h' => ['Your goal. Our plan.', 'Training that suits you.'],
            'l' => 'One-to-one training with a clear structure, honest feedback and times that fit your calendar.',
            't' => 'The hardest step is the one through the door.',
            's' => ['Assessment|Where you are and where you want to be.', 'One-to-one|Full attention and clean technique.', 'Small groups|Achieving more together.', 'Strength and posture|Strong in daily life.', 'Endurance|From the first mile to the race.', 'Online coaching|Plans and feedback from anywhere.'],
        ],
    ],
    'dance' => [
        'scenes' => ['ribbons', 'folds', 'room', 'circle', 'lamps', 'stairs'], 'palette' => 'pflaume',
        'find' => 'tanzkurs, ballett, hip hop, hochzeitstanz, tanzstudio, ballet',
        'de' => [
            'h' => ['Darf ich bitten?', 'Erst zählen. Dann tanzen.'],
            'l' => 'Kurse für Paare, Kinder und alle, die Musik nicht im Sitzen hören können.',
            't' => 'Niemand schaut auf Ihre Füße. Versprochen.',
            's' => ['Paartanz|Vom ersten Schritt bis zum Walzer.', 'Hochzeitstanz|Sicher über die Tanzfläche.', 'Kindertanz|Bewegung, Musik und Fantasie.', 'Ballett|Haltung, Technik und Ausdruck.', 'Hip-Hop und Modern|Choreografien mit Energie.', 'Tanzabende|Üben, treffen, weitertanzen.'],
        ],
        'en' => [
            'h' => ['May I have this dance?', 'First count. Then dance.'],
            'l' => 'Classes for couples, children and everyone who cannot listen to music sitting down.',
            't' => 'Nobody looks at your feet. Promised.',
            's' => ['Ballroom|From the first step to the waltz.', 'Wedding dance|Confident across the floor.', 'Children\'s dance|Movement, music and imagination.', 'Ballet|Posture, technique and expression.', 'Hip-hop and modern|Choreographies with energy.', 'Dance nights|Practise, meet, keep dancing.'],
        ],
    ],
    'martial-arts' => [
        'scenes' => ['mat-roll', 'circle', 'room', 'weights', 'stairs', 'folds'], 'palette' => 'rubin',
        'find' => 'karate, judo, boxen, taekwondo, kickboxen, selbstverteidigung, boxing',
        'de' => [
            'h' => ['Stärke beginnt mit Respekt.', 'Aufstehen. Weitermachen.'],
            'l' => 'Wir trainieren Körper und Haltung, für Kinder, Einsteiger und alle, die mehr wollen als Schwitzen.',
            't' => 'Der wichtigste Gegner ist die Ausrede.',
            's' => ['Kinder|Mut, Regeln und viel Bewegung.', 'Einsteiger|Technik von Grund auf.', 'Fortgeschrittene|Feinheiten, Taktik und Sparring.', 'Selbstverteidigung|Gefahren erkennen und handeln.', 'Fitness|Ausdauer und Kraft mit Handschuhen.', 'Prüfungen|Schritt für Schritt zum nächsten Grad.'],
        ],
        'en' => [
            'h' => ['Strength begins with respect.', 'Get up. Carry on.'],
            'l' => 'We train body and attitude, for children, beginners and all who want more than to sweat.',
            't' => 'The main opponent is the excuse.',
            's' => ['Children|Courage, rules and plenty of movement.', 'Beginners|Technique from the ground up.', 'Advanced|Finer points, tactics and sparring.', 'Self-defence|Recognising danger and acting.', 'Fitness|Endurance and strength with gloves on.', 'Gradings|Step by step to the next level.'],
        ],
    ],
    'makeup' => [
        'scenes' => ['bottles', 'swatches', 'folds', 'lamps', 'strands', 'plant'], 'palette' => 'rose',
        'find' => 'visagist, brautstyling, make-up artist, bridal hair',
        'de' => [
            'h' => ['Sie, an Ihrem schönsten Tag.', 'Strahlen, ohne verkleidet zu sein.'],
            'l' => 'Make-up und Haare für Hochzeit, Shooting und besondere Abende, abgestimmt auf Gesicht und Anlass.',
            't' => 'Gutes Make-up hört man daran, dass jemand sagt: Du siehst glücklich aus.',
            's' => ['Brautstyling|Mit Probetermin und Ruhe am Morgen.', 'Brautjungfern und Gäste|Alle fertig zur richtigen Zeit.', 'Shootings|Make-up, das vor der Kamera hält.', 'Abend-Make-up|Für Ball, Bühne und Feier.', 'Schminkkurse|Allein oder mit Freundinnen.', 'Unterwegs|Wir kommen dorthin, wo Sie feiern.'],
        ],
        'en' => [
            'h' => ['You, on your best day.', 'Radiant without a disguise.'],
            'l' => 'Make-up and hair for weddings, shoots and special evenings, matched to face and occasion.',
            't' => 'Good make-up is when someone says: you look happy.',
            's' => ['Bridal styling|With a trial and a calm morning.', 'Bridesmaids and guests|Everyone ready at the right time.', 'Shoots|Make-up that lasts on camera.', 'Evening make-up|For balls, stages and parties.', 'Workshops|On your own or with friends.', 'On location|We come to where you celebrate.'],
        ],
    ],
    'climbing' => [
        'scenes' => ['stones', 'weights', 'mat-roll', 'beams', 'swatches', 'circle'], 'palette' => 'signal',
        'find' => 'klettern, bouldern, kletterwand, bouldering',
        'de' => [
            'h' => ['Hoch hinaus.', 'Ein Griff nach dem anderen.'],
            'l' => 'Routen für den ersten Versuch und für das hundertste Projekt, dazu Kurse, Ausrüstung und gute Gesellschaft.',
            't' => 'Fallen gehört dazu. Aufstehen auch.',
            's' => ['Bouldern|Ohne Seil, mit dicken Matten.', 'Seilklettern|Vorstieg und Toprope an hohen Wänden.', 'Einsteigerkurse|Sichern, greifen, Vertrauen fassen.', 'Kinder|Klettergruppen und Geburtstage.', 'Training|Kraft und Technik mit Plan.', 'Verleih|Schuhe und Gurte gibt es bei uns.'],
        ],
        'en' => [
            'h' => ['Aim high.', 'One hold at a time.'],
            'l' => 'Routes for the first try and the hundredth project, with courses, gear and good company.',
            't' => 'Falling is part of it. So is getting up.',
            's' => ['Bouldering|No rope, thick mats.', 'Rope climbing|Lead and top rope on high walls.', 'Beginner courses|Belaying, gripping, building trust.', 'Children|Climbing groups and birthdays.', 'Training|Strength and technique with a plan.', 'Rental|Shoes and harnesses are here.'],
        ],
    ],
];
