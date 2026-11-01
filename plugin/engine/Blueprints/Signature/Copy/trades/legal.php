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
    'law-firm' => [
        'scenes' => ['columns', 'books', 'desk', 'arches', 'stairs', 'door'], 'palette' => null,
        'find' => 'anwalt, rechtsanwältin, kanzlei, jurist, fachanwalt, lawyer',
        'de' => [
            'h' => ['Klarheit, wenn es darauf ankommt.', 'Ihr Recht. In guten Händen.'],
            'l' => 'Wir hören zu, ordnen ein und sagen Ihnen offen, welche Wege es gibt und was sie bedeuten.',
            't' => 'Guter Rat beginnt damit, die richtige Frage zu verstehen.',
            's' => ['Vertragsrecht|Verträge prüfen, entwerfen und durchsetzen.', 'Arbeitsrecht|Kündigung, Abfindung und Arbeitsvertrag, auf beiden Seiten des Tisches.', 'Familienrecht|Trennung, Unterhalt und Sorge mit Augenmaß geregelt.', 'Erbrecht|Vorsorgen, gestalten und Streit vermeiden.', 'Mietrecht|Lösungen für Mietende und Vermietende.', 'Unternehmensrecht|Gründung, Gesellschafterfragen und laufende Beratung.'],
        ],
        'en' => [
            'h' => ['Clarity when it matters.', 'Your rights. In good hands.'],
            'l' => 'We listen, put things in order and tell you openly which paths there are and what they mean.',
            't' => 'Good advice begins with understanding the right question.',
            's' => ['Contract law|Reviewing, drafting and enforcing contracts.', 'Employment law|Dismissal, severance and contracts, on both sides of the table.', 'Family law|Separation, maintenance and custody, settled with care.', 'Inheritance law|Plan ahead, set things out, avoid disputes.', 'Tenancy law|Solutions for tenants and landlords.', 'Company law|Formation, shareholder matters and ongoing advice.'],
        ],
    ],
    'notary' => [
        'scenes' => ['desk', 'columns', 'books', 'door', 'house', 'arches'], 'palette' => null,
        'find' => 'notar, beurkundung, grundbuch',
        'de' => [
            'h' => ['Verlässlich beurkundet.', 'Wichtige Schritte, sicher geregelt.'],
            'l' => 'Wir begleiten Sie bei Immobilien, Nachlass und Unternehmen: neutral, sorgfältig und verständlich.',
            't' => 'Was ein Leben lang gelten soll, verdient einen ruhigen Moment.',
            's' => ['Immobilien|Kauf, Schenkung und Grundschuld rechtssicher beurkundet.', 'Testament und Erbvertrag|Ihr Wille, klar formuliert.', 'Vorsorge|Vollmacht und Patientenverfügung zur rechten Zeit.', 'Ehe und Familie|Verträge, die Fairness festhalten.', 'Unternehmen|Gründung, Satzung und Anmeldung zum Register.', 'Beglaubigung|Unterschriften und Kopien, zügig erledigt.'],
        ],
        'en' => [
            'h' => ['Reliably recorded.', 'Important steps, safely settled.'],
            'l' => 'We support you with property, estates and companies: neutral, careful and easy to understand.',
            't' => 'What is meant to hold for a lifetime deserves a quiet moment.',
            's' => ['Property|Purchases, gifts and charges, recorded with legal certainty.', 'Wills and inheritance contracts|Your wishes, clearly worded.', 'Planning ahead|Power of attorney and living will, in good time.', 'Marriage and family|Agreements that put fairness in writing.', 'Companies|Formation, articles and registration.', 'Certification|Signatures and copies, promptly done.'],
        ],
    ],
    'patent' => [
        'scenes' => ['gears', 'lens', 'books', 'columns', 'desk', 'ribbons'], 'palette' => 'petrol',
        'find' => 'patentanwalt, markenrecht, marke anmelden, gebrauchsmuster, trademark',
        'de' => [
            'h' => ['Ihre Idee. Gut geschützt.', 'Erfinden Sie. Wir schützen.'],
            'l' => 'Wir begleiten Erfindungen, Marken und Designs von der ersten Recherche bis zur Durchsetzung.',
            't' => 'Eine Idee ist erst dann Ihre, wenn sie Ihnen niemand nehmen kann.',
            's' => ['Patente|Recherche, Anmeldung und Verteidigung.', 'Marken|Namen und Zeichen sicher eintragen.', 'Designs|Formen und Gestaltung schützen.', 'Recherchen|Wissen, was es schon gibt.', 'Lizenzen|Verträge, die beiden Seiten nützen.', 'Streitfälle|Klare Haltung bei Verletzungen.'],
        ],
        'en' => [
            'h' => ['Your idea. Well protected.', 'You invent. We protect.'],
            'l' => 'We accompany inventions, trade marks and designs from the first search to enforcement.',
            't' => 'An idea is only yours when no one can take it.',
            's' => ['Patents|Search, filing and defence.', 'Trade marks|Registering names and signs safely.', 'Designs|Protecting shape and appearance.', 'Searches|Knowing what already exists.', 'Licences|Contracts that serve both sides.', 'Disputes|A clear stance on infringement.'],
        ],
    ],
    'mediation' => [
        'scenes' => ['circle', 'stones', 'door', 'room', 'water', 'arches'], 'palette' => 'salbei',
        'find' => 'mediator, streitschlichtung, familienmediation, conflict resolution',
        'de' => [
            'h' => ['Wieder miteinander reden.', 'Eine Lösung, die beide tragen.'],
            'l' => 'Wir begleiten Menschen und Unternehmen im Konflikt, neutral und vertraulich, bis sie selbst eine Lösung finden.',
            't' => 'Recht haben beide oft. Weiter kommt man anders.',
            's' => ['Familie und Trennung|Regelungen, die auch Kindern guttun.', 'Erbengemeinschaften|Gerecht teilen, ohne sich zu verlieren.', 'Nachbarschaft|Wieder grüßen können.', 'Teams|Spannungen klären, bevor jemand geht.', 'Unternehmen|Streit beilegen ohne lange Verfahren.', 'Vorgespräch|Kennenlernen und prüfen, ob es passt.'],
        ],
        'en' => [
            'h' => ['Talking again.', 'A solution both can carry.'],
            'l' => 'We accompany people and companies in conflict, neutrally and in confidence, until they find their own solution.',
            't' => 'Both are often right. Moving on takes something else.',
            's' => ['Family and separation|Arrangements that are good for children too.', 'Inheritance|Sharing fairly without losing each other.', 'Neighbours|Able to say hello again.', 'Teams|Settling tension before someone leaves.', 'Companies|Ending disputes without long proceedings.', 'First talk|Meeting and seeing whether it fits.'],
        ],
    ],
];
