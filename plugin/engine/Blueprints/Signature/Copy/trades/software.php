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
    'saas' => [
        'scenes' => ['laptop', 'phone', 'ribbons', 'spheres', 'servers', 'layers'], 'palette' => null,
        'find' => 'software, cloud software, plattform, startup',
        'de' => [
            'h' => ['Weniger klicken. Mehr schaffen.', 'Software, die mitdenkt.'],
            'l' => 'Ein Werkzeug, das Ihre Arbeit an einem Ort zusammenführt, schnell zu lernen und angenehm zu benutzen.',
            't' => 'Gute Software verschwindet hinter der Arbeit, die sie leichter macht.',
            's' => ['Alles an einem Ort|Aufgaben, Daten und Absprachen, die zusammengehören.', 'Automatische Abläufe|Wiederkehrendes erledigt sich im Hintergrund.', 'Auswertungen|Sehen, was läuft, ohne Tabellen zu bauen.', 'Zusammenarbeit|Gemeinsam arbeiten, ohne sich zu überschreiben.', 'Schnittstellen|Verbindet sich mit den Werkzeugen, die Sie schon nutzen.', 'Rechte und Rollen|Jeder sieht genau das, was er braucht.'],
        ],
        'en' => [
            'h' => ['Fewer clicks. More done.', 'Software that thinks along.'],
            'l' => 'One tool that brings your work together in one place, quick to learn and pleasant to use.',
            't' => 'Good software disappears behind the work it makes easier.',
            's' => ['Everything in one place|Tasks, data and agreements that belong together.', 'Automatic workflows|Repetitive work gets done in the background.', 'Reports|See how things are going without building spreadsheets.', 'Working together|Side by side, without overwriting each other.', 'Integrations|Connects to the tools you already use.', 'Roles and permissions|Everyone sees exactly what they need.'],
        ],
    ],
    'it-services' => [
        'scenes' => ['servers', 'cables', 'laptop', 'ribbons', 'phone', 'desk'], 'palette' => null,
        'find' => 'systemhaus, it support, administrator, it firma',
        'de' => [
            'h' => ['IT, um die Sie sich nicht kümmern.', 'Alles läuft. Den ganzen Tag.'],
            'l' => 'Wir betreuen Arbeitsplätze, Server und Netzwerke, damit Ihr Team ungestört arbeiten kann.',
            't' => 'Am besten arbeitet IT, wenn niemand nach ihr fragt.',
            's' => ['Betreuung|Feste Ansprechpartner für Ihr Team.', 'Netzwerke|Stabile Verbindungen im ganzen Haus.', 'Datensicherung|Geprüfte Sicherungen, die sich zurückspielen lassen.', 'Sicherheit|Schutz für Geräte, Konten und E-Mail.', 'Cloud und Microsoft 365|Eingerichtet, verwaltet und erklärt.', 'Arbeitsplätze|Neue Geräte, fertig eingerichtet auf dem Tisch.'],
        ],
        'en' => [
            'h' => ['IT you need not worry about.', 'Everything runs. All day long.'],
            'l' => 'We look after workplaces, servers and networks so your team can get on with its work.',
            't' => 'IT works best when nobody asks about it.',
            's' => ['Support|Familiar contacts for your team.', 'Networks|Stable connections throughout the building.', 'Backups|Tested copies that can really be restored.', 'Security|Protection for devices, accounts and e-mail.', 'Cloud and Microsoft 365|Set up, managed and explained.', 'Workplaces|New devices, ready to use on the desk.'],
        ],
    ],
    'development' => [
        'scenes' => ['laptop', 'ribbons', 'phone', 'cables', 'servers', 'spheres'], 'palette' => null,
        'find' => 'programmierer, softwarehaus, individualsoftware, developer',
        'de' => [
            'h' => ['Wir bauen Ihre Software.', 'Aus Ideen wird Code, der hält.'],
            'l' => 'Wir entwickeln Anwendungen, die genau das tun, was Sie brauchen, in kurzen Schritten und mit offenem Blick auf den Stand.',
            't' => 'Einfach zu benutzen ist das Ergebnis von schwer gearbeitet.',
            's' => ['Webanwendungen|Werkzeuge, die überall im Browser laufen.', 'Schnittstellen|Systeme verbinden, die bisher nicht miteinander reden.', 'Modernisierung|Gewachsene Software Schritt für Schritt erneuern.', 'Prototypen|Früh ausprobieren, bevor viel gebaut wird.', 'Betrieb|Überwachung, Updates und Weiterentwicklung.', 'Beratung|Technische Entscheidungen verständlich gemacht.'],
        ],
        'en' => [
            'h' => ['We build your software.', 'Ideas become code that lasts.'],
            'l' => 'We develop applications that do exactly what you need, in short steps and with an open view of progress.',
            't' => 'Easy to use is the result of hard work.',
            's' => ['Web applications|Tools that run anywhere in the browser.', 'Interfaces|Connecting systems that have never talked before.', 'Modernisation|Renewing grown software step by step.', 'Prototypes|Try early, before much is built.', 'Operations|Monitoring, updates and further development.', 'Advice|Technical decisions made understandable.'],
        ],
    ],
    'app' => [
        'scenes' => ['phone', 'spheres', 'laptop', 'ribbons', 'layers', 'swatches'], 'palette' => null,
        'find' => 'app entwicklung, mobile app, ios, android',
        'de' => [
            'h' => ['Eine App, die man behält.', 'Apps, die gern geöffnet werden.'],
            'l' => 'Wir gestalten und entwickeln Apps für iOS und Android, von der ersten Skizze bis in den Store.',
            't' => 'Die beste App ist die, die auf dem ersten Bildschirm bleibt.',
            's' => ['Konzept|Welche Aufgabe soll die App wirklich lösen?', 'Gestaltung|Oberflächen, die man ohne Anleitung versteht.', 'iOS und Android|Schnell, flüssig und passend zur Plattform.', 'Anbindung|Server, Konten und Zahlungen im Hintergrund.', 'Veröffentlichung|Begleitung durch Prüfung und Store.', 'Weiterentwicklung|Verbessern anhand dessen, was genutzt wird.'],
        ],
        'en' => [
            'h' => ['An app worth keeping.', 'Apps people like to open.'],
            'l' => 'We design and develop apps for iOS and Android, from the first sketch to the store.',
            't' => 'The best app is the one that stays on the first screen.',
            's' => ['Concept|Which task should the app really solve?', 'Design|Screens you understand without instructions.', 'iOS and Android|Fast, fluid and at home on the platform.', 'Back end|Servers, accounts and payments behind the scenes.', 'Release|Guidance through review and store.', 'Further development|Improving what people actually use.'],
        ],
    ],
    'cybersecurity' => [
        'scenes' => ['servers', 'door', 'layers', 'cables', 'columns', 'laptop'], 'palette' => 'nacht',
        'find' => 'cybersecurity, pentest, informationssicherheit, it security, penetration test',
        'de' => [
            'h' => ['Ruhig schlafen. Trotz Internet.', 'Wir finden die Lücke zuerst.'],
            'l' => 'Wir prüfen Systeme, schließen Schwachstellen und bereiten Teams auf den Tag vor, an dem etwas passiert.',
            't' => 'Sicherheit ist kein Zustand. Sie ist eine Gewohnheit.',
            's' => ['Sicherheitsprüfung|Ein ehrlicher Blick von außen und innen.', 'Penetrationstests|Angriffe, bevor es andere tun.', 'Schutzkonzepte|Technik, Regeln und Zuständigkeiten.', 'Überwachung|Auffälligkeiten früh bemerken.', 'Schulungen|Menschen erkennen, was Filter übersehen.', 'Notfallpläne|Wissen, wer was tut.'],
        ],
        'en' => [
            'h' => ['Sleep soundly. Despite the internet.', 'We find the gap first.'],
            'l' => 'We test systems, close weaknesses and prepare teams for the day something happens.',
            't' => 'Security is not a state. It is a habit.',
            's' => ['Security review|An honest look from outside and inside.', 'Penetration tests|Attacks before others try.', 'Protection concepts|Technology, rules and responsibilities.', 'Monitoring|Noticing anomalies early.', 'Training|People spot what filters miss.', 'Emergency plans|Knowing who does what.'],
        ],
    ],
    'ai-data' => [
        'scenes' => ['ribbons', 'layers', 'servers', 'spheres', 'laptop', 'robot'], 'palette' => 'flieder',
        'find' => 'künstliche intelligenz, data science, machine learning, business intelligence, automatisierung, artificial intelligence',
        'de' => [
            'h' => ['Daten, die Antworten geben.', 'Künstliche Intelligenz mit klarem Auftrag.'],
            'l' => 'Wir finden heraus, wo Daten und KI wirklich helfen, und bauen Lösungen, die im Alltag bestehen.',
            't' => 'Die klügste Frage kommt immer noch von Menschen.',
            's' => ['Einsatzanalyse|Wo es sich lohnt und wo nicht.', 'Datenaufbereitung|Ordnung vor Intelligenz.', 'Auswertungen|Zahlen, die sich selbst erklären.', 'KI-Assistenten|Routine abgeben, Kontrolle behalten.', 'Vorhersagen|Planen mit mehr Gewissheit.', 'Schulung|Verstehen, was im Hintergrund passiert.'],
        ],
        'en' => [
            'h' => ['Data that gives answers.', 'Artificial intelligence with a clear job.'],
            'l' => 'We find out where data and AI really help and build solutions that hold up day to day.',
            't' => 'The smartest question still comes from people.',
            's' => ['Use cases|Where it pays and where it does not.', 'Data preparation|Order before intelligence.', 'Dashboards|Figures that explain themselves.', 'AI assistants|Hand over routine, keep control.', 'Forecasts|Planning with more certainty.', 'Training|Understanding what happens behind the scenes.'],
        ],
    ],
    'hosting' => [
        'scenes' => ['servers', 'cables', 'layers', 'city', 'ribbons', 'laptop'], 'palette' => 'azur',
        'find' => 'webhosting, cloud anbieter, rechenzentrum, domain, managed services, data centre',
        'de' => [
            'h' => ['Läuft.', 'Ein Zuhause für Ihre Daten.'],
            'l' => 'Wir betreiben Server, Websites und Anwendungen, damit Sie sich um Ihre eigentliche Arbeit kümmern können.',
            't' => 'Den besten Betrieb bemerkt niemand.',
            's' => ['Webhosting|Schnell, gepflegt und persönlich betreut.', 'Server|Eigene Umgebungen nach Bedarf.', 'Cloud|Wächst mit und schrumpft auch wieder.', 'Sicherungen|Regelmäßig erstellt und getestet.', 'Domains und E-Mail|Alles an einem Ort.', 'Umzug|Wir ziehen Ihre Daten zu uns um.'],
        ],
        'en' => [
            'h' => ['It runs.', 'A home for your data.'],
            'l' => 'We run servers, websites and applications so that you can get on with your actual work.',
            't' => 'Nobody notices the best operations.',
            's' => ['Web hosting|Fast, maintained and personal.', 'Servers|Your own environments as needed.', 'Cloud|Grows with you and shrinks again.', 'Backups|Made regularly and tested.', 'Domains and e-mail|Everything in one place.', 'Migration|We move your data to us.'],
        ],
    ],
    'games' => [
        'scenes' => ['spheres', 'swatches', 'phone', 'ribbons', 'robot', 'city'], 'palette' => 'flieder',
        'find' => 'game studio, videospiele, indie games, gamedev, video games',
        'de' => [
            'h' => ['Welten zum Hineingehen.', 'Noch eine Runde.'],
            'l' => 'Wir entwickeln Spiele mit eigener Handschrift, von der ersten Skizze bis zum fertigen Release.',
            't' => 'Spielen ist die älteste Art zu lernen.',
            's' => ['Unsere Spiele|Was wir gebaut haben und bauen.', 'Auftragsentwicklung|Ihr Spiel, unsere Erfahrung.', 'Prototypen|Schnell wissen, ob es Spaß macht.', 'Grafik und Animation|Figuren, Orte, Bewegung.', 'Sound|Musik und Geräusche, die tragen.', 'Portierung|Auf andere Geräte gebracht.'],
        ],
        'en' => [
            'h' => ['Worlds to step into.', 'One more round.'],
            'l' => 'We develop games with a signature of their own, from the first sketch to the finished release.',
            't' => 'Play is the oldest way to learn.',
            's' => ['Our games|What we have built and are building.', 'Work for hire|Your game, our experience.', 'Prototypes|Soon knowing whether it is fun.', 'Art and animation|Characters, places, movement.', 'Sound|Music and effects that carry.', 'Porting|Brought to other devices.'],
        ],
    ],
    'computer-repair' => [
        'scenes' => ['laptop', 'phone', 'cables', 'servers', 'shelf', 'desk'], 'palette' => 'petrol',
        'find' => 'pc reparatur, laptop reparatur, computerladen, handy reparatur, datenrettung, phone repair',
        'de' => [
            'h' => ['Geht nicht? Geht wieder.', 'Hilfe, die Klartext spricht.'],
            'l' => 'Wir reparieren Computer, Notebooks und Telefone und erklären verständlich, was los war.',
            't' => 'Haben Sie es schon aus- und wieder eingeschaltet? Wir fragen nur.',
            's' => ['Reparatur|Bildschirm, Akku, Tastatur und mehr.', 'Datenrettung|Wir versuchen, was möglich ist.', 'Aufrüsten|Alte Geräte wieder schnell machen.', 'Einrichtung|Neues Gerät, fertig zum Loslegen.', 'Heimnetz|WLAN in jedem Zimmer.', 'Betreuung für Betriebe|Eine Nummer für alle Fälle.'],
        ],
        'en' => [
            'h' => ['Not working? Working again.', 'Help in plain words.'],
            'l' => 'We repair computers, laptops and phones and explain clearly what was wrong.',
            't' => 'Have you tried turning it off and on again? Just asking.',
            's' => ['Repairs|Screen, battery, keyboard and more.', 'Data recovery|We try what is possible.', 'Upgrades|Making old devices fast again.', 'Setup|A new device, ready to go.', 'Home network|Wi-Fi in every room.', 'Business support|One number for every case.'],
        ],
    ],
];
