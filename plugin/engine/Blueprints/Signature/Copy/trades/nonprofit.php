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
    'club' => [
        'scenes' => ['circle', 'leaves', 'coffee', 'books', 'pitch', 'door'], 'palette' => null,
        'find' => 'förderverein, kulturverein, musikverein, schützenverein, gemeinnützig',
        'de' => [
            'h' => ['Zusammen macht es mehr aus.', 'Ein Verein lebt vom Mitmachen.'],
            'l' => 'Wir treffen uns, packen an und freuen uns über jeden Menschen, der dazukommt.',
            't' => 'Aus Fremden werden hier ziemlich schnell Bekannte.',
            's' => ['Treffen|Regelmäßig, offen und ohne Anmeldung.', 'Projekte|Ideen, die wir gemeinsam umsetzen.', 'Veranstaltungen|Feste, Vorträge und Ausflüge.', 'Jugend|Eigene Angebote für die Jüngeren.', 'Mitglied werden|So einfach geht es.', 'Unterstützen|Mit Zeit, Ideen oder einer Spende.'],
        ],
        'en' => [
            'h' => ['Together it means more.', 'A club lives from joining in.'],
            'l' => 'We meet, lend a hand and are glad of everyone who comes along.',
            't' => 'Strangers become friends rather quickly here.',
            's' => ['Meetings|Regular, open and without signing up.', 'Projects|Ideas we put into practice together.', 'Events|Parties, talks and outings.', 'Young people|Activities of their own for the younger ones.', 'Become a member|It is this simple.', 'Support us|With time, ideas or a donation.'],
        ],
    ],
    'sports' => [
        'scenes' => ['pitch', 'circle', 'weights', 'towels', 'water', 'stairs'], 'palette' => null,
        'find' => 'fußballverein, turnverein, handball, sportclub, football club',
        'de' => [
            'h' => ['Dein Verein. Dein Spiel.', 'Gemeinsam auf dem Platz.'],
            'l' => 'Training, Spiele und eine Mannschaft, die auch nach dem Abpfiff zusammenbleibt.',
            't' => 'Man gewinnt zusammen. Und verliert nie allein.',
            's' => ['Kinder und Jugend|Spaß an Bewegung von Anfang an.', 'Mannschaften|Für jede Altersklasse das passende Team.', 'Breitensport|Dabei sein zählt.', 'Trainingszeiten|Wann und wo wir uns treffen.', 'Ehrenamt|Helfende Hände machen Spiele möglich.', 'Mitglied werden|Probetraining ausmachen und kennenlernen.'],
        ],
        'en' => [
            'h' => ['Your club. Your game.', 'Together on the pitch.'],
            'l' => 'Training, matches and a team that stays together after the final whistle.',
            't' => 'You win together. And you never lose alone.',
            's' => ['Children and youth|Enjoying movement from the start.', 'Teams|The right team for every age group.', 'Sport for all|Taking part is what counts.', 'Training times|When and where we meet.', 'Volunteering|Helping hands make matches possible.', 'Become a member|Arrange a trial session and get to know us.'],
        ],
    ],
    'foundation' => [
        'scenes' => ['leaves', 'layers', 'books', 'circle', 'arches', 'water'], 'palette' => 'tanne',
        'find' => 'stiftung gründen, förderung, spenden, trust',
        'de' => [
            'h' => ['Gutes, das weiterwirkt.', 'Wir fördern, was Zukunft hat.'],
            'l' => 'Wir unterstützen Vorhaben, die Menschen stärken und über den Tag hinaus Bestand haben.',
            't' => 'Wer Bäume pflanzt, denkt an andere.',
            's' => ['Förderung|Wofür wir uns einsetzen.', 'Antrag stellen|Voraussetzungen und Ablauf im Überblick.', 'Projekte|Was mit Unterstützung entstanden ist.', 'Bildung|Chancen eröffnen, früh und dauerhaft.', 'Zustiften|Gemeinsam mehr bewegen.', 'Transparenz|Wie wir mit Mitteln umgehen.'],
        ],
        'en' => [
            'h' => ['Good that carries on.', 'We support what has a future.'],
            'l' => 'We support projects that strengthen people and last beyond the day.',
            't' => 'Whoever plants trees is thinking of others.',
            's' => ['Funding|What we stand up for.', 'Apply|Requirements and procedure at a glance.', 'Projects|What has come about with support.', 'Education|Opening up chances, early and for good.', 'Contribute|Achieving more together.', 'Transparency|How we handle our funds.'],
        ],
    ],
    'church' => [
        'scenes' => ['arches', 'door', 'circle', 'books', 'stones', 'plant'], 'palette' => 'pflaume',
        'find' => 'kirche, pfarrei, kirchengemeinde, moschee, synagoge, church',
        'de' => [
            'h' => ['Eine offene Tür.', 'Hier ist Platz für alle.'],
            'l' => 'Gottesdienst, Gespräch und Gemeinschaft, für Menschen, die glauben, zweifeln oder einfach vorbeischauen.',
            't' => 'Man muss nichts mitbringen. Nur sich selbst.',
            's' => ['Gottesdienste|Zeit für Stille, Musik und gute Worte.', 'Taufe und Trauung|Wichtige Tage gemeinsam feiern.', 'Trauer|Begleitung, wenn jemand fehlt.', 'Kinder und Familien|Gemeinsam entdecken und feiern.', 'Musik|Mitsingen, mitspielen, zuhören.', 'Hilfe|Ein offenes Ohr und praktische Unterstützung.'],
        ],
        'en' => [
            'h' => ['An open door.', 'There is room for everyone here.'],
            'l' => 'Worship, conversation and community, for people who believe, who doubt or who are just looking in.',
            't' => 'You need bring nothing. Only yourself.',
            's' => ['Services|Time for silence, music and good words.', 'Baptisms and weddings|Celebrating important days together.', 'Bereavement|Company when someone is missing.', 'Children and families|Discovering and celebrating together.', 'Music|Sing along, play along, listen.', 'Help|An open ear and practical support.'],
        ],
    ],
    'fire-brigade' => [
        'scenes' => ['door', 'water', 'city', 'circle', 'copper', 'stairs'], 'palette' => 'rubin',
        'find' => 'freiwillige feuerwehr, rettungsdienst, thw, wasserwacht, volunteer fire brigade',
        'de' => [
            'h' => ['Wenn es darauf ankommt.', 'Nachbarn, die ausrücken.'],
            'l' => 'Wir üben, damit wir helfen können, und freuen uns über alle, die mitmachen möchten.',
            't' => 'Mut ist auch, Angst zu haben und trotzdem loszufahren.',
            's' => ['Einsätze|Löschen, retten, bergen, schützen.', 'Mitmachen|Ausbildung vom ersten Tag an.', 'Jugend|Technik, Teamgeist und Zeltlager.', 'Brandschutz|Tipps für Haus und Betrieb.', 'Fahrzeuge und Technik|Womit wir unterwegs sind.', 'Förderverein|Unterstützen ohne Uniform.'],
        ],
        'en' => [
            'h' => ['When it matters.', 'Neighbours who turn out.'],
            'l' => 'We train so that we can help, and we welcome everyone who would like to join.',
            't' => 'Courage is also being afraid and setting off anyway.',
            's' => ['Call-outs|Extinguishing, rescuing, protecting.', 'Join in|Training from the first day.', 'Youth|Technology, team spirit and camps.', 'Fire safety|Tips for home and business.', 'Vehicles and equipment|What we travel with.', 'Supporters|Helping without a uniform.'],
        ],
    ],
    'association' => [
        'scenes' => ['columns', 'circle', 'desk', 'facade', 'books', 'stairs'], 'palette' => 'marine',
        'find' => 'interessenverband, innung, gewerkschaft, berufsverband, trade association',
        'de' => [
            'h' => ['Gemeinsam mit einer Stimme.', 'Viele Mitglieder. Eine Richtung.'],
            'l' => 'Wir vertreten die Interessen unserer Mitglieder, vernetzen und informieren.',
            't' => 'Allein hat man recht. Zusammen wird man gehört.',
            's' => ['Mitgliedschaft|Vorteile und Beitritt.', 'Interessenvertretung|Themen, für die wir eintreten.', 'Beratung|Auskunft aus erster Hand.', 'Weiterbildung|Seminare für die Praxis.', 'Netzwerk|Begegnungen, die weiterführen.', 'Publikationen|Positionen und Hintergründe.'],
        ],
        'en' => [
            'h' => ['Together with one voice.', 'Many members. One direction.'],
            'l' => 'We represent our members\' interests, connect them and keep them informed.',
            't' => 'Alone you may be right. Together you are heard.',
            's' => ['Membership|Benefits and joining.', 'Advocacy|Issues we stand up for.', 'Advice|Information first hand.', 'Training|Seminars for everyday practice.', 'Network|Meetings that lead on.', 'Publications|Positions and background.'],
        ],
    ],
    'animal-welfare' => [
        'scenes' => ['bowl', 'leaves', 'door', 'plant', 'circle', 'bed'], 'palette' => 'tanne',
        'find' => 'tierheim, tierschutzverein, tiervermittlung, gnadenhof, animal rescue',
        'de' => [
            'h' => ['Jemand wartet auf Sie.', 'Ein Zuhause auf Zeit. Und dann für immer.'],
            'l' => 'Wir kümmern uns um Tiere, die niemanden mehr haben, und suchen Menschen, die bleiben.',
            't' => 'Wer ein Tier rettet, bekommt mehr zurück.',
            's' => ['Tiere kennenlernen|Wer gerade ein Zuhause sucht.', 'Vermittlung|Schritt für Schritt zusammenfinden.', 'Pflegestellen|Ein Platz für den Übergang.', 'Patenschaft|Helfen, auch ohne eigenes Tier.', 'Ehrenamt|Gassi gehen, putzen, streicheln.', 'Fundtiere|Was zu tun ist.'],
        ],
        'en' => [
            'h' => ['Someone is waiting for you.', 'A home for now. Then for ever.'],
            'l' => 'We care for animals who have nobody left and look for people who stay.',
            't' => 'Whoever rescues an animal gets more back.',
            's' => ['Meet the animals|Who is looking for a home.', 'Adoption|Finding each other step by step.', 'Foster homes|A place in between.', 'Sponsorship|Helping without an animal of your own.', 'Volunteering|Walking, cleaning, cuddling.', 'Found animals|What to do.'],
        ],
    ],
    'social-services' => [
        'scenes' => ['circle', 'door', 'coffee', 'room', 'plant', 'stones'], 'palette' => 'salbei',
        'find' => 'beratungsstelle, sozialverband, jugendhilfe, wohlfahrt, selbsthilfe, tafel, charity',
        'de' => [
            'h' => ['Sie müssen da nicht allein durch.', 'Hilfe, die zuhört.'],
            'l' => 'Wir beraten, begleiten und unterstützen Menschen in schwierigen Zeiten, vertraulich und ohne Vorurteil.',
            't' => 'Um Hilfe zu bitten ist kein Rückschritt.',
            's' => ['Beratung|Offen, vertraulich und verständlich.', 'Familie und Jugend|Unterstützung für Groß und Klein.', 'Alltagshilfe|Anträge, Termine, Wege.', 'Gruppen|Menschen treffen, die es kennen.', 'Ehrenamt|Zeit schenken.', 'Spenden|So wird aus Geld Hilfe.'],
        ],
        'en' => [
            'h' => ['You need not go through it alone.', 'Help that listens.'],
            'l' => 'We advise, accompany and support people in hard times, in confidence and without prejudice.',
            't' => 'Asking for help is not a step back.',
            's' => ['Advice|Open, confidential and clear.', 'Family and youth|Support for young and old.', 'Everyday help|Forms, appointments, errands.', 'Groups|Meeting people who know.', 'Volunteering|Giving time.', 'Donations|How money becomes help.'],
        ],
    ],
    'campaign' => [
        'scenes' => ['leaves', 'circle', 'city', 'ribbons', 'arches', 'door'], 'palette' => 'signal',
        'find' => 'partei, bürgerinitiative, kandidat, wahlkampf, umweltschutz, ngo, political party',
        'de' => [
            'h' => ['Es geht auch anders.', 'Mitreden. Mitmachen.'],
            'l' => 'Wir setzen uns für Dinge ein, die uns alle angehen, vor Ort und mit offenen Türen.',
            't' => 'Veränderung beginnt mit einem Gespräch am Gartenzaun.',
            's' => ['Unsere Themen|Wofür wir stehen und warum.', 'Aktionen|Wo Sie uns treffen.', 'Mitmachen|Für eine Stunde oder für länger.', 'Menschen|Wer dahintersteht.', 'Material|Zum Lesen, Teilen, Aushängen.', 'Unterstützen|Mit Zeit, Ideen oder Geld.'],
        ],
        'en' => [
            'h' => ['Another way is possible.', 'Speak up. Join in.'],
            'l' => 'We work for things that concern us all, locally and with open doors.',
            't' => 'Change begins with a chat over the garden fence.',
            's' => ['Our issues|What we stand for and why.', 'Action|Where to meet us.', 'Join in|For an hour or for longer.', 'People|Who is behind it.', 'Material|To read, share, put up.', 'Support|With time, ideas or money.'],
        ],
    ],
];
