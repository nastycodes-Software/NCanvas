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
    'electrician' => [
        'scenes' => ['lamps', 'cables', 'solar', 'house', 'room', 'servers'], 'palette' => null,
        'find' => 'elektriker, elektro, elektrobetrieb, smart home, electrician',
        'de' => [
            'h' => ['Strom, der einfach funktioniert.', 'Gut verbunden. In jedem Raum.'],
            'l' => 'Vom neuen Lichtschalter bis zur kompletten Hausinstallation: sauber geplant, ordentlich ausgeführt, verständlich erklärt.',
            't' => 'Gute Elektrik sieht man nicht. Man merkt nur, dass alles läuft.',
            's' => ['Elektroinstallation|Leitungen, Verteiler und Steckdosen für Neubau und Altbau.', 'Smart Home|Licht, Rollläden und Heizung, die zusammenarbeiten.', 'Photovoltaik|Eigener Strom vom Dach, mit passendem Speicher.', 'Wallbox|Laden zu Hause, fachgerecht angeschlossen und angemeldet.', 'Beleuchtung|Das richtige Licht für Arbeit, Wohnen und Garten.', 'Prüfung und Reparatur|Wir finden den Fehler und beheben ihn sicher.'],
        ],
        'en' => [
            'h' => ['Power that simply works.', 'Well connected. In every room.'],
            'l' => 'From a new light switch to wiring a whole house: cleanly planned, neatly done, clearly explained.',
            't' => 'You do not see good electrics. You just notice that everything runs.',
            's' => ['Electrical installation|Wiring, boards and sockets for new and old buildings.', 'Smart home|Lights, blinds and heating that work together.', 'Solar|Your own power from the roof, with storage to match.', 'Car charging|Charging at home, properly connected and registered.', 'Lighting|The right light for work, home and garden.', 'Testing and repairs|We find the fault and fix it safely.'],
        ],
    ],
    'plumbing' => [
        'scenes' => ['copper', 'water', 'towels', 'house', 'room', 'spheres'], 'palette' => 'petrol',
        'find' => 'klempner, installateur, shk, heizungsbauer, bad, plumber',
        'de' => [
            'h' => ['Wärme und Wasser, wie es sein soll.', 'Bad und Heizung aus einer Hand.'],
            'l' => 'Wir bauen Bäder, modernisieren Heizungen und kümmern uns um alles, was im Haus fließt.',
            't' => 'Ein warmes Haus und klares Wasser. Mehr muss Technik nicht wollen.',
            's' => ['Badsanierung|Vom ersten Entwurf bis zur letzten Fuge, gut koordiniert.', 'Heizung|Moderne Systeme, abgestimmt auf Ihr Haus.', 'Wärmepumpe|Beratung, Einbau und Einstellung für den effizienten Betrieb.', 'Sanitärinstallation|Leitungen, Armaturen und Anschlüsse, die dicht bleiben.', 'Wartung|Regelmäßig geprüft, damit es gar nicht erst ausfällt.', 'Reparatur|Undichte Stellen und Störungen, zügig behoben.'],
        ],
        'en' => [
            'h' => ['Heat and water, as they should be.', 'Bathrooms and heating from one team.'],
            'l' => 'We build bathrooms, modernise heating and look after everything that flows through a house.',
            't' => 'A warm house and clear water. That is all it needs to do.',
            's' => ['Bathrooms|From the first design to the last joint, well coordinated.', 'Heating|Modern systems matched to your house.', 'Heat pumps|Advice, fitting and fine tuning for efficient running.', 'Plumbing|Pipes, taps and connections that stay tight.', 'Servicing|Checked regularly, so it does not fail in the first place.', 'Repairs|Leaks and faults, promptly put right.'],
        ],
    ],
    'carpentry' => [
        'scenes' => ['furniture', 'timber', 'strands', 'stairs', 'beams', 'shelf'], 'palette' => 'sand',
        'find' => 'tischler, schreiner, möbelbau, treppenbau, joiner',
        'de' => [
            'h' => ['Holz in guten Händen.', 'Möbel, die es nur einmal gibt.'],
            'l' => 'Wir fertigen Möbel, Türen und Einbauten nach Maß, aus Holz, dem man die Sorgfalt ansieht.',
            't' => 'Holz erinnert sich an jeden Handgriff. Also machen wir jeden richtig.',
            's' => ['Möbel nach Maß|Tische, Schränke und Regale, genau für Ihren Raum.', 'Küchen|Durchdachte Wege, ehrliches Material, passgenau eingebaut.', 'Türen und Fenster|Neu gebaut oder behutsam aufgearbeitet.', 'Innenausbau|Wände, Decken und Böden, die zusammengehören.', 'Treppen|Handwerk, das man jeden Tag unter den Füßen spürt.', 'Restaurierung|Altes Holz mit Respekt erhalten.'],
        ],
        'en' => [
            'h' => ['Wood in good hands.', 'Furniture that exists only once.'],
            'l' => 'We make furniture, doors and fitted pieces to measure, from wood that shows the care taken.',
            't' => 'Wood remembers every touch. So we make each one count.',
            's' => ['Made-to-measure furniture|Tables, cupboards and shelves, exactly for your room.', 'Kitchens|Well-planned paths, honest materials, a precise fit.', 'Doors and windows|Newly built or gently restored.', 'Interior fitting|Walls, ceilings and floors that belong together.', 'Stairs|Craft you feel underfoot every day.', 'Restoration|Keeping old wood, with respect.'],
        ],
    ],
    'painting' => [
        'scenes' => ['swatches', 'easel', 'room', 'door', 'facade', 'folds'], 'palette' => null,
        'find' => 'malerbetrieb, anstreicher, tapezieren, lackierer, painter',
        'de' => [
            'h' => ['Farbe verändert alles.', 'Neue Farbe. Neues Gefühl.'],
            'l' => 'Wir streichen, tapezieren und gestalten Räume und Fassaden, mit ruhiger Hand und sauberen Kanten.',
            't' => 'Eine Wand ist die größte Fläche, die Sie jeden Tag ansehen.',
            's' => ['Innenräume|Wände und Decken, gleichmäßig und sauber abgesetzt.', 'Fassaden|Schutz vor Wetter und ein frischer Eindruck.', 'Tapeten|Von ruhig bis mutig, exakt verklebt.', 'Lackarbeiten|Türen, Heizkörper und Geländer mit glatter Oberfläche.', 'Bodenbeläge|Verlegt, geklebt und versiegelt.', 'Farbberatung|Muster an der Wand statt Raten auf der Karte.'],
        ],
        'en' => [
            'h' => ['Colour changes everything.', 'New colour. New feeling.'],
            'l' => 'We paint, paper and shape rooms and façades, with a steady hand and clean edges.',
            't' => 'A wall is the largest surface you look at every day.',
            's' => ['Interiors|Walls and ceilings, even and crisply edged.', 'Façades|Protection from the weather and a fresh impression.', 'Wallpaper|From calm to bold, hung exactly.', 'Lacquer work|Doors, radiators and railings with a smooth finish.', 'Flooring|Laid, glued and sealed.', 'Colour advice|Samples on the wall instead of guessing from a card.'],
        ],
    ],
    'roofing' => [
        'scenes' => ['roof', 'house', 'timber', 'beams', 'solar', 'city'], 'palette' => 'ton',
        'find' => 'dachdecker, spengler, dachsanierung, roofer',
        'de' => [
            'h' => ['Oben dicht. Unten sorglos.', 'Ein Dach fürs Leben.'],
            'l' => 'Wir decken, dämmen und reparieren Dächer, damit das Wetter bleibt, wo es hingehört.',
            't' => 'Ein gutes Dach vergisst man. Genau so soll es sein.',
            's' => ['Dacheindeckung|Ziegel, Schiefer oder Metall, fachgerecht verlegt.', 'Dachsanierung|Altes Dach, neue Substanz, bessere Dämmung.', 'Flachdach|Abdichtung, die auch in den Ecken hält.', 'Dachfenster|Mehr Licht unter dem Dach, sauber eingebunden.', 'Dachrinnen|Wasser, das dorthin läuft, wo es soll.', 'Reparatur|Sturmschäden und undichte Stellen, schnell gesichert.'],
        ],
        'en' => [
            'h' => ['Tight above. Carefree below.', 'A roof for life.'],
            'l' => 'We cover, insulate and repair roofs so the weather stays where it belongs.',
            't' => 'You forget a good roof. That is exactly the idea.',
            's' => ['Roof covering|Tiles, slate or metal, properly laid.', 'Roof renovation|Old roof, new substance, better insulation.', 'Flat roofs|Sealing that holds in the corners too.', 'Roof windows|More light under the roof, neatly fitted.', 'Gutters|Water that runs where it should.', 'Repairs|Storm damage and leaks, quickly secured.'],
        ],
    ],
    'construction' => [
        'scenes' => ['house', 'beams', 'timber', 'stairs', 'facade', 'layers'], 'palette' => 'beton',
        'find' => 'baufirma, hausbau, generalunternehmer, umbau, builder',
        'de' => [
            'h' => ['Wir bauen, was Sie vorhaben.', 'Solide gebaut. Sauber übergeben.'],
            'l' => 'Vom Fundament bis zum Rohbau und darüber hinaus: ein Team, klare Absprachen, ordentliche Baustellen.',
            't' => 'Auf einer guten Baustelle weiß jeder, was als Nächstes kommt.',
            's' => ['Rohbau|Fundament, Wände und Decken, präzise ausgeführt.', 'Umbau|Bestehendes verändern, ohne das Gute zu verlieren.', 'Anbau|Mehr Platz, der aussieht, als wäre er schon immer da.', 'Sanierung|Substanz sichern und auf heutigen Stand bringen.', 'Beton und Mauerwerk|Tragende Arbeit in sauberer Ausführung.', 'Außenanlagen|Wege, Mauern und Terrassen, die Bestand haben.'],
        ],
        'en' => [
            'h' => ['We build what you have in mind.', 'Solidly built. Cleanly handed over.'],
            'l' => 'From the foundations to the shell and beyond: one team, clear agreements, tidy sites.',
            't' => 'On a good building site everyone knows what comes next.',
            's' => ['Shell construction|Foundations, walls and ceilings, precisely built.', 'Conversions|Changing what is there without losing what is good.', 'Extensions|More space that looks as if it had always been there.', 'Renovation|Securing the substance and bringing it up to date.', 'Concrete and masonry|Load-bearing work, cleanly done.', 'Outdoor works|Paths, walls and terraces that last.'],
        ],
    ],
    'gardening' => [
        'scenes' => ['leaves', 'plant', 'stones', 'water', 'timber', 'layers'], 'palette' => 'tanne',
        'find' => 'gärtner, galabau, gartenbau, gartenpflege, gardener',
        'de' => [
            'h' => ['Ihr Garten in seiner besten Form.', 'Grün, das Freude macht.'],
            'l' => 'Wir legen Gärten an, pflegen sie durch das Jahr und machen aus Rasenflächen Lieblingsplätze.',
            't' => 'Was heute gepflanzt wird, spendet morgen Schatten.',
            's' => ['Gartengestaltung|Beete, Wege und Plätze, die zusammenpassen.', 'Gartenpflege|Schnitt, Düngung und Kontrolle im richtigen Moment.', 'Terrassen und Wege|Stein und Holz, sauber verlegt.', 'Bepflanzung|Pflanzen, die hier wirklich gern wachsen.', 'Baumpflege|Fachgerechter Schnitt für gesunde Bäume.', 'Bewässerung|Wasser zur richtigen Zeit am richtigen Ort.'],
        ],
        'en' => [
            'h' => ['Your garden at its very best.', 'Green that makes you happy.'],
            'l' => 'We lay out gardens, look after them through the year and turn lawns into favourite places.',
            't' => 'What is planted today gives shade tomorrow.',
            's' => ['Garden design|Beds, paths and seats that belong together.', 'Garden care|Pruning, feeding and checking at the right moment.', 'Terraces and paths|Stone and wood, neatly laid.', 'Planting|Plants that truly like growing here.', 'Tree care|Expert pruning for healthy trees.', 'Watering|Water at the right time in the right place.'],
        ],
    ],
    'garage' => [
        'scenes' => ['gears', 'copper', 'weights', 'cables', 'circle', 'spheres'], 'palette' => 'signal',
        'find' => 'autowerkstatt, mechaniker, reifenservice, tüv, kfz, mechanic',
        'de' => [
            'h' => ['Läuft. Und bleibt so.', 'Ihr Auto in guten Händen.'],
            'l' => 'Wir prüfen, reparieren und warten Fahrzeuge aller Marken. Vor jeder größeren Arbeit rufen wir Sie an.',
            't' => 'Erst nachsehen, dann schrauben.',
            's' => ['Inspektion|Nach Herstellervorgabe, mit Eintrag ins Serviceheft.', 'Reparatur|Von der Bremse bis zum Motor.', 'Reifen|Wechsel, Auswuchten und Einlagerung.', 'Hauptuntersuchung|Vorbereitung und Vorführung aus einer Hand.', 'Klimaanlage|Prüfen, reinigen und neu befüllen.', 'Unfallschäden|Instandsetzung und Hilfe bei der Abwicklung.'],
        ],
        'en' => [
            'h' => ['It runs. And keeps running.', 'Your car in good hands.'],
            'l' => 'We check, repair and service cars of every make. Before any larger job we give you a call.',
            't' => 'Look first, then reach for the spanner.',
            's' => ['Servicing|To the maker’s specification, entered in the service book.', 'Repairs|From the brakes to the engine.', 'Tyres|Changing, balancing and storage.', 'Roadworthiness test|Prepared and presented by us.', 'Air conditioning|Checked, cleaned and refilled.', 'Accident damage|Repairs and help with the paperwork.'],
        ],
    ],
    'timber-construction' => [
        'scenes' => ['timber', 'beams', 'roof', 'house', 'stairs', 'strands'], 'palette' => 'sand',
        'find' => 'zimmerer, zimmermann, holzhaus, dachstuhl, holzrahmenbau, carpenter',
        'de' => [
            'h' => ['Holz kann das.', 'Wir bauen, was trägt.'],
            'l' => 'Vom Dachstuhl bis zum ganzen Haus: Wir planen, richten auf und verarbeiten Holz so, dass es Generationen übersteht.',
            't' => 'Holz lebt. Darum lohnt es sich, es zu kennen.',
            's' => ['Dachstühle|Gerechnet, abgebunden und aufgerichtet.', 'Holzhäuser|Warm, trocken und zügig gebaut.', 'Aufstockung|Mehr Raum, ohne neue Fläche zu verbrauchen.', 'Gauben und Dachausbau|Licht und Platz unter dem Dach.', 'Carports und Terrassen|Draußen bauen mit Bestand.', 'Sanierung|Alte Balken prüfen, retten, ersetzen.'],
        ],
        'en' => [
            'h' => ['Timber can do that.', 'We build what carries.'],
            'l' => 'From roof frames to whole houses: we plan, raise and work timber so that it lasts for generations.',
            't' => 'Wood is alive. That is why it pays to know it.',
            's' => ['Roof frames|Calculated, cut and raised.', 'Timber houses|Warm, dry and built without delay.', 'Extra storeys|More room without using new land.', 'Dormers and lofts|Light and space under the roof.', 'Carports and decks|Outdoor building that lasts.', 'Restoration|Checking, saving or replacing old beams.'],
        ],
    ],
    'tiler' => [
        'scenes' => ['swatches', 'water', 'towels', 'stairs', 'room', 'arches'], 'palette' => 'petrol',
        'find' => 'fliesen, plattenleger, mosaik, naturstein verlegen, tiles',
        'de' => [
            'h' => ['Jede Fuge sitzt.', 'Flächen, die Freude machen.'],
            'l' => 'Wir verlegen Fliesen, Platten und Naturstein in Bad, Küche und draußen, exakt ausgerichtet und sauber abgedichtet.',
            't' => 'Man sieht die Fliese. Wir denken an das, was darunter liegt.',
            's' => ['Bäder|Vom Gäste-WC bis zum Wohnbad.', 'Bodengleiche Duschen|Sicher abgedichtet und leicht zu betreten.', 'Küchen|Böden und Rückwände, die viel aushalten.', 'Großformate|Wenig Fugen, viel Ruhe.', 'Terrassen und Balkone|Frostfest und mit richtigem Gefälle.', 'Reparatur|Einzelne Fliesen und Fugen erneuern.'],
        ],
        'en' => [
            'h' => ['Every joint in line.', 'Surfaces to enjoy.'],
            'l' => 'We lay tiles, slabs and natural stone in bathrooms, kitchens and outdoors, precisely aligned and properly sealed.',
            't' => 'You see the tile. We think about what lies beneath.',
            's' => ['Bathrooms|From guest toilet to spa bathroom.', 'Walk-in showers|Safely sealed and easy to enter.', 'Kitchens|Floors and splashbacks that take a lot.', 'Large formats|Few joints, much calm.', 'Terraces and balconies|Frostproof and with the right fall.', 'Repairs|Renewing single tiles and joints.'],
        ],
    ],
    'flooring' => [
        'scenes' => ['timber', 'room', 'furniture', 'stairs', 'strands', 'swatches'], 'palette' => 'ton',
        'find' => 'parkettleger, bodenbeläge, laminat, vinyl, teppichboden, estrich, floor',
        'de' => [
            'h' => ['Der Raum beginnt am Boden.', 'Gut gehen. Jeden Tag.'],
            'l' => 'Parkett, Vinyl, Teppich oder Linoleum: Wir beraten, bereiten den Untergrund vor und verlegen, was zu Ihrem Alltag passt.',
            't' => 'Auf keinem Möbelstück verbringt man so viel Zeit.',
            's' => ['Parkett|Neu verlegt oder abgeschliffen und geölt.', 'Vinyl und Linoleum|Robust, leise und pflegeleicht.', 'Teppichböden|Warm unter den Füßen, ruhig im Raum.', 'Estrich und Untergrund|Eben, trocken und tragfähig.', 'Treppen|Beläge, die sicher und schön sind.', 'Pflege|Reinigen, auffrischen, Schäden ausbessern.'],
        ],
        'en' => [
            'h' => ['The room starts at the floor.', 'Walk well. Every day.'],
            'l' => 'Parquet, vinyl, carpet or linoleum: we advise, prepare the ground and lay what suits your daily life.',
            't' => 'There is no piece of furniture you spend more time on.',
            's' => ['Parquet|Newly laid, or sanded and oiled.', 'Vinyl and linoleum|Hard-wearing, quiet and easy to clean.', 'Carpets|Warm underfoot and calm in the room.', 'Screed and subfloor|Level, dry and sound.', 'Stairs|Coverings that are safe and look good.', 'Care|Cleaning, refreshing and mending damage.'],
        ],
    ],
    'drywall' => [
        'scenes' => ['room', 'facade', 'door', 'stairs', 'layers', 'lamps'], 'palette' => 'beton',
        'find' => 'trockenbauer, rigips, akustikdecken, raumausbau, plasterboard',
        'de' => [
            'h' => ['Aus einem Raum werden zwei.', 'Schnell gebaut. Sauber fertig.'],
            'l' => 'Wir bauen Wände, Decken und Einbauten, die Räume neu ordnen, leise machen und bereit für den Einzug.',
            't' => 'Neue Räume brauchen keine neuen Häuser.',
            's' => ['Trennwände|Räume teilen, ohne die Statik zu berühren.', 'Abgehängte Decken|Platz für Licht, Leitungen und Ruhe.', 'Dachausbau|Aus dem Speicher wird ein Zimmer.', 'Schallschutz|Wände, hinter denen es leise bleibt.', 'Türen und Zargen|Passend eingebaut und ausgerichtet.', 'Spachteln|Glatte Flächen, bereit für den Maler.'],
        ],
        'en' => [
            'h' => ['One room becomes two.', 'Built fast. Finished clean.'],
            'l' => 'We build walls, ceilings and fittings that rearrange rooms, make them quiet and ready to move in.',
            't' => 'New rooms do not need new houses.',
            's' => ['Partition walls|Dividing rooms without touching the structure.', 'Suspended ceilings|Space for light, cables and calm.', 'Loft conversion|The attic becomes a room.', 'Sound insulation|Walls that keep things quiet.', 'Doors and frames|Fitted and aligned.', 'Filling|Smooth surfaces, ready for paint.'],
        ],
    ],
    'plasterer' => [
        'scenes' => ['facade', 'arches', 'folds', 'room', 'layers', 'stairs'], 'palette' => 'sand',
        'find' => 'gipser, verputzer, putz, stuck, wdvs, fassadendämmung, lehmputz, stucco',
        'de' => [
            'h' => ['Wände mit Charakter.', 'Putz, der lange schön bleibt.'],
            'l' => 'Wir verputzen innen und außen, dämmen Fassaden und stellen Stuck so her, wie er einmal gedacht war.',
            't' => 'Eine gute Wand bemerkt man, wenn das Licht darüberstreicht.',
            's' => ['Innenputz|Glatt, strukturiert oder aus Lehm.', 'Außenputz|Schutz und Gesicht des Hauses.', 'Fassadendämmung|Warm im Winter, kühl im Sommer.', 'Stuck|Profile und Rosetten, neu oder restauriert.', 'Altbausanierung|Feuchte und Risse richtig behandeln.', 'Farbige Putze|Töne, die aus dem Material kommen.'],
        ],
        'en' => [
            'h' => ['Walls with character.', 'Render that stays beautiful.'],
            'l' => 'We plaster inside and out, insulate facades and make stucco the way it was once meant to be.',
            't' => 'You notice a good wall when light grazes it.',
            's' => ['Interior plaster|Smooth, textured or made of clay.', 'Exterior render|The protection and the face of the house.', 'Facade insulation|Warm in winter, cool in summer.', 'Stucco|Mouldings and roses, new or restored.', 'Old buildings|Treating damp and cracks properly.', 'Coloured plaster|Shades that come from the material.'],
        ],
    ],
    'masonry' => [
        'scenes' => ['house', 'beams', 'layers', 'stairs', 'arches', 'facade'], 'palette' => 'ton',
        'find' => 'maurer, betonbauer, rohbau, mauerwerk, keller, bricklayer',
        'de' => [
            'h' => ['Stein auf Stein. Punktgenau.', 'Solide fängt unten an.'],
            'l' => 'Wir mauern, betonieren und schalen für Neubau, Anbau und Umbau, maßhaltig und auf dem kurzen Weg.',
            't' => 'Was gut gemauert ist, muss man nicht erklären.',
            's' => ['Rohbau|Vom Fundament bis zur letzten Decke.', 'Anbauten|Mehr Platz, passend zum Haus.', 'Durchbrüche|Neue Öffnungen, sicher abgefangen.', 'Keller und Abdichtung|Trockene Wände unter der Erde.', 'Sichtbeton|Kanten und Flächen, die man zeigen kann.', 'Mauern im Garten|Stützen, einfassen, abgrenzen.'],
        ],
        'en' => [
            'h' => ['Stone on stone. To the point.', 'Solid starts at the bottom.'],
            'l' => 'We lay bricks, pour concrete and build formwork for new builds, extensions and conversions, true to size.',
            't' => 'Good masonry needs no explaining.',
            's' => ['Structural shell|From the foundation to the last ceiling.', 'Extensions|More space that suits the house.', 'Openings|New doorways, safely supported.', 'Basements and sealing|Dry walls below ground.', 'Exposed concrete|Edges and surfaces worth showing.', 'Garden walls|To retain, frame and divide.'],
        ],
    ],
    'scaffolding' => [
        'scenes' => ['beams', 'facade', 'house', 'city', 'stairs', 'layers'], 'palette' => 'signal',
        'find' => 'gerüst, gerüstbauer, scaffold',
        'de' => [
            'h' => ['Sicher nach oben.', 'Wir stehen, bevor es losgeht.'],
            'l' => 'Wir liefern, bauen und prüfen Gerüste für Fassade, Dach und Industrie, damit andere sicher arbeiten können.',
            't' => 'Auf uns stehen alle anderen.',
            's' => ['Fassadengerüste|Für Putz, Farbe und Fenster.', 'Dachfanggerüste|Schutz für alle, die oben arbeiten.', 'Raumgerüste|Sicher arbeiten in großer Höhe.', 'Fahrgerüste|Beweglich und schnell aufgebaut.', 'Treppentürme|Bequeme Zugänge auf Zeit.', 'Wetterschutz|Dächer und Planen über der Baustelle.'],
        ],
        'en' => [
            'h' => ['Safely up.', 'We stand before the work starts.'],
            'l' => 'We deliver, build and check scaffolding for facades, roofs and industry so that others can work safely.',
            't' => 'Everyone else stands on us.',
            's' => ['Facade scaffolding|For render, paint and windows.', 'Roof protection|Safety for everyone working up there.', 'Interior scaffolding|Working safely at height.', 'Mobile towers|Easy to move and quick to build.', 'Stair towers|Comfortable access for a time.', 'Weather protection|Roofs and sheeting above the site.'],
        ],
    ],
    'metalwork' => [
        'scenes' => ['gears', 'copper', 'stairs', 'beams', 'facade', 'spheres'], 'palette' => 'beton',
        'find' => 'schlosser, metallbauer, schweißen, geländer, tore, stahlbau, schmiede, welding, locksmith workshop',
        'de' => [
            'h' => ['Stahl nach Maß.', 'Metall, das bleibt.'],
            'l' => 'Geländer, Tore, Treppen und Sonderteile: Wir entwerfen, schweißen und montieren, was genau an diese Stelle gehört.',
            't' => 'Metall verzeiht keine Ungenauigkeit. Wir auch nicht.',
            's' => ['Geländer|Innen und außen, schlicht oder verziert.', 'Treppen|Stahl allein oder mit Holz und Stein.', 'Tore und Zäune|Von Hand geöffnet oder mit Antrieb.', 'Überdachungen|Schutz vor dem Eingang oder der Terrasse.', 'Balkone|Angebaut, saniert oder erneuert.', 'Sonderanfertigungen|Einzelstücke nach Zeichnung oder Idee.'],
        ],
        'en' => [
            'h' => ['Steel made to measure.', 'Metal that lasts.'],
            'l' => 'Railings, gates, stairs and one-off parts: we design, weld and fit what belongs in exactly this place.',
            't' => 'Metal forgives no inaccuracy. Nor do we.',
            's' => ['Railings|Inside and out, plain or ornate.', 'Stairs|Steel alone, or with wood and stone.', 'Gates and fences|Opened by hand or by motor.', 'Canopies|Shelter for the entrance or terrace.', 'Balconies|Added, repaired or renewed.', 'One-off pieces|From a drawing or just an idea.'],
        ],
    ],
    'glazier' => [
        'scenes' => ['glasses', 'facade', 'door', 'water', 'room', 'lamps'], 'palette' => 'azur',
        'find' => 'glaser, glasscheibe, duschkabine, spiegel, glass',
        'de' => [
            'h' => ['Klar gesehen.', 'Glas, wohin Sie schauen.'],
            'l' => 'Wir schneiden, schleifen und setzen Glas für Fenster, Türen, Bäder und Möbel und ersetzen, was zerbrochen ist.',
            't' => 'Glas ist der einzige Baustoff, durch den man in die Zukunft blickt.',
            's' => ['Reparaturverglasung|Zerbrochene Scheiben ersetzen.', 'Isolierglas|Weniger Wärmeverlust, weniger Lärm.', 'Duschen aus Glas|Nach Maß und leicht zu reinigen.', 'Glastüren|Licht von Raum zu Raum.', 'Spiegel|Zugeschnitten, geschliffen, montiert.', 'Sicherheitsglas|Schutz für Haus und Geschäft.'],
        ],
        'en' => [
            'h' => ['Clearly seen.', 'Glass wherever you look.'],
            'l' => 'We cut, polish and fit glass for windows, doors, bathrooms and furniture, and replace what is broken.',
            't' => 'Glass is the only building material you can see the future through.',
            's' => ['Repairs|Replacing broken panes.', 'Insulating glass|Less heat lost, less noise.', 'Glass showers|Made to measure and easy to clean.', 'Glass doors|Light from room to room.', 'Mirrors|Cut, polished and fitted.', 'Safety glass|Protection for home and shop.'],
        ],
    ],
    'windows-doors' => [
        'scenes' => ['door', 'facade', 'house', 'room', 'timber', 'lamps'], 'palette' => 'tanne',
        'find' => 'fensterbau, haustüren, wintergarten, fensterbauer, conservatory',
        'de' => [
            'h' => ['Mehr Licht. Weniger Zug.', 'Der schönste Rahmen für Ihren Blick.'],
            'l' => 'Wir beraten zu Fenstern, Haustüren und Wintergärten, messen genau und bauen sauber ein.',
            't' => 'Ein gutes Fenster schließt leise und lässt viel herein.',
            's' => ['Fenster|Holz, Kunststoff oder Aluminium.', 'Haustüren|Sicher, gedämmt und einladend.', 'Innentüren|Passend zum Stil Ihres Hauses.', 'Schiebetüren|Drinnen und draußen verbinden.', 'Wintergärten|Ein Platz im Licht, das ganze Jahr.', 'Wartung|Einstellen, abdichten, Beschläge erneuern.'],
        ],
        'en' => [
            'h' => ['More light. Less draught.', 'The finest frame for your view.'],
            'l' => 'We advise on windows, front doors and conservatories, measure exactly and fit them cleanly.',
            't' => 'A good window closes quietly and lets a lot in.',
            's' => ['Windows|Timber, plastic or aluminium.', 'Front doors|Secure, insulated and inviting.', 'Interior doors|To suit the style of your house.', 'Sliding doors|Joining inside and out.', 'Conservatories|A place in the light, all year.', 'Maintenance|Adjusting, sealing and renewing fittings.'],
        ],
    ],
    'stonemason' => [
        'scenes' => ['stones', 'columns', 'arches', 'stairs', 'books', 'water'], 'palette' => 'tinte',
        'find' => 'bildhauer, grabmale, grabstein, naturstein, marmor, granit, gravestone',
        'de' => [
            'h' => ['In Stein gearbeitet.', 'Stein hat ein langes Gedächtnis.'],
            'l' => 'Wir arbeiten Naturstein für Haus, Garten und Friedhof, von der Küchenplatte bis zum Grabmal, das von einem Menschen erzählt.',
            't' => 'Wer in Stein schreibt, überlegt sich jedes Wort.',
            's' => ['Grabmale|Persönlich gestaltet, in Ruhe besprochen.', 'Arbeitsplatten|Naturstein für Küche und Bad.', 'Treppen und Böden|Beständig und jedes Stück einzigartig.', 'Fensterbänke|Nach Maß geschnitten und verlegt.', 'Restaurierung|Fassaden, Figuren und Portale erhalten.', 'Garten|Brunnen, Bänke und Mauern.'],
        ],
        'en' => [
            'h' => ['Worked in stone.', 'Stone has a long memory.'],
            'l' => 'We work natural stone for house, garden and cemetery, from the worktop to a memorial that tells of a person.',
            't' => 'Those who write in stone consider every word.',
            's' => ['Memorials|Personal in design, discussed in peace.', 'Worktops|Natural stone for kitchen and bathroom.', 'Stairs and floors|Enduring, and every piece unique.', 'Window sills|Cut to size and fitted.', 'Restoration|Preserving facades, figures and portals.', 'Garden|Fountains, benches and walls.'],
        ],
    ],
    'stove-builder' => [
        'scenes' => ['lamps', 'room', 'timber', 'stones', 'house', 'furniture'], 'palette' => 'kupfer',
        'find' => 'kachelofen, kaminofen, ofenbauer, ofensetzer, fireplace',
        'de' => [
            'h' => ['Wärme, um die man sich versammelt.', 'Das Feuer kommt nach Hause.'],
            'l' => 'Wir planen und bauen Kachelöfen, Kamine und Herde, die zum Raum passen und verlässlich heizen.',
            't' => 'Niemand sitzt gern um einen Heizkörper.',
            's' => ['Kachelöfen|Gemauert, gesetzt und lange warm.', 'Kaminöfen|Auswahl, Anschluss und Einweisung.', 'Offene Kamine|Neu gebaut oder auf Stand gebracht.', 'Pelletöfen|Komfortabel heizen mit Holz.', 'Herde|Kochen und heizen auf einem Feuer.', 'Wartung|Reinigen, abdichten, Teile ersetzen.'],
        ],
        'en' => [
            'h' => ['Warmth to gather around.', 'Bringing the fire home.'],
            'l' => 'We plan and build tiled stoves, fireplaces and ranges that suit the room and heat reliably.',
            't' => 'Nobody likes sitting around a radiator.',
            's' => ['Tiled stoves|Built by hand and warm for hours.', 'Wood stoves|Choice, connection and instruction.', 'Open fireplaces|Newly built or brought up to date.', 'Pellet stoves|Comfortable heating with wood.', 'Ranges|Cooking and heating on one fire.', 'Maintenance|Cleaning, sealing and replacing parts.'],
        ],
    ],
    'chimney-sweep' => [
        'scenes' => ['roof', 'house', 'city', 'copper', 'layers', 'door'], 'palette' => 'tinte',
        'find' => 'kaminkehrer, feuerstättenschau, rauchmelder, chimney',
        'de' => [
            'h' => ['Glück bringen wir gern mit.', 'Sauber heizen. Sicher wohnen.'],
            'l' => 'Wir kehren, messen und beraten rund um Feuerstätten, Abgas und Energie, damit Ihr Zuhause sicher und sparsam bleibt.',
            't' => 'Ein freier Schornstein ist die leiseste Form von Sicherheit.',
            's' => ['Kehrarbeiten|Schornstein und Rauchrohr gereinigt.', 'Messungen|Abgaswerte geprüft und erklärt.', 'Abnahme|Neue Feuerstätten sicher in Betrieb.', 'Energieberatung|Wo das Haus Wärme verliert.', 'Rauchwarnmelder|Montage und jährliche Prüfung.', 'Lüftung|Anlagen prüfen und reinigen.'],
        ],
        'en' => [
            'h' => ['Good luck comes with us.', 'Clean heating. Safe living.'],
            'l' => 'We sweep, measure and advise on fireplaces, flues and energy so that your home stays safe and economical.',
            't' => 'A clear chimney is the quietest kind of safety.',
            's' => ['Sweeping|Chimney and flue pipe cleaned.', 'Measurements|Emissions checked and explained.', 'Approval|New stoves put into service safely.', 'Energy advice|Where the house loses heat.', 'Smoke alarms|Fitting and yearly checks.', 'Ventilation|Checking and cleaning systems.'],
        ],
    ],
    'solar' => [
        'scenes' => ['solar', 'roof', 'house', 'city', 'cables', 'leaves'], 'palette' => 'weizen',
        'find' => 'solaranlage, solarteur, pv-anlage, stromspeicher, balkonkraftwerk, wallbox, solar panels',
        'de' => [
            'h' => ['Ihr Dach kann mehr.', 'Strom, der oben beginnt.'],
            'l' => 'Wir planen und bauen Solaranlagen mit Speicher und Ladepunkt, abgestimmt auf Dach, Verbrauch und Pläne.',
            't' => 'Die Sonne schickt keine Rechnung. Wir schon, aber nur einmal.',
            's' => ['Photovoltaik|Module passend zu Dach und Verbrauch.', 'Stromspeicher|Mittags sammeln, abends nutzen.', 'Ladestationen|Das Auto lädt vom eigenen Dach.', 'Solarthermie|Warmes Wasser aus Sonnenwärme.', 'Anmeldung|Wir kümmern uns um Netz und Papiere.', 'Wartung|Prüfen, reinigen, Erträge im Blick.'],
        ],
        'en' => [
            'h' => ['Your roof can do more.', 'Power that starts at the top.'],
            'l' => 'We plan and build solar systems with storage and charging, matched to roof, use and plans.',
            't' => 'The sun sends no bill. We do, but only once.',
            's' => ['Photovoltaics|Panels to suit roof and consumption.', 'Battery storage|Collect at noon, use in the evening.', 'Charging points|The car charges from your own roof.', 'Solar heating|Hot water from the sun.', 'Registration|We handle the grid and the paperwork.', 'Maintenance|Checking, cleaning and watching yields.'],
        ],
    ],
    'air-conditioning' => [
        'scenes' => ['facade', 'water', 'room', 'ribbons', 'servers', 'copper'], 'palette' => 'azur',
        'find' => 'klimaanlage, kältetechnik, kühlung, lüftungsbau, wärmepumpe, hvac',
        'de' => [
            'h' => ['Kühler Kopf, das ganze Jahr.', 'Gutes Klima ist machbar.'],
            'l' => 'Wir planen, montieren und warten Klima- und Kälteanlagen für Wohnungen, Büros, Läden und Betriebe.',
            't' => 'Das beste Klimagerät ist das, das man nicht hört.',
            's' => ['Klimageräte|Leise Kühlung für Wohnung und Büro.', 'Gewerbekälte|Kühlräume und Theken, die verlässlich laufen.', 'Lüftung|Frische Luft ohne offenes Fenster.', 'Wärmepumpen|Heizen und kühlen mit einem Gerät.', 'Wartung|Hygienisch, dicht und sparsam.', 'Reparatur|Fehler finden, Teile tauschen, weiterlaufen.'],
        ],
        'en' => [
            'h' => ['A cool head, all year.', 'A good climate is doable.'],
            'l' => 'We plan, fit and service air conditioning and refrigeration for homes, offices, shops and businesses.',
            't' => 'The best air conditioner is the one you do not hear.',
            's' => ['Air conditioning|Quiet cooling for home and office.', 'Commercial refrigeration|Cold rooms and counters that keep running.', 'Ventilation|Fresh air without an open window.', 'Heat pumps|Heating and cooling with one unit.', 'Maintenance|Hygienic, tight and economical.', 'Repairs|Finding faults and replacing parts.'],
        ],
    ],
    'blinds' => [
        'scenes' => ['facade', 'house', 'folds', 'room', 'door', 'lamps'], 'palette' => 'zitrone',
        'find' => 'rolladen, jalousien, markisen, insektenschutz, garagentore, awnings, shutters',
        'de' => [
            'h' => ['Schatten nach Wunsch.', 'Sonne, so viel Sie möchten.'],
            'l' => 'Rollläden, Markisen und Jalousien nach Maß, sauber montiert und auf Wunsch elektrisch gesteuert.',
            't' => 'Ein guter Sommerabend beginnt mit gutem Schatten.',
            's' => ['Rollläden|Dunkel, sicher und gut gedämmt.', 'Markisen|Schatten für Terrasse und Balkon.', 'Raffstores|Licht lenken, Hitze draußen lassen.', 'Insektenschutz|Offene Fenster, ruhige Nächte.', 'Antriebe|Nachrüsten und bequem steuern.', 'Reparatur|Gurte, Lamellen und Motoren.'],
        ],
        'en' => [
            'h' => ['Shade as you like it.', 'Sun, as much as you want.'],
            'l' => 'Shutters, awnings and blinds made to measure, cleanly fitted and motorised if you wish.',
            't' => 'A good summer evening starts with good shade.',
            's' => ['Roller shutters|Dark, secure and well insulated.', 'Awnings|Shade for terrace and balcony.', 'External blinds|Guiding light and keeping heat out.', 'Insect screens|Open windows, quiet nights.', 'Motors|Retrofitted and easy to control.', 'Repairs|Straps, slats and motors.'],
        ],
    ],
    'upholstery' => [
        'scenes' => ['folds', 'furniture', 'room', 'swatches', 'lamps', 'shelf'], 'palette' => 'rose',
        'find' => 'raumausstatter, polsterer, gardinen, vorhänge, polstern, curtains',
        'de' => [
            'h' => ['Stoffe machen Räume weich.', 'Ihr Sessel hat noch viel vor.'],
            'l' => 'Wir polstern, nähen und richten ein: Möbel, Vorhänge, Böden und Wände, aufeinander abgestimmt.',
            't' => 'Ein guter Stuhl verdient ein zweites Leben.',
            's' => ['Polstern|Lieblingsstücke neu aufgebaut und bezogen.', 'Vorhänge|Beraten, genäht und aufgehängt.', 'Sonnenschutz|Plissees, Rollos und Flächenvorhänge.', 'Bodenbeläge|Teppich, Vinyl und Designböden.', 'Tapeten|Muster und Strukturen für die Wand.', 'Wohnberatung|Wir kommen mit Stoffen zu Ihnen.'],
        ],
        'en' => [
            'h' => ['Fabric makes rooms soft.', 'Your armchair has plans.'],
            'l' => 'We upholster, sew and furnish: furniture, curtains, floors and walls that belong together.',
            't' => 'A good chair deserves a second life.',
            's' => ['Upholstery|Favourite pieces rebuilt and covered.', 'Curtains|Advised, sewn and hung.', 'Window shades|Pleated, roller and panel blinds.', 'Floor coverings|Carpet, vinyl and design floors.', 'Wallpaper|Patterns and textures for the wall.', 'Home visits|We bring the fabrics to you.'],
        ],
    ],
    'pool-builder' => [
        'scenes' => ['water', 'stones', 'towels', 'leaves', 'house', 'stairs'], 'palette' => 'azur',
        'find' => 'schwimmbad, poolbauer, schwimmteich, whirlpool, swimming pool',
        'de' => [
            'h' => ['Ihr eigenes Blau.', 'Der Sommer wohnt jetzt hier.'],
            'l' => 'Wir bauen Pools und Naturbecken, die zum Garten passen, und kümmern uns um Technik, Pflege und Wasser.',
            't' => 'Morgens die erste Bahn, abends die Füße im Wasser.',
            's' => ['Poolbau|Vom Aushub bis zum ersten Sprung.', 'Naturpools|Klares Wasser, biologisch gereinigt.', 'Technik|Filter, Heizung und Steuerung.', 'Abdeckungen|Sicher, warm und sauber.', 'Sanierung|Alte Becken dicht und schön.', 'Pflege|Öffnen, warten, winterfest machen.'],
        ],
        'en' => [
            'h' => ['A blue of your own.', 'Summer lives here now.'],
            'l' => 'We build pools and natural basins that suit the garden and take care of technology, upkeep and water.',
            't' => 'First lap in the morning, feet in the water at night.',
            's' => ['Pool construction|From excavation to the first dive.', 'Natural pools|Clear water, cleaned biologically.', 'Technology|Filters, heating and controls.', 'Covers|Safe, warm and clean.', 'Renovation|Old basins made tight and beautiful.', 'Care|Opening, servicing and winterising.'],
        ],
    ],
    'earthworks' => [
        'scenes' => ['layers', 'stones', 'timber', 'city', 'beams', 'bridge'], 'palette' => 'signal',
        'find' => 'tiefbau, bagger, abriss, abbruchunternehmen, aushub, excavator',
        'de' => [
            'h' => ['Platz für Neues.', 'Wir bewegen Erde.'],
            'l' => 'Wir graben, brechen ab, verfüllen und entsorgen, mit passenden Maschinen und Blick für die Nachbarschaft.',
            't' => 'Vor jedem Haus steht ein sauberes Loch.',
            's' => ['Aushub|Baugruben, Keller und Leitungsgräben.', 'Abbruch|Gebäude geordnet zurückgebaut.', 'Entsorgung|Getrennt, dokumentiert und abgefahren.', 'Kanal und Leitungen|Hausanschlüsse und Entwässerung.', 'Verfüllen und Verdichten|Tragfähig für alles Weitere.', 'Geländearbeiten|Höhen, Böschungen und Zufahrten.'],
        ],
        'en' => [
            'h' => ['Room for something new.', 'We move earth.'],
            'l' => 'We dig, demolish, fill and dispose, with the right machines and an eye for the neighbours.',
            't' => 'Before every house comes a clean hole.',
            's' => ['Excavation|Pits, basements and trenches.', 'Demolition|Buildings taken down in order.', 'Disposal|Sorted, documented and taken away.', 'Drains and pipes|House connections and drainage.', 'Filling and compacting|Sound for whatever follows.', 'Groundworks|Levels, slopes and driveways.'],
        ],
    ],
    'paving' => [
        'scenes' => ['stones', 'layers', 'city', 'arches', 'stairs', 'bridge'], 'palette' => 'beton',
        'find' => 'pflasterer, hofeinfahrt, asphalt, straßenbauer, driveway',
        'de' => [
            'h' => ['Wege, auf denen man gern ankommt.', 'Fest unter den Füßen.'],
            'l' => 'Wir pflastern Höfe, Wege und Einfahrten und bauen Flächen, die Last und Wetter aushalten.',
            't' => 'Ein guter Weg zeigt, wo es langgeht.',
            's' => ['Einfahrten|Eben, tragfähig und gut entwässert.', 'Wege und Terrassen|Naturstein, Klinker oder Beton.', 'Höfe und Parkplätze|Flächen für Lasten und Verkehr.', 'Asphalt|Neu gebaut oder ausgebessert.', 'Randsteine|Saubere Kanten, die halten.', 'Entwässerung|Regen läuft dahin, wo er soll.'],
        ],
        'en' => [
            'h' => ['Paths that welcome you.', 'Firm underfoot.'],
            'l' => 'We pave yards, paths and drives and build surfaces that stand up to load and weather.',
            't' => 'A good path shows the way.',
            's' => ['Driveways|Level, sound and well drained.', 'Paths and terraces|Natural stone, brick or concrete.', 'Yards and car parks|Surfaces for loads and traffic.', 'Asphalt|Newly laid or repaired.', 'Kerbs|Clean edges that hold.', 'Drainage|Rain goes where it should.'],
        ],
    ],
    'bodyshop' => [
        'scenes' => ['spheres', 'circle', 'copper', 'gears', 'swatches', 'ribbons'], 'palette' => 'rubin',
        'find' => 'karosseriebau, autolackierer, unfallreparatur, smart repair, beulendoktor, car body',
        'de' => [
            'h' => ['Als wäre nichts gewesen.', 'Glatt. Glänzend. Wie neu.'],
            'l' => 'Wir richten Karosserien, bessern Lack aus und helfen nach einem Unfall, den Überblick zu behalten.',
            't' => 'Der schönste Lackschaden ist der, den man nicht mehr findet.',
            's' => ['Unfallreparatur|Instand gesetzt nach Herstellervorgaben.', 'Lackierung|Einzelne Teile oder das ganze Fahrzeug.', 'Kleine Schäden|Kratzer und Dellen gezielt behoben.', 'Scheiben|Steinschlag reparieren, Glas tauschen.', 'Oldtimer|Blech und Lack mit Geduld.', 'Versicherung|Wir helfen bei Unterlagen und Abwicklung.'],
        ],
        'en' => [
            'h' => ['As if nothing happened.', 'Smooth. Glossy. Like new.'],
            'l' => 'We straighten bodywork, repair paint and help you keep track after an accident.',
            't' => 'The best paint damage is the one you can no longer find.',
            's' => ['Accident repair|Restored to the maker\'s guidelines.', 'Painting|Single parts or the whole vehicle.', 'Small damage|Scratches and dents mended precisely.', 'Glass|Repairing chips and replacing screens.', 'Classic cars|Metal and paint, with patience.', 'Insurance|We help with papers and handling.'],
        ],
    ],
    'tailor' => [
        'scenes' => ['folds', 'strands', 'swatches', 'books', 'room', 'lamps'], 'palette' => 'pflaume',
        'find' => 'maßschneider, änderungsschneiderei, schneider, nähen, brautkleid ändern, dressmaker',
        'de' => [
            'h' => ['Sitzt.', 'Kleidung, die auf Sie gewartet hat.'],
            'l' => 'Wir ändern, reparieren und nähen nach Maß, damit Kleidung passt und lange getragen wird.',
            't' => 'Gute Kleidung merkt man daran, dass man sie vergisst.',
            's' => ['Änderungen|Kürzen, enger, weiter, länger.', 'Maßanfertigung|Von der ersten Skizze bis zur Anprobe.', 'Brautmode|Mit Ruhe und mehreren Terminen angepasst.', 'Reparaturen|Reißverschlüsse, Säume und Futter.', 'Vorhänge und Wohnen|Kissen, Decken und Gardinen.', 'Leder und Pelz|Sorgfältig ausgebessert.'],
        ],
        'en' => [
            'h' => ['A perfect fit.', 'Clothes that waited for you.'],
            'l' => 'We alter, repair and sew to measure so that clothes fit and are worn for a long time.',
            't' => 'You recognise good clothes when you forget them.',
            's' => ['Alterations|Shorter, tighter, wider, longer.', 'Made to measure|From the first sketch to the fitting.', 'Bridal wear|Adjusted calmly over several fittings.', 'Repairs|Zips, hems and linings.', 'Curtains and home|Cushions, covers and drapes.', 'Leather and fur|Mended with care.'],
        ],
    ],
    'shoemaker' => [
        'scenes' => ['strands', 'timber', 'shelf', 'circle', 'copper', 'folds'], 'palette' => 'kupfer',
        'find' => 'schuster, schuhreparatur, schlüsselkopien, sattler, cobbler',
        'de' => [
            'h' => ['Noch viele Schritte.', 'Gute Schuhe verdienen Pflege.'],
            'l' => 'Wir besohlen, nähen und pflegen Schuhe und Taschen, damit Lieblingsstücke Lieblingsstücke bleiben.',
            't' => 'Ein Schuh wird erst mit den Jahren Ihr Schuh.',
            's' => ['Absätze und Sohlen|Erneuert, passend zum Schuh.', 'Nähte und Reißverschlüsse|Fest und unauffällig repariert.', 'Lederpflege|Reinigen, nähren, auffrischen.', 'Taschen und Gürtel|Henkel, Schnallen und Löcher.', 'Weiten und Anpassen|Damit nichts mehr drückt.', 'Maßschuhe|Auf Ihren Leisten gearbeitet.'],
        ],
        'en' => [
            'h' => ['Many more steps.', 'Good shoes deserve care.'],
            'l' => 'We resole, stitch and care for shoes and bags so that favourites stay favourites.',
            't' => 'A shoe only becomes yours over the years.',
            's' => ['Heels and soles|Renewed to suit the shoe.', 'Seams and zips|Repaired firmly and discreetly.', 'Leather care|Cleaned, fed and refreshed.', 'Bags and belts|Handles, buckles and holes.', 'Stretching|So that nothing pinches.', 'Bespoke shoes|Made on your own last.'],
        ],
    ],
    'goldsmith' => [
        'scenes' => ['spheres', 'copper', 'strands', 'folds', 'glasses', 'ribbons'], 'palette' => 'weizen',
        'find' => 'goldschmied, trauringe, juwelier werkstatt, schmuckdesign, wedding rings',
        'de' => [
            'h' => ['Schmuck mit Ihrer Geschichte.', 'Aus Gold. Für jemanden.'],
            'l' => 'Wir entwerfen und fertigen Schmuckstücke von Hand, vom Trauring bis zum Erbstück, das wieder getragen wird.',
            't' => 'Schmuck ist klein. Was er bedeutet, ist es nicht.',
            's' => ['Trauringe|Gemeinsam entworfen, für zwei gemacht.', 'Einzelanfertigung|Aus Ihrer Idee wird ein Stück.', 'Umarbeitung|Erbstücke in neuer Form.', 'Reparatur|Fassungen, Ketten und Verschlüsse.', 'Perlen und Steine|Neu gefädelt, neu gefasst.', 'Gravur|Ein Wort, ein Datum, ein Zeichen.'],
        ],
        'en' => [
            'h' => ['Jewellery with your story.', 'In gold. For someone.'],
            'l' => 'We design and make jewellery by hand, from wedding rings to heirlooms that are worn again.',
            't' => 'Jewellery is small. What it means is not.',
            's' => ['Wedding rings|Designed together, made for two.', 'One-off pieces|Your idea becomes an object.', 'Remodelling|Heirlooms in a new form.', 'Repairs|Settings, chains and clasps.', 'Pearls and stones|Restrung and reset.', 'Engraving|A word, a date, a sign.'],
        ],
    ],
    'watchmaker' => [
        'scenes' => ['gears', 'circle', 'spheres', 'copper', 'lens', 'books'], 'palette' => 'nacht',
        'find' => 'uhren, uhrenreparatur, uhrenservice, clock repair',
        'de' => [
            'h' => ['Zeit in guten Händen.', 'Damit sie weitergeht.'],
            'l' => 'Wir warten und reparieren mechanische und elektronische Uhren, vom Erbstück bis zur Alltagsuhr.',
            't' => 'Eine alte Uhr geht nicht nach. Sie braucht nur Zuwendung.',
            's' => ['Revision|Zerlegt, gereinigt, geölt, eingestellt.', 'Batteriewechsel|Mit Prüfung der Dichtungen.', 'Glas und Gehäuse|Poliert oder ersetzt.', 'Bänder|Leder, Metall und Textil.', 'Großuhren|Wand- und Standuhren, auch bei Ihnen.', 'Ersatzteile|Beschafft oder angefertigt.'],
        ],
        'en' => [
            'h' => ['Time in good hands.', 'To keep it going.'],
            'l' => 'We service and repair mechanical and electronic watches, from heirlooms to everyday pieces.',
            't' => 'An old watch is not slow. It only wants attention.',
            's' => ['Overhaul|Taken apart, cleaned, oiled and set.', 'Battery change|With a check of the seals.', 'Crystal and case|Polished or replaced.', 'Straps|Leather, metal and textile.', 'Clocks|Wall and longcase clocks, also at your home.', 'Parts|Sourced or made.'],
        ],
    ],
    'signs' => [
        'scenes' => ['swatches', 'facade', 'ribbons', 'lamps', 'phone', 'door'], 'palette' => 'signal',
        'find' => 'schilder, beschriftung, folierung, fahrzeugbeschriftung, leuchtreklame, sign maker',
        'de' => [
            'h' => ['Gesehen werden.', 'Ihr Name, groß und klar.'],
            'l' => 'Wir gestalten, drucken und montieren Schilder, Beschriftungen und Leuchtwerbung, die man im Vorbeigehen versteht.',
            't' => 'Ein Schild hat drei Sekunden Zeit.',
            's' => ['Schilder|Für Eingang, Büro und Baustelle.', 'Fahrzeugbeschriftung|Ihr Auto spricht unterwegs für Sie.', 'Leuchtwerbung|Sichtbar auch nach Feierabend.', 'Schaufenster|Folien, die neugierig machen.', 'Leitsysteme|Besucher finden ohne Fragen hin.', 'Banner und Fahnen|Für Messe, Fest und Aktion.'],
        ],
        'en' => [
            'h' => ['Be seen.', 'Your name, large and clear.'],
            'l' => 'We design, print and fit signs, lettering and illuminated advertising that people grasp in passing.',
            't' => 'A sign has three seconds.',
            's' => ['Signs|For entrance, office and site.', 'Vehicle lettering|Your car speaks for you on the road.', 'Illuminated signs|Visible after hours too.', 'Shop windows|Films that make people curious.', 'Wayfinding|Visitors find their way without asking.', 'Banners and flags|For fairs, feasts and campaigns.'],
        ],
    ],
];
