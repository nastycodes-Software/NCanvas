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
    'architecture' => [
        'scenes' => ['arches', 'stairs', 'facade', 'room', 'house', 'beams'], 'palette' => null,
        'find' => 'architekt, architektin, hausbau, architect',
        'de' => [
            'h' => ['Häuser, die bleiben.', 'Architektur aus Licht und Ruhe.'],
            'l' => 'Wir entwerfen Gebäude für die Menschen, die darin leben und arbeiten, und begleiten sie bis zur Schlüsselübergabe.',
            't' => 'Wir beginnen mit dem Licht und hören erst auf, wenn die letzte Fuge stimmt.',
            's' => ['Wohnhäuser|Räume, die zu einem Leben passen und mit ihm wachsen.', 'Umbau und Erweiterung|Bestand verstehen, weiterbauen und neu erleben.', 'Gewerbe und Büro|Orte, an denen man gern arbeitet.', 'Öffentliche Bauten|Gebäude, die sich ihrer Umgebung öffnen.', 'Machbarkeitsstudie|Früh wissen, was ein Grundstück kann.', 'Bauleitung|Vom Entwurf zur Baustelle, ohne dass etwas verloren geht.'],
        ],
        'en' => [
            'h' => ['Houses that last.', 'Architecture of light and calm.'],
            'l' => 'We design buildings for the people who will live and work in them, and stay with them until the keys are handed over.',
            't' => 'We begin with the light and stop when the last joint is right.',
            's' => ['Homes|Rooms that suit a life and grow with it.', 'Conversions and extensions|Understand what is there, build on it, see it anew.', 'Offices and commercial|Places where people like to work.', 'Public buildings|Buildings that open up to their surroundings.', 'Feasibility studies|Know early what a plot can do.', 'Site management|From design to building site, with nothing lost on the way.'],
        ],
    ],
    'interior' => [
        'scenes' => ['room', 'furniture', 'swatches', 'lamps', 'stairs', 'shelf'], 'palette' => null,
        'find' => 'innenarchitekt, raumgestaltung, interior designer',
        'de' => [
            'h' => ['Räume, in denen man ankommt.', 'Innenräume mit Charakter.'],
            'l' => 'Wir gestalten Wohnungen, Praxen und Geschäfte: Grundriss, Material, Licht und Möbel aus einem Guss.',
            't' => 'Ein Raum ist fertig, wenn man nicht mehr über ihn nachdenkt.',
            's' => ['Raumkonzept|Grundriss, Wege und Stimmung, bevor über Farben gesprochen wird.', 'Material und Farbe|Oberflächen, die man gern anfasst und die gut altern.', 'Lichtkonzept|Tageslicht nutzen, Kunstlicht richtig setzen.', 'Möbel nach Maß|Einbauten, die den Raum größer machen.', 'Praxen und Läden|Räume, die Ihre Arbeit unterstützen.', 'Umsetzung|Wir koordinieren das Handwerk bis zum letzten Bild an der Wand.'],
        ],
        'en' => [
            'h' => ['Rooms you arrive in.', 'Interiors with character.'],
            'l' => 'We design homes, practices and shops: layout, materials, light and furniture as one.',
            't' => 'A room is finished when you stop thinking about it.',
            's' => ['Room concepts|Layout, paths and mood, before anyone mentions colour.', 'Materials and colour|Surfaces that are good to touch and age well.', 'Lighting|Making the most of daylight, placing lamps well.', 'Made-to-measure furniture|Fitted pieces that make a room feel larger.', 'Practices and shops|Rooms that support your work.', 'Completion|We coordinate the trades down to the last picture on the wall.'],
        ],
    ],
    'landscape' => [
        'scenes' => ['leaves', 'layers', 'stones', 'water', 'plant', 'arches'], 'palette' => 'tanne',
        'find' => 'landschaftsarchitekt, gartenplanung, freiraumplanung',
        'de' => [
            'h' => ['Gärten, die mit den Jahren schöner werden.', 'Draußen weiterdenken.'],
            'l' => 'Wir planen Gärten, Höfe und Freiräume, die zum Ort passen und zu jeder Jahreszeit etwas zeigen.',
            't' => 'Ein Garten ist nie fertig. Das ist das Beste an ihm.',
            's' => ['Privatgärten|Vom kleinen Hof bis zum großen Grundstück.', 'Freiräume|Plätze, Schulhöfe und Wohnanlagen, die genutzt werden.', 'Pflanzplanung|Arten, die zu Boden, Klima und Pflegeaufwand passen.', 'Dach und Terrasse|Grün, wo sonst nur Fläche wäre.', 'Regenwasser|Versickern, speichern und sichtbar machen.', 'Baubegleitung|Wir achten darauf, dass aus dem Plan ein Garten wird.'],
        ],
        'en' => [
            'h' => ['Gardens that grow lovelier with the years.', 'Thinking further, outdoors.'],
            'l' => 'We plan gardens, courtyards and open spaces that suit the place and have something to show in every season.',
            't' => 'A garden is never finished. That is the best thing about it.',
            's' => ['Private gardens|From a small yard to a large plot.', 'Open spaces|Squares, school grounds and housing that people use.', 'Planting plans|Species that suit the soil, the climate and the time you have.', 'Roofs and terraces|Green where there would only be surface.', 'Rainwater|Let it soak in, store it, make it visible.', 'Site supervision|We see to it that the plan becomes a garden.'],
        ],
    ],
    'urban-planning' => [
        'scenes' => ['city', 'layers', 'facade', 'bridge', 'leaves', 'arches'], 'palette' => 'petrol',
        'find' => 'städtebau, bauleitplanung, bebauungsplan, regional planning',
        'de' => [
            'h' => ['Stadt entsteht zwischen den Häusern.', 'Orte, an denen man bleiben möchte.'],
            'l' => 'Wir planen Quartiere, Plätze und Wege gemeinsam mit den Menschen, die sie jeden Tag benutzen.',
            't' => 'Eine gute Stadt erkennt man zu Fuß.',
            's' => ['Städtebauliche Entwürfe|Quartiere mit klarer Mitte und kurzen Wegen.', 'Bebauungspläne|Vom ersten Entwurf bis zum Beschluss.', 'Rahmenpläne|Ein Leitbild für viele Jahre und Beteiligte.', 'Beteiligung|Gespräche, die Ergebnisse haben.', 'Öffentliche Räume|Plätze, auf denen etwas stattfindet.', 'Mobilitätskonzepte|Zu Fuß, mit dem Rad, mit Bus und Auto.'],
        ],
        'en' => [
            'h' => ['Cities happen between the buildings.', 'Places where people want to stay.'],
            'l' => 'We plan neighbourhoods, squares and paths together with the people who use them every day.',
            't' => 'You recognise a good city on foot.',
            's' => ['Urban design|Neighbourhoods with a clear centre and short ways.', 'Development plans|From the first draft to the decision.', 'Master plans|A guiding idea for many years and many hands.', 'Participation|Conversations that lead somewhere.', 'Public spaces|Squares where things happen.', 'Mobility concepts|On foot, by bike, by bus and by car.'],
        ],
    ],
    'heritage' => [
        'scenes' => ['arches', 'columns', 'timber', 'door', 'stairs', 'roof'], 'palette' => 'kupfer',
        'find' => 'altbau, denkmalschutz, altbausanierung, restaurierung, listed building',
        'de' => [
            'h' => ['Altes bewahren. Neues zulassen.', 'Häuser mit Vergangenheit und Zukunft.'],
            'l' => 'Wir sanieren historische Gebäude mit Respekt vor dem Bestand und einem klaren Blick auf das, was heute gebraucht wird.',
            't' => 'Ein altes Haus hat schon vieles überstanden. Wir hören ihm zu.',
            's' => ['Bestandsaufnahme|Wir lesen das Haus, bevor wir planen.', 'Sanierungskonzept|Schritt für Schritt und mit Maß.', 'Denkmalrechtliche Abstimmung|Im Gespräch mit den Behörden.', 'Fassaden und Fenster|Originales erhalten, wo es geht.', 'Umbau und Ausbau|Zeitgemäß wohnen im alten Gemäuer.', 'Bauleitung|Mit Handwerkern, die alte Techniken kennen.'],
        ],
        'en' => [
            'h' => ['Keep the old. Allow the new.', 'Houses with a past and a future.'],
            'l' => 'We restore historic buildings with respect for what is there and a clear view of what is needed today.',
            't' => 'An old house has come through a lot. We listen to it.',
            's' => ['Survey|We read the house before we plan.', 'Restoration concept|Step by step and in measure.', 'Heritage approvals|In conversation with the authorities.', 'Facades and windows|Keeping originals where possible.', 'Conversion|Living today within old walls.', 'Site management|With craftspeople who know old techniques.'],
        ],
    ],
    'lighting-design' => [
        'scenes' => ['lamps', 'room', 'facade', 'glasses', 'arches', 'stairs'], 'palette' => 'weizen',
        'find' => 'lichtdesign, lichtkonzept, lichtplaner',
        'de' => [
            'h' => ['Licht macht den Raum.', 'Erst das Licht, dann der Rest.'],
            'l' => 'Wir planen Tageslicht und Kunstlicht für Räume, in denen man gut sieht und gern bleibt.',
            't' => 'Man sieht nicht die Leuchte. Man sieht, was sie zeigt.',
            's' => ['Lichtkonzepte|Stimmung und Funktion aus einem Gedanken.', 'Wohnräume|Licht für den Abend und für den Alltag.', 'Büro und Praxis|Blendfrei arbeiten, den ganzen Tag.', 'Läden und Gastronomie|Waren und Gäste im besten Licht.', 'Außenanlagen|Wege sicher, Nächte dunkel.', 'Bemusterung|Sie sehen das Licht, bevor Sie entscheiden.'],
        ],
        'en' => [
            'h' => ['Light makes the room.', 'First the light, then the rest.'],
            'l' => 'We plan daylight and artificial light for rooms where people see well and like to stay.',
            't' => 'You do not see the lamp. You see what it shows.',
            's' => ['Lighting concepts|Mood and function from one idea.', 'Homes|Light for the evening and for every day.', 'Offices and practices|Working all day without glare.', 'Shops and restaurants|Goods and guests in their best light.', 'Outdoors|Safe paths, dark nights.', 'Samples|You see the light before you decide.'],
        ],
    ],
    'visualisation' => [
        'scenes' => ['facade', 'room', 'house', 'stairs', 'lamps', 'city'], 'palette' => 'nacht',
        'find' => '3d visualisierung, rendering, virtuelle rundgänge, 3d artist',
        'de' => [
            'h' => ['Sehen, was noch nicht steht.', 'Räume vor dem ersten Stein.'],
            'l' => 'Wir machen aus Plänen Bilder, die Entwürfe verständlich zeigen und Entscheidungen leichter machen.',
            't' => 'Ein gutes Bild erspart drei Besprechungen.',
            's' => ['Außenansichten|Das Gebäude in seinem Licht und an seinem Ort.', 'Innenräume|Material, Möbel und Stimmung glaubwürdig gezeigt.', 'Animationen|Einmal um das Haus und hinein.', 'Virtuelle Rundgänge|Räume begehen, bevor es sie gibt.', 'Wettbewerbsbilder|Eine klare Idee auf einen Blick.', 'Vermarktung|Bilder für Exposé, Website und Bauschild.'],
        ],
        'en' => [
            'h' => ['See what is not there yet.', 'Rooms before the first stone.'],
            'l' => 'We turn plans into images that explain designs and make decisions easier.',
            't' => 'A good image saves three meetings.',
            's' => ['Exteriors|The building in its light and in its place.', 'Interiors|Materials, furniture and mood shown credibly.', 'Animations|Once around the house and inside.', 'Virtual tours|Walk through rooms before they exist.', 'Competition images|One clear idea at a glance.', 'Marketing|Images for brochure, website and site board.'],
        ],
    ],
];
