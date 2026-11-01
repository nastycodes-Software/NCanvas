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
    'building-services' => [
        'scenes' => ['copper', 'facade', 'lamps', 'cables', 'water', 'stairs'], 'palette' => null,
        'find' => 'tga, haustechnik, technische gebäudeausrüstung, mep',
        'de' => [
            'h' => ['Gebäudetechnik, die man nicht bemerkt.', 'Räume, die sich richtig anfühlen.'],
            'l' => 'Wir planen Heizung, Lüftung, Sanitär und Elektro als ein System, das leise arbeitet und wenig verbraucht.',
            't' => 'Gute Gebäudetechnik erkennt man daran, dass niemand über sie spricht.',
            's' => ['Wärmeversorgung|Heizsysteme, die zum Gebäude und zu seiner Nutzung passen.', 'Lüftung und Klima|Frische Luft und angenehme Temperaturen, ohne Zug und ohne Lärm.', 'Sanitärplanung|Trinkwasser und Abwasser, hygienisch und wartungsfreundlich geplant.', 'Elektroplanung|Stromversorgung, Licht und Netzwerke aus einem Plan.', 'Gebäudeautomation|Regelung, die mitdenkt und den Betrieb einfach hält.', 'Bauüberwachung|Wir sind vor Ort, bis alles so läuft wie gezeichnet.'],
        ],
        'en' => [
            'h' => ['Building services you never notice.', 'Rooms that simply feel right.'],
            'l' => 'We plan heating, ventilation, plumbing and electrics as one system that runs quietly and uses little.',
            't' => 'You can tell good building services by the fact that nobody talks about them.',
            's' => ['Heating|Systems that suit the building and the way it is used.', 'Ventilation and cooling|Fresh air and pleasant temperatures, without draughts or noise.', 'Plumbing design|Drinking water and drainage, hygienic and easy to maintain.', 'Electrical design|Power, lighting and networks from a single plan.', 'Building automation|Controls that think ahead and keep things simple.', 'Site supervision|We stay on site until everything runs the way it was drawn.'],
        ],
    ],
    'structural' => [
        'scenes' => ['beams', 'bridge', 'timber', 'facade', 'arches', 'stairs'], 'palette' => null,
        'find' => 'statiker, statik, tragwerksplaner, bauingenieur, structural engineer',
        'de' => [
            'h' => ['Tragwerke mit klarer Haltung.', 'Was trägt, darf schön sein.'],
            'l' => 'Wir entwickeln Tragwerke, die Entwürfe möglich machen: sicher berechnet, sparsam im Material, sauber im Detail.',
            't' => 'Ein gutes Tragwerk ist die Ruhe hinter dem Entwurf.',
            's' => ['Tragwerksplanung|Statik für Neubau, Umbau und Aufstockung in allen Leistungsphasen.', 'Bauen im Bestand|Wir lesen alte Konstruktionen und finden heraus, was sie können.', 'Holzbau|Leichte, präzise Tragwerke aus einem nachwachsenden Material.', 'Stahl und Beton|Große Spannweiten und schlanke Querschnitte, wirtschaftlich gelöst.', 'Prüfung und Gutachten|Nachvollziehbare Bewertungen von Schäden und Reserven.', 'Ausführungsplanung|Pläne, mit denen auf der Baustelle gern gearbeitet wird.'],
        ],
        'en' => [
            'h' => ['Structures with a clear stance.', 'What carries can be beautiful.'],
            'l' => 'We develop structures that make designs possible: safely calculated, sparing with material, clean in the detail.',
            't' => 'A good structure is the calm behind the design.',
            's' => ['Structural design|Calculations for new builds, conversions and extensions, at every stage.', 'Existing buildings|We read old constructions and find out what they can do.', 'Timber|Light, precise structures from a material that grows back.', 'Steel and concrete|Long spans and slender sections, solved economically.', 'Surveys and reports|Clear assessments of damage and reserves.', 'Construction drawings|Plans people on site enjoy working with.'],
        ],
    ],
    'civil' => [
        'scenes' => ['bridge', 'city', 'layers', 'beams', 'water', 'stairs'], 'palette' => null,
        'find' => 'verkehrsplanung, brückenbau, kanalbau, civil engineer',
        'de' => [
            'h' => ['Wege, Brücken, Leitungen. Durchdacht.', 'Infrastruktur, auf die Verlass ist.'],
            'l' => 'Wir planen und begleiten Bauwerke, die täglich gebraucht werden, von der ersten Vermessung bis zur Abnahme.',
            't' => 'Infrastruktur ist dann gelungen, wenn sie einfach da ist.',
            's' => ['Verkehrsanlagen|Straßen, Wege und Plätze, die sicher und gut nutzbar sind.', 'Brücken und Bauwerke|Neubau, Prüfung und Instandsetzung von Ingenieurbauwerken.', 'Wasser und Abwasser|Kanäle, Leitungen und Regenrückhaltung für den Bestand von morgen.', 'Erschließung|Neue Gebiete, vom Bebauungsplan bis zum Hausanschluss.', 'Ausschreibung|Klare Unterlagen, damit Angebote vergleichbar sind.', 'Bauleitung|Termine, Kosten und Qualität im Blick, jeden Tag vor Ort.'],
        ],
        'en' => [
            'h' => ['Roads, bridges, pipes. Thought through.', 'Infrastructure you can rely on.'],
            'l' => 'We plan and supervise structures that are needed every day, from the first survey to final acceptance.',
            't' => 'Infrastructure has succeeded when it is simply there.',
            's' => ['Roads and paths|Streets, paths and squares that are safe and good to use.', 'Bridges and structures|New builds, inspection and repair.', 'Water and drainage|Sewers, pipes and storm water storage, planned for tomorrow.', 'Site development|New areas, from the first plan to the house connection.', 'Tendering|Clear documents that make offers comparable.', 'Site management|Dates, costs and quality in view, on site every day.'],
        ],
    ],
    'electrical' => [
        'scenes' => ['cables', 'lamps', 'servers', 'solar', 'facade', 'ribbons'], 'palette' => null,
        'find' => 'elektroplanung, elektroingenieur, electrical engineer',
        'de' => [
            'h' => ['Energie, die ihren Weg kennt.', 'Elektroplanung mit System.'],
            'l' => 'Wir planen Stromversorgung, Licht und Datentechnik für Gebäude und Anlagen, übersichtlich und erweiterbar.',
            't' => 'Hinter jedem einfachen Schalter steckt ein guter Plan.',
            's' => ['Stromversorgung|Von der Einspeisung bis zur letzten Steckdose schlüssig geplant.', 'Lichtplanung|Licht, das Räume zeigt und Arbeit leichter macht.', 'Datennetze|Strukturierte Verkabelung mit Reserven für später.', 'Sicherheitstechnik|Brandmeldung, Zutritt und Notstrom aus einer Hand.', 'Ladeinfrastruktur|Laden für Fahrzeuge, abgestimmt auf den Anschluss.', 'Anlagendokumentation|Unterlagen, mit denen auch andere weiterarbeiten können.'],
        ],
        'en' => [
            'h' => ['Energy that knows its way.', 'Electrical design with a system.'],
            'l' => 'We plan power, lighting and data for buildings and plants, clearly laid out and ready to grow.',
            't' => 'Behind every simple switch there is a good plan.',
            's' => ['Power supply|Planned consistently from the feed to the last socket.', 'Lighting design|Light that shows rooms and makes work easier.', 'Data networks|Structured cabling with room for later.', 'Safety systems|Fire alarms, access and emergency power together.', 'Charging points|Charging for vehicles, matched to your connection.', 'Documentation|Records that others can work with too.'],
        ],
    ],
    'mechanical' => [
        'scenes' => ['gears', 'robot', 'lens', 'copper', 'spheres', 'ribbons'], 'palette' => null,
        'find' => 'konstruktionsbüro, anlagenbau, cad, sondermaschinen',
        'de' => [
            'h' => ['Von der Skizze zur laufenden Maschine.', 'Konstruktion, die sich bewegt.'],
            'l' => 'Wir entwickeln Bauteile, Baugruppen und Anlagen, die sich fertigen lassen und im Betrieb überzeugen.',
            't' => 'Eine gute Konstruktion löst das Problem mit einem Teil weniger.',
            's' => ['Produktentwicklung|Aus Anforderungen werden Konzepte, aus Konzepten Baugruppen.', '3D-Konstruktion|Vollständige Modelle und Zeichnungen für die Fertigung.', 'Berechnung und Simulation|Belastung, Verformung und Lebensdauer, bevor Material fließt.', 'Prototypen|Schnell zum ersten Muster, um früh zu lernen.', 'Sondermaschinen|Anlagen für Aufgaben, für die es nichts von der Stange gibt.', 'Technische Dokumentation|Anleitungen und Unterlagen, die verstanden werden.'],
        ],
        'en' => [
            'h' => ['From sketch to running machine.', 'Engineering that moves.'],
            'l' => 'We develop parts, assemblies and machines that can be made well and prove themselves in use.',
            't' => 'Good engineering solves the problem with one part fewer.',
            's' => ['Product development|Requirements become concepts, concepts become assemblies.', '3D design|Complete models and drawings for production.', 'Calculation and simulation|Load, deformation and service life, before any material is used.', 'Prototypes|Quickly to the first sample, to learn early.', 'Special machines|For tasks that nothing off the shelf can do.', 'Technical documentation|Manuals and records that people understand.'],
        ],
    ],
    'surveying' => [
        'scenes' => ['layers', 'city', 'house', 'bridge', 'desk', 'lens'], 'palette' => 'petrol',
        'find' => 'vermessungsbüro, geometer, lageplan, land surveyor',
        'de' => [
            'h' => ['Jeder Punkt an seinem Platz.', 'Genau wissen, wo man steht.'],
            'l' => 'Wir vermessen Grundstücke, Gebäude und Baustellen und liefern Daten, mit denen sich sofort arbeiten lässt.',
            't' => 'Auf einen Zentimeter kommt es öfter an, als man denkt.',
            's' => ['Katastervermessung|Grenzen feststellen, teilen und amtlich dokumentieren.', 'Lageplan|Amtliche Pläne für den Bauantrag, vollständig und lesbar.', 'Absteckung|Der Entwurf kommt an die richtige Stelle im Gelände.', '3D-Laserscanning|Bestandsgebäude als genaues digitales Modell.', 'Bauwerksüberwachung|Setzungen und Bewegungen früh erkennen.', 'Drohnenvermessung|Große Flächen und Dächer schnell und sicher erfasst.'],
        ],
        'en' => [
            'h' => ['Every point in its place.', 'Knowing exactly where you stand.'],
            'l' => 'We survey land, buildings and building sites and deliver data you can work with straight away.',
            't' => 'An inch matters more often than you might think.',
            's' => ['Boundary surveys|Boundaries established, divided and officially recorded.', 'Site plans|Complete, readable plans for your planning application.', 'Setting out|Putting the design in exactly the right spot.', '3D laser scanning|Existing buildings as precise digital models.', 'Monitoring|Spotting settlement and movement early.', 'Drone surveys|Large areas and roofs, captured quickly and safely.'],
        ],
    ],
    'energy' => [
        'scenes' => ['solar', 'house', 'leaves', 'copper', 'lamps', 'layers'], 'palette' => 'tanne',
        'find' => 'energieberater, energieausweis, sanierungsfahrplan',
        'de' => [
            'h' => ['Weniger Energie. Mehr Haus.', 'Energie sparen mit Plan.'],
            'l' => 'Wir zeigen, wo ein Gebäude Energie verliert, was sich lohnt und in welcher Reihenfolge Sie am besten vorgehen.',
            't' => 'Die günstigste Kilowattstunde ist die, die niemand braucht.',
            's' => ['Energieberatung|Ein klarer Blick auf Hülle, Heizung und Verbrauch.', 'Sanierungsfahrplan|Schritt für Schritt zum Ziel, passend zu Ihrem Budget.', 'Förderung|Wir ordnen ein, welche Programme infrage kommen, und helfen beim Antrag.', 'Energieausweis|Verbrauch oder Bedarf, fachgerecht ermittelt.', 'Photovoltaik und Speicher|Eigener Strom, richtig dimensioniert.', 'Baubegleitung|Wir prüfen, ob gebaut wird, was gerechnet wurde.'],
        ],
        'en' => [
            'h' => ['Less energy. More home.', 'Saving energy with a plan.'],
            'l' => 'We show where a building loses energy, what is worthwhile and in which order to go about it.',
            't' => 'The cheapest unit of energy is the one nobody needs.',
            's' => ['Energy advice|A clear look at walls, heating and consumption.', 'Renovation roadmap|Step by step to the goal, to suit your budget.', 'Grants|We explain which schemes apply and help with the application.', 'Energy certificates|Determined properly, by use or by demand.', 'Solar and storage|Your own power, sized correctly.', 'Site checks|We make sure that what was calculated is what gets built.'],
        ],
    ],
    'fire-safety' => [
        'scenes' => ['door', 'stairs', 'facade', 'columns', 'layers', 'city'], 'palette' => 'rubin',
        'find' => 'brandschutz, brandschutzkonzept, brandschutzgutachter, fire protection',
        'de' => [
            'h' => ['Sicher gebaut. Ruhig geschlafen.', 'Brandschutz, der zum Entwurf passt.'],
            'l' => 'Wir entwickeln Brandschutzkonzepte, die Menschen schützen, Genehmigungen erleichtern und der Architektur Raum lassen.',
            't' => 'Der beste Brandschutz fällt erst auf, wenn man nach ihm fragt.',
            's' => ['Brandschutzkonzepte|Für Neubau, Umbau und Sonderbauten.', 'Bestandsprüfung|Wir sehen nach, was da ist und was fehlt.', 'Flucht- und Rettungspläne|Klar gezeichnet und schnell verstanden.', 'Fachbauleitung|Wir begleiten die Ausführung auf der Baustelle.', 'Abstimmung mit Behörden|Wir klären Fragen mit den zuständigen Stellen.', 'Schulungen|Ihr Team weiß, was im Ernstfall zu tun ist.'],
        ],
        'en' => [
            'h' => ['Built safe. Sleep sound.', 'Fire safety that suits the design.'],
            'l' => 'We develop fire safety concepts that protect people, ease approvals and leave the architecture room.',
            't' => 'The best fire safety goes unnoticed until someone asks.',
            's' => ['Fire safety concepts|For new builds, conversions and special buildings.', 'Building checks|We look at what is there and what is missing.', 'Escape plans|Clearly drawn and quickly understood.', 'Site supervision|We follow the work on site.', 'Talks with authorities|We settle questions with the bodies in charge.', 'Training|Your team knows what to do in an emergency.'],
        ],
    ],
    'acoustics' => [
        'scenes' => ['ribbons', 'folds', 'room', 'facade', 'layers', 'spheres'], 'palette' => 'petrol',
        'find' => 'bauphysik, schallschutz, raumakustik, wärmeschutz, noise control',
        'de' => [
            'h' => ['Räume, die gut klingen.', 'Stille ist planbar.'],
            'l' => 'Wir planen Schall, Wärme und Feuchte so, dass Räume behaglich, ruhig und dauerhaft gesund bleiben.',
            't' => 'Gute Akustik hört man daran, dass man sich versteht.',
            's' => ['Raumakustik|Büros, Säle und Praxen, in denen man sich versteht.', 'Schallschutz|Ruhe zwischen Räumen, Wohnungen und Straßen.', 'Wärmeschutz|Nachweise und Details für eine gute Hülle.', 'Feuchteschutz|Konstruktionen, die trocken bleiben.', 'Messungen|Wir messen vor Ort und erklären das Ergebnis.', 'Beratung im Bestand|Verbessern, was schon steht.'],
        ],
        'en' => [
            'h' => ['Rooms that sound right.', 'Quiet can be planned.'],
            'l' => 'We plan sound, heat and moisture so that rooms stay comfortable, calm and healthy.',
            't' => 'You hear good acoustics when people understand each other.',
            's' => ['Room acoustics|Offices, halls and practices where speech is clear.', 'Sound insulation|Quiet between rooms, homes and streets.', 'Thermal protection|Calculations and details for a good envelope.', 'Moisture protection|Constructions that stay dry.', 'Measurements|We measure on site and explain the result.', 'Existing buildings|Improving what already stands.'],
        ],
    ],
    'environmental' => [
        'scenes' => ['layers', 'stones', 'water', 'leaves', 'bridge', 'city'], 'palette' => 'moos',
        'find' => 'baugrund, bodengutachten, geologe, altlasten, umwelttechnik, soil survey',
        'de' => [
            'h' => ['Wir kennen den Boden.', 'Gut gegründet beginnt unten.'],
            'l' => 'Wir untersuchen Baugrund, Boden und Wasser, damit Vorhaben sicher stehen und die Umgebung keinen Schaden nimmt.',
            't' => 'Was unter der Erde liegt, entscheidet, was darüber entsteht.',
            's' => ['Baugrunduntersuchung|Bohrungen, Proben und ein klares Gutachten.', 'Gründungsberatung|Die passende Gründung für Boden und Bauwerk.', 'Altlasten|Erkunden, bewerten und die Sanierung begleiten.', 'Versickerung|Regenwasser dort halten, wo es fällt.', 'Bodenmanagement|Aushub richtig einstufen und verwerten.', 'Umweltbaubegleitung|Boden, Wasser und Natur beim Bauen schützen.'],
        ],
        'en' => [
            'h' => ['We know the ground.', 'Good foundations start below.'],
            'l' => 'We examine subsoil, soil and water so that projects stand safely and their surroundings come to no harm.',
            't' => 'What lies underground decides what rises above it.',
            's' => ['Ground investigation|Borings, samples and a clear report.', 'Foundation advice|The right foundation for soil and structure.', 'Contaminated land|Exploring, assessing and overseeing remediation.', 'Infiltration|Keeping rainwater where it falls.', 'Soil management|Classing and reusing excavated soil properly.', 'Environmental supervision|Protecting soil, water and nature while building.'],
        ],
    ],
    'project-management' => [
        'scenes' => ['beams', 'city', 'layers', 'desk', 'stairs', 'facade'], 'palette' => 'marine',
        'find' => 'projektsteuerung, bauleiter, baumanagement, sigeko, site manager',
        'de' => [
            'h' => ['Ihr Bau. Im Griff.', 'Termine, Kosten, Qualität. Zusammen gedacht.'],
            'l' => 'Wir steuern Bauvorhaben im Auftrag der Bauherrschaft und sorgen dafür, dass alle zur richtigen Zeit das Richtige tun.',
            't' => 'Eine gute Baustelle erkennt man an wenigen Überraschungen.',
            's' => ['Projektsteuerung|Ziele, Abläufe und Entscheidungen im Überblick.', 'Terminplanung|Ein Zeitplan, der sich halten lässt.', 'Kostenkontrolle|Sie sehen früh, wohin sich Kosten bewegen.', 'Bauüberwachung|Wir prüfen vor Ort, was gebaut wird.', 'Sicherheitskoordination|Gefahren erkennen, bevor sie entstehen.', 'Abnahme|Mängel dokumentieren und nachhalten.'],
        ],
        'en' => [
            'h' => ['Your build. Under control.', 'Time, cost and quality, considered together.'],
            'l' => 'We manage building projects on the client\'s behalf and make sure everyone does the right thing at the right time.',
            't' => 'You can tell a good site by how few surprises it holds.',
            's' => ['Project control|Aims, sequences and decisions at a glance.', 'Scheduling|A timetable that can be kept.', 'Cost control|You see early where costs are heading.', 'Site supervision|We check on site what is being built.', 'Safety coordination|Spotting hazards before they arise.', 'Handover|Recording defects and following them up.'],
        ],
    ],
    'assessor' => [
        'scenes' => ['desk', 'lens', 'house', 'books', 'layers', 'columns'], 'palette' => 'tinte',
        'find' => 'gutachter, sachverständiger, bausachverständiger, kfz-gutachter, schadensgutachten, expert witness',
        'de' => [
            'h' => ['Ein klares Urteil. Gut begründet.', 'Gutachten, die Fragen beantworten.'],
            'l' => 'Wir begutachten Schäden und Werte unabhängig und schreiben so, dass auch Laien das Ergebnis nachvollziehen können.',
            't' => 'Ein gutes Gutachten beendet Streit, statt ihn zu verlängern.',
            's' => ['Schadensgutachten|Ursache, Umfang und Kosten eines Schadens.', 'Beweissicherung|Zustände festhalten, bevor sie sich ändern.', 'Wertermittlung|Nachvollziehbar hergeleitet und dokumentiert.', 'Kaufberatung|Ein fachlicher Blick, bevor Sie unterschreiben.', 'Abnahmebegleitung|Wir gehen mit Ihnen durch das Objekt.', 'Zweite Meinung|Vorhandene Gutachten verständlich geprüft.'],
        ],
        'en' => [
            'h' => ['A clear verdict. Well founded.', 'Reports that answer questions.'],
            'l' => 'We assess damage and values independently and write so that anyone can follow the result.',
            't' => 'A good report ends a dispute instead of extending it.',
            's' => ['Damage reports|Cause, extent and cost of the damage.', 'Preserving evidence|Recording conditions before they change.', 'Valuation|Derived and documented so it can be followed.', 'Buying advice|An expert eye before you sign.', 'Handover support|We walk through the property with you.', 'Second opinion|Existing reports checked and explained.'],
        ],
    ],
];
