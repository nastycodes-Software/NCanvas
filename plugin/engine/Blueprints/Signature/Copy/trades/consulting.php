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
    'management' => [
        'scenes' => ['stairs', 'circle', 'desk', 'layers', 'arches', 'facade'], 'palette' => null,
        'find' => 'unternehmensberater, strategieberatung, prozessberatung, consultant',
        'de' => [
            'h' => ['Bessere Entscheidungen. Klare Richtung.', 'Strategie, die im Alltag ankommt.'],
            'l' => 'Wir arbeiten mit Ihnen an den Fragen, die Ihr Unternehmen wirklich weiterbringen, und bleiben bis zur Umsetzung.',
            't' => 'Eine Strategie ist so gut wie der Montag, an dem sie beginnt.',
            's' => ['Strategie|Prioritäten setzen und den Weg dorthin festlegen.', 'Organisation|Strukturen, die Verantwortung klar verteilen.', 'Prozesse|Abläufe vereinfachen, bevor sie digital werden.', 'Veränderung begleiten|Menschen mitnehmen, von Anfang an.', 'Kennzahlen|Wenige Werte, die wirklich steuern.', 'Moderation|Workshops, aus denen Entscheidungen kommen.'],
        ],
        'en' => [
            'h' => ['Better decisions. Clear direction.', 'Strategy that reaches everyday work.'],
            'l' => 'We work with you on the questions that really move your company forward, and stay until things are done.',
            't' => 'A strategy is only as good as the Monday it starts on.',
            's' => ['Strategy|Setting priorities and fixing the way there.', 'Organisation|Structures that share out responsibility clearly.', 'Processes|Simplify them before they go digital.', 'Guiding change|Taking people along, from the very start.', 'Key figures|A few values that really steer.', 'Facilitation|Workshops that produce decisions.'],
        ],
    ],
    'it' => [
        'scenes' => ['laptop', 'servers', 'layers', 'cables', 'desk', 'ribbons'], 'palette' => null,
        'find' => 'digitalisierung, erp beratung, sap',
        'de' => [
            'h' => ['Technik, die zum Geschäft passt.', 'IT mit klarem Kurs.'],
            'l' => 'Wir beraten zu Systemen, Sicherheit und Cloud, unabhängig und in einer Sprache, die alle verstehen.',
            't' => 'Die beste Software ist die, die zu Ihren Abläufen passt.',
            's' => ['IT-Strategie|Wohin die Systemlandschaft wachsen soll.', 'Systemauswahl|Anforderungen klären, Angebote vergleichen, entscheiden.', 'Cloud|Verlagern, was sinnvoll ist, und behalten, was bleiben soll.', 'Informationssicherheit|Risiken erkennen und Schritt für Schritt senken.', 'Projektleitung|Termine, Budget und Beteiligte zusammenhalten.', 'Datennutzung|Aus vorhandenen Daten bessere Antworten gewinnen.'],
        ],
        'en' => [
            'h' => ['Technology that suits the business.', 'IT on a clear course.'],
            'l' => 'We advise on systems, security and the cloud, independently and in a language everyone understands.',
            't' => 'The best software is the one that fits the way you work.',
            's' => ['IT strategy|Where your systems should grow.', 'Choosing systems|Clarify needs, compare offers, decide.', 'Cloud|Moving what makes sense and keeping what should stay.', 'Information security|Recognising risks and lowering them step by step.', 'Project management|Holding dates, budget and people together.', 'Using data|Better answers from the data you already have.'],
        ],
    ],
    'hr' => [
        'scenes' => ['circle', 'desk', 'room', 'coffee', 'door', 'stairs'], 'palette' => null,
        'find' => 'headhunter, recruiting, zeitarbeit, personalvermittlung, recruiter',
        'de' => [
            'h' => ['Menschen, die zusammenpassen.', 'Gute Teams entstehen nicht zufällig.'],
            'l' => 'Wir unterstützen Sie dabei, passende Leute zu finden, zu halten und gut zu führen.',
            't' => 'Ein Unternehmen ist, wer jeden Morgen gern hingeht.',
            's' => ['Personalgewinnung|Von der Stellenanzeige bis zur Zusage.', 'Führungskräfte|Entwicklung für Menschen mit Verantwortung.', 'Arbeitgeberprofil|Zeigen, wofür Ihr Unternehmen steht.', 'Personalprozesse|Einarbeitung, Gespräche und Austritt gut geregelt.', 'Teamentwicklung|Zusammenarbeit, die auch unter Druck hält.', 'Vergütung|Modelle, die fair und nachvollziehbar sind.'],
        ],
        'en' => [
            'h' => ['People who fit together.', 'Good teams are no accident.'],
            'l' => 'We help you find the right people, keep them and lead them well.',
            't' => 'A company is whoever likes going there each morning.',
            's' => ['Recruiting|From the job advert to the yes.', 'Leadership|Development for people with responsibility.', 'Employer profile|Showing what your company stands for.', 'HR processes|Joining, talking and leaving, well arranged.', 'Team development|Cooperation that holds up under pressure.', 'Pay|Models that are fair and easy to follow.'],
        ],
    ],
    'coaching' => [
        'scenes' => ['door', 'circle', 'stones', 'coffee', 'room', 'stairs'], 'palette' => 'salbei',
        'find' => 'coach, life coach, business coach, supervision',
        'de' => [
            'h' => ['Raum für den nächsten Schritt.', 'Klarer sehen. Mutiger handeln.'],
            'l' => 'In ruhigen Gesprächen finden wir heraus, was Sie bewegt, was Sie bremst und was als Nächstes dran ist.',
            't' => 'Manchmal braucht es nur eine gute Frage.',
            's' => ['Einzelcoaching|Zeit nur für Ihr Thema.', 'Berufliche Neuorientierung|Herausfinden, was als Nächstes passt.', 'Führungscoaching|Sicher führen, ohne sich zu verstellen.', 'Teamcoaching|Gemeinsam sprechen, bevor es schwierig wird.', 'Entscheidungen|Sortieren, abwägen, losgehen.', 'Online-Sitzungen|Coaching, wo Sie gerade sind.'],
        ],
        'en' => [
            'h' => ['Room for the next step.', 'See more clearly. Act more boldly.'],
            'l' => 'In calm conversations we find out what moves you, what holds you back and what comes next.',
            't' => 'Sometimes all it takes is a good question.',
            's' => ['One-to-one coaching|Time for your topic alone.', 'New directions at work|Finding out what suits you next.', 'Leadership coaching|Leading with confidence, without pretending.', 'Team coaching|Talking together before it gets difficult.', 'Decisions|Sort, weigh, set off.', 'Online sessions|Coaching wherever you happen to be.'],
        ],
    ],
    'workplace-safety' => [
        'scenes' => ['stairs', 'gears', 'beams', 'door', 'circle', 'layers'], 'palette' => 'signal',
        'find' => 'arbeitsschutz, sifa, sicherheitsfachkraft, gefährdungsbeurteilung, health and safety',
        'de' => [
            'h' => ['Alle kommen gesund nach Hause.', 'Sicherheit ist Teil der Arbeit.'],
            'l' => 'Wir beraten Betriebe im Arbeitsschutz: praktisch, verständlich und mit Lösungen, die im Alltag funktionieren.',
            't' => 'Der beste Unfall ist der, von dem niemand erzählt, weil es ihn nicht gab.',
            's' => ['Gefährdungsbeurteilung|Risiken erkennen und sinnvoll ordnen.', 'Betreuung|Eine feste Ansprechperson für Ihren Betrieb.', 'Unterweisungen|So erklärt, dass es hängen bleibt.', 'Begehungen|Wir sehen, was im Alltag übersehen wird.', 'Brandschutz|Vorbeugen, üben, vorbereitet sein.', 'Dokumentation|Unterlagen, die eine Prüfung bestehen.'],
        ],
        'en' => [
            'h' => ['Everyone gets home well.', 'Safety is part of the work.'],
            'l' => 'We advise companies on occupational safety: practical, clear and with solutions that work day to day.',
            't' => 'The best accident is the one nobody mentions because it never happened.',
            's' => ['Risk assessment|Spotting hazards and ranking them sensibly.', 'Ongoing support|One contact for your company.', 'Briefings|Explained so that it sticks.', 'Site walks|We see what daily routine overlooks.', 'Fire safety|Preventing, practising, being ready.', 'Documentation|Papers that stand up to inspection.'],
        ],
    ],
    'data-protection' => [
        'scenes' => ['servers', 'door', 'layers', 'laptop', 'columns', 'desk'], 'palette' => 'nacht',
        'find' => 'dsgvo, datenschutzbeauftragter, gdpr, informationssicherheit, compliance',
        'de' => [
            'h' => ['Datenschutz, der niemanden aufhält.', 'Klare Regeln für fremde Daten.'],
            'l' => 'Wir bringen Ordnung in den Umgang mit Daten und übersetzen Vorschriften in Schritte, die Ihr Team wirklich geht.',
            't' => 'Gut behandelte Daten sind ein Versprechen an Ihre Kunden.',
            's' => ['Bestandsaufnahme|Welche Daten, wo, warum und wie lange.', 'Datenschutzbeauftragte|Extern bestellt und ansprechbar.', 'Verträge|Auftragsverarbeitung geprüft und geregelt.', 'Website-Prüfung|Formulare, Dienste und Hinweise im Blick.', 'Schulungen|Kurz, anschaulich und ohne Drohkulisse.', 'Vorfälle|Ruhig handeln, wenn etwas passiert ist.'],
        ],
        'en' => [
            'h' => ['Data protection that slows no one down.', 'Clear rules for other people\'s data.'],
            'l' => 'We bring order to how you handle data and turn regulations into steps your team will really take.',
            't' => 'Well-treated data is a promise to your customers.',
            's' => ['Review|Which data, where, why and for how long.', 'Data protection officer|Appointed externally and easy to reach.', 'Contracts|Processing agreements checked and settled.', 'Website check|Forms, services and notices in view.', 'Training|Short, vivid and without threats.', 'Incidents|Acting calmly when something has happened.'],
        ],
    ],
    'startup' => [
        'scenes' => ['door', 'stairs', 'layers', 'ribbons', 'desk', 'coffee'], 'palette' => 'azur',
        'find' => 'existenzgründung, businessplan, gründer, startup coaching, founder',
        'de' => [
            'h' => ['Aus der Idee wird ein Betrieb.', 'Anfangen, aber richtig.'],
            'l' => 'Wir begleiten Menschen in die Selbstständigkeit, vom ersten Gedanken bis zum ersten Auftrag und darüber hinaus.',
            't' => 'Mut ist gut. Mut mit Plan ist besser.',
            's' => ['Geschäftsidee|Prüfen, schärfen, vereinfachen.', 'Businessplan|Ein Plan, mit dem Sie selbst arbeiten.', 'Finanzierung|Zahlen, die Banken verstehen.', 'Förderung|Wir klären, was infrage kommt.', 'Start|Anmeldung, Räume, erste Kundschaft.', 'Begleitung|Auch nach dem ersten Jahr ansprechbar.'],
        ],
        'en' => [
            'h' => ['An idea becomes a business.', 'Start, but start right.'],
            'l' => 'We accompany people into self-employment, from the first thought to the first order and beyond.',
            't' => 'Courage is good. Courage with a plan is better.',
            's' => ['Business idea|Tested, sharpened and simplified.', 'Business plan|A plan you will use yourself.', 'Funding|Figures banks understand.', 'Grants|We find out what may apply.', 'Launch|Registration, premises, first customers.', 'Support|Still there after the first year.'],
        ],
    ],
    'sustainability' => [
        'scenes' => ['leaves', 'layers', 'water', 'solar', 'circle', 'arches'], 'palette' => 'moos',
        'find' => 'esg, csr, klimabilanz, umweltmanagement, co2 bilanz, carbon footprint',
        'de' => [
            'h' => ['Besser wirtschaften. Messbar.', 'Weniger Verbrauch, mehr Zukunft.'],
            'l' => 'Wir helfen Unternehmen, ihren Fußabdruck zu verstehen, zu verkleinern und ehrlich darüber zu berichten.',
            't' => 'Nachhaltig ist, was man auch in zehn Jahren noch so machen würde.',
            's' => ['Klimabilanz|Erfassen, wo Emissionen entstehen.', 'Strategie|Ziele, die zum Betrieb passen.', 'Berichte|Nachvollziehbar und ohne große Worte.', 'Lieferkette|Fragen stellen, wo es darauf ankommt.', 'Energie und Material|Sparen, wo es wirkt.', 'Team|Menschen mitnehmen statt belehren.'],
        ],
        'en' => [
            'h' => ['Better business. Measurably.', 'Less use, more future.'],
            'l' => 'We help companies understand their footprint, make it smaller and report on it honestly.',
            't' => 'Sustainable is what you would still do the same way in ten years.',
            's' => ['Carbon footprint|Finding where emissions arise.', 'Strategy|Aims that suit the business.', 'Reports|Traceable and without big words.', 'Supply chain|Asking questions where it matters.', 'Energy and material|Saving where it works.', 'Team|Bringing people along instead of lecturing.'],
        ],
    ],
];
