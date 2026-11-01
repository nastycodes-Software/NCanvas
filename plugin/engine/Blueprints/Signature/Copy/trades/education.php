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
    'school' => [
        'scenes' => ['books', 'circle', 'swatches', 'pitch', 'desk', 'leaves'], 'palette' => null,
        'find' => 'grundschule, gymnasium, privatschule, internat',
        'de' => [
            'h' => ['Ein guter Ort zum Lernen.', 'Hier wachsen Fragen.'],
            'l' => 'Bei uns lernen Kinder und Jugendliche in einer Gemeinschaft, die sie ernst nimmt und fordert.',
            't' => 'Lernen gelingt, wo Neugier willkommen ist.',
            's' => ['Unterricht|Fachlich fundiert und nah am Leben.', 'Ganztag|Lernen, essen, spielen, Freunde treffen.', 'Projekte|Etwas gemeinsam zu Ende bringen.', 'Musik und Kunst|Raum für alles, was sich nicht ausrechnen lässt.', 'Sport|Bewegung gehört zu jedem Schultag.', 'Anmeldung|So lernen wir uns kennen.'],
        ],
        'en' => [
            'h' => ['A good place to learn.', 'Where questions grow.'],
            'l' => 'Here children and young people learn in a community that takes them seriously and challenges them.',
            't' => 'Learning succeeds where curiosity is welcome.',
            's' => ['Lessons|Sound in substance and close to life.', 'All-day school|Learn, eat, play, meet friends.', 'Projects|Finishing something together.', 'Music and art|Room for everything you cannot calculate.', 'Sport|Movement belongs to every school day.', 'Admission|How we get to know each other.'],
        ],
    ],
    'training' => [
        'scenes' => ['circle', 'books', 'desk', 'laptop', 'coffee', 'stairs'], 'palette' => null,
        'find' => 'seminare, workshops, trainer, fortbildung, kurse',
        'de' => [
            'h' => ['Wissen, das man morgen nutzt.', 'Weiterkommen beginnt hier.'],
            'l' => 'Praxisnahe Seminare und Kurse für Menschen, die im Beruf den nächsten Schritt machen möchten.',
            't' => 'Gelernt ist, was am nächsten Tag funktioniert.',
            's' => ['Seminare|Kompakte Tage zu klaren Themen.', 'Lehrgänge|Schritt für Schritt bis zum Abschluss.', 'Inhouse-Schulungen|Wir kommen zu Ihrem Team.', 'Online-Kurse|Lernen, wann es passt.', 'Beratung|Der passende Kurs für Ihr Ziel.', 'Unterlagen|Material, das man später noch aufschlägt.'],
        ],
        'en' => [
            'h' => ['Knowledge you can use tomorrow.', 'Moving on starts here.'],
            'l' => 'Practical seminars and courses for people who want to take the next step at work.',
            't' => 'You have learned it when it works the next day.',
            's' => ['Seminars|Compact days on clear topics.', 'Courses|Step by step to the certificate.', 'In-house training|We come to your team.', 'Online courses|Learn when it suits you.', 'Advice|The right course for your goal.', 'Materials|Notes you will still open later.'],
        ],
    ],
    'tutoring' => [
        'scenes' => ['desk', 'books', 'laptop', 'plant', 'circle', 'coffee'], 'palette' => null,
        'find' => 'nachhilfelehrer, lernhilfe, hausaufgabenbetreuung, tutor',
        'de' => [
            'h' => ['Verstehen macht den Unterschied.', 'Lernen, bis es klick macht.'],
            'l' => 'Wir erklären so lange anders, bis es sitzt, in Ruhe und mit Blick auf das, was schon klappt.',
            't' => 'Niemand ist schlecht in Mathe. Manchmal fehlt nur eine gute Erklärung.',
            's' => ['Mathematik|Vom Bruchrechnen bis zum Abitur.', 'Sprachen|Deutsch, Englisch und mehr, sicher in Wort und Schrift.', 'Prüfungsvorbereitung|Mit Plan und ohne Panik.', 'Hausaufgaben|Begleitung für den Schulalltag.', 'Einzelunterricht|Volle Aufmerksamkeit für ein Kind.', 'Lernen lernen|Methoden, die lange helfen.'],
        ],
        'en' => [
            'h' => ['Understanding makes the difference.', 'Learning until it clicks.'],
            'l' => 'We keep explaining it differently until it sticks, calmly and with an eye on what already works.',
            't' => 'Nobody is bad at maths. Sometimes a good explanation is all that is missing.',
            's' => ['Mathematics|From fractions to final exams.', 'Languages|Confident in speech and in writing.', 'Exam preparation|With a plan and without panic.', 'Homework|Support for everyday school life.', 'One-to-one lessons|Full attention for one child.', 'Learning to learn|Methods that help for a long time.'],
        ],
    ],
    'daycare' => [
        'scenes' => ['spheres', 'swatches', 'circle', 'leaves', 'books', 'plant'], 'palette' => 'himmel',
        'find' => 'kindergarten, krippe, tagesmutter, kita, kindergarten',
        'de' => [
            'h' => ['Hier darf Kindheit dauern.', 'Klein sein. Groß werden.'],
            'l' => 'Ein Ort zum Spielen, Entdecken und Ausruhen, mit Menschen, die Zeit haben und genau hinsehen.',
            't' => 'Kinder brauchen keinen Stundenplan, um etwas zu lernen.',
            's' => ['Eingewöhnung|In kleinen Schritten und in Ruhe.', 'Tagesablauf|Feste Zeiten und viel Freiraum dazwischen.', 'Draußen sein|Jeden Tag, bei fast jedem Wetter.', 'Essen|Frisch gekocht und gemeinsam gegessen.', 'Spielen und Gestalten|Material zum Bauen, Malen und Verkleiden.', 'Austausch mit Eltern|Offen, regelmäßig und persönlich.'],
        ],
        'en' => [
            'h' => ['Childhood takes its time here.', 'Being little. Growing up.'],
            'l' => 'A place to play, discover and rest, with people who have time and look closely.',
            't' => 'Children need no timetable to learn something.',
            's' => ['Settling in|In small steps and without hurry.', 'The day|Fixed times with plenty of freedom in between.', 'Being outdoors|Every day, in almost any weather.', 'Meals|Freshly cooked and eaten together.', 'Playing and making|Things to build, paint and dress up with.', 'Talking with parents|Open, regular and personal.'],
        ],
    ],
    'driving-school' => [
        'scenes' => ['circle', 'bridge', 'city', 'door', 'books', 'arches'], 'palette' => 'signal',
        'find' => 'führerschein, fahrlehrer, motorradführerschein, driving lessons',
        'de' => [
            'h' => ['Freie Fahrt voraus.', 'Vom Beifahrersitz ans Steuer.'],
            'l' => 'Wir bringen Ihnen das Fahren in Ruhe bei, bis Sie sich sicher fühlen und nicht nur bestehen.',
            't' => 'Jeder gute Fahrer hat einmal den Motor abgewürgt.',
            's' => ['Auto|Theorie und Praxis im eigenen Tempo.', 'Motorrad|Sicher auf zwei Rädern.', 'Begleitetes Fahren|Früh anfangen, gemeinsam üben.', 'Auffrischung|Nach langer Pause wieder losfahren.', 'Theorie|Verständlich, mit Platz für Fragen.', 'Anhänger|Ziehen, rangieren, rückwärts.'],
        ],
        'en' => [
            'h' => ['Open road ahead.', 'From passenger to driver.'],
            'l' => 'We teach you to drive calmly until you feel safe, not only until you pass.',
            't' => 'Every good driver once stalled the engine.',
            's' => ['Car|Theory and practice at your own pace.', 'Motorcycle|Safe on two wheels.', 'Accompanied driving|Starting early, practising together.', 'Refresher|Driving again after a long break.', 'Theory|Clear, with room for questions.', 'Trailer|Towing, manoeuvring, reversing.'],
        ],
    ],
    'music-school' => [
        'scenes' => ['ribbons', 'books', 'folds', 'lamps', 'circle', 'room'], 'palette' => 'pflaume',
        'find' => 'klavierunterricht, gitarrenunterricht, gesangsunterricht, musiklehrer, piano lessons',
        'de' => [
            'h' => ['Spielen Sie weiter.', 'Der erste Ton ist der schwerste.'],
            'l' => 'Unterricht für Instrument und Stimme, für Kinder und Erwachsene, vom ersten Ton bis zur Bühne.',
            't' => 'Üben klingt manchmal schief. Das gehört so.',
            's' => ['Klavier und Tasten|Klassik, Pop und eigene Ideen.', 'Gitarre und Saiten|Vom Akkord zum Lied.', 'Gesang|Die eigene Stimme entdecken.', 'Schlagzeug|Im Takt und mit Kraft.', 'Früherziehung|Singen, klatschen, tanzen.', 'Ensemble|Zusammen klingt es anders.'],
        ],
        'en' => [
            'h' => ['Keep playing.', 'The first note is the hardest.'],
            'l' => 'Lessons for instrument and voice, for children and adults, from the first note to the stage.',
            't' => 'Practice sometimes sounds crooked. It should.',
            's' => ['Piano and keys|Classical, pop and your own ideas.', 'Guitar and strings|From chord to song.', 'Singing|Discovering your own voice.', 'Drums|In time and with power.', 'Early years|Singing, clapping, dancing.', 'Ensemble|Together it sounds different.'],
        ],
    ],
    'language-school' => [
        'scenes' => ['circle', 'books', 'desk', 'coffee', 'door', 'city'], 'palette' => 'azur',
        'find' => 'sprachkurs, deutschkurs, englischkurs, integrationskurs, language course',
        'de' => [
            'h' => ['Sagen, was man meint.', 'Eine Sprache mehr.'],
            'l' => 'Kurse in kleinen Gruppen oder einzeln, in denen vom ersten Tag an gesprochen wird.',
            't' => 'Fehler sind der Beweis, dass jemand spricht.',
            's' => ['Gruppenkurse|Gemeinsam lernen, viel reden.', 'Einzelunterricht|Ihre Ziele, Ihr Tempo.', 'Prüfungsvorbereitung|Gut vorbereitet statt nervös.', 'Firmenkurse|Sprache für den Berufsalltag.', 'Kinder und Jugendliche|Spielerisch und mit Neugier.', 'Einstufung|Wir finden den passenden Kurs.'],
        ],
        'en' => [
            'h' => ['Say what you mean.', 'One more language.'],
            'l' => 'Courses in small groups or one to one, with speaking from the first day.',
            't' => 'Mistakes are proof that someone is talking.',
            's' => ['Group courses|Learning together, talking a lot.', 'One-to-one|Your goals, your pace.', 'Exam preparation|Well prepared instead of nervous.', 'Company courses|Language for working life.', 'Children and teens|Playful and curious.', 'Placement|We find the right course.'],
        ],
    ],
    'academy' => [
        'scenes' => ['columns', 'books', 'arches', 'circle', 'laptop', 'stairs'], 'palette' => 'marine',
        'find' => 'universität, hochschule, fachschule, studium, college',
        'de' => [
            'h' => ['Wissen, das weiterträgt.', 'Fragen erwünscht.'],
            'l' => 'Hier wird gelehrt, geforscht und diskutiert, mit Blick auf das, was danach kommt.',
            't' => 'Man lernt nicht aus. Man fängt nur immer wieder an.',
            's' => ['Studiengänge|Inhalte, Aufbau und Abschluss.', 'Weiterbildung|Neben dem Beruf lernen.', 'Bewerbung|Schritte und Unterlagen im Überblick.', 'Campus|Orte zum Lernen und Treffen.', 'Forschung|Woran gerade gearbeitet wird.', 'Beratung|Persönlich vor und während des Studiums.'],
        ],
        'en' => [
            'h' => ['Knowledge that carries on.', 'Questions welcome.'],
            'l' => 'Here we teach, research and discuss, with an eye on what comes next.',
            't' => 'You never finish learning. You only start again.',
            's' => ['Programmes|Content, structure and degree.', 'Further education|Learning alongside work.', 'Application|Steps and documents at a glance.', 'Campus|Places to learn and meet.', 'Research|What is being worked on now.', 'Advice|Personal, before and during your studies.'],
        ],
    ],
    'creative-school' => [
        'scenes' => ['easel', 'swatches', 'spheres', 'folds', 'timber', 'shelf'], 'palette' => 'ton',
        'find' => 'töpferkurs, malkurs, nähkurs, kunstschule, keramikwerkstatt, pottery class',
        'de' => [
            'h' => ['Mit den Händen denken.', 'Heute machen Sie etwas.'],
            'l' => 'Kurse zum Malen, Töpfern, Nähen und Bauen, für Anfänger und alle, die wieder anfangen.',
            't' => 'Es muss nicht perfekt werden. Es soll Ihres werden.',
            's' => ['Malen und Zeichnen|Sehen lernen, Striche wagen.', 'Keramik|Drehen, formen, glasieren.', 'Textil|Nähen, weben, drucken.', 'Holz|Vom Brett zum Lieblingsstück.', 'Kinder|Farbe an den Fingern erlaubt.', 'Gruppen|Geburtstage und Teamtage.'],
        ],
        'en' => [
            'h' => ['Thinking with your hands.', 'Today you make something.'],
            'l' => 'Classes in painting, pottery, sewing and building, for beginners and those starting again.',
            't' => 'It need not be perfect. It should be yours.',
            's' => ['Painting and drawing|Learning to see, daring to draw.', 'Ceramics|Throwing, shaping, glazing.', 'Textiles|Sewing, weaving, printing.', 'Wood|From board to favourite piece.', 'Children|Paint on fingers allowed.', 'Groups|Birthdays and team days.'],
        ],
    ],
];
