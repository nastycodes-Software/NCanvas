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
    'manufacturing' => [
        'scenes' => ['gears', 'robot', 'copper', 'spheres', 'timber', 'ribbons'], 'palette' => null,
        'find' => 'produktion, fabrik, maschinenbau, hersteller, factory',
        'de' => [
            'h' => ['Präzision in Serie.', 'Teile, auf die Verlass ist.'],
            'l' => 'Wir fertigen Bauteile und Baugruppen nach Zeichnung, vom ersten Muster bis zur laufenden Serie.',
            't' => 'Präzision ist, wenn das tausendste Teil aussieht wie das erste.',
            's' => ['Drehen und Fräsen|Enge Toleranzen in Metall und Kunststoff.', 'Blechbearbeitung|Schneiden, biegen und fügen.', 'Schweißen|Saubere Nähte, dokumentiert geprüft.', 'Montage|Baugruppen, fertig zum Einbau.', 'Qualitätsprüfung|Messen, protokollieren, freigeben.', 'Kleinserien|Auch wenige Stück mit voller Sorgfalt.'],
        ],
        'en' => [
            'h' => ['Precision in series.', 'Parts you can rely on.'],
            'l' => 'We make parts and assemblies to drawing, from the first sample to full production.',
            't' => 'Precision is when the thousandth part looks like the first.',
            's' => ['Turning and milling|Tight tolerances in metal and plastic.', 'Sheet metal|Cutting, bending and joining.', 'Welding|Clean seams, tested and documented.', 'Assembly|Units ready to install.', 'Quality control|Measure, record, release.', 'Small batches|Even a few pieces get our full care.'],
        ],
    ],
    'logistics' => [
        'scenes' => ['parcels', 'city', 'bridge', 'layers', 'laptop', 'facade'], 'palette' => null,
        'find' => 'lager, fulfillment, supply chain, warehouse',
        'de' => [
            'h' => ['Kommt an. Wie versprochen.', 'Wir bewegen, was wichtig ist.'],
            'l' => 'Transport, Lager und Versand aus einer Hand, mit klaren Wegen und kurzen Rückfragen.',
            't' => 'Logistik ist gut, wenn niemand warten muss.',
            's' => ['Transport|Direkt und zuverlässig ans Ziel.', 'Lagerung|Übersichtlich, trocken und gesichert.', 'Kommissionierung|Das Richtige in der richtigen Menge.', 'Versand|Verpacken, etikettieren, übergeben.', 'Zoll|Papiere, die beim ersten Mal stimmen.', 'Sendungsverfolgung|Jederzeit wissen, wo etwas ist.'],
        ],
        'en' => [
            'h' => ['It arrives. As promised.', 'We move what matters.'],
            'l' => 'Transport, storage and dispatch together, with clear routes and quick answers.',
            't' => 'Logistics is good when nobody has to wait.',
            's' => ['Transport|Direct and reliable, right to the destination.', 'Storage|Orderly, dry and secure.', 'Picking|The right thing in the right quantity.', 'Dispatch|Pack, label, hand over.', 'Customs|Papers that are right the first time.', 'Tracking|Always knowing where things are.'],
        ],
    ],
    'automation' => [
        'scenes' => ['robot', 'gears', 'cables', 'servers', 'ribbons', 'copper'], 'palette' => null,
        'find' => 'robotik, sps, steuerungstechnik, robotics',
        'de' => [
            'h' => ['Maschinen, die zusammenspielen.', 'Abläufe, die von selbst laufen.'],
            'l' => 'Wir automatisieren Fertigung und Handhabung: vom einzelnen Arbeitsplatz bis zur verketteten Linie.',
            't' => 'Automatisierung lohnt sich dort, wo Menschen Besseres zu tun haben.',
            's' => ['Robotik|Greifen, Fügen und Palettieren mit System.', 'Steuerungstechnik|Programme, die auch der Nächste versteht.', 'Bildverarbeitung|Fehler sehen, bevor sie weiterwandern.', 'Schaltschrankbau|Geplant, gebaut und geprüft.', 'Anlagenmodernisierung|Neue Steuerung für bewährte Mechanik.', 'Service|Wartung und Hilfe bei Störungen.'],
        ],
        'en' => [
            'h' => ['Machines that play together.', 'Processes that run themselves.'],
            'l' => 'We automate production and handling: from a single workstation to a linked line.',
            't' => 'Automation pays where people have better things to do.',
            's' => ['Robotics|Gripping, joining and palletising with a system.', 'Control systems|Programs the next person will understand too.', 'Machine vision|Seeing faults before they travel on.', 'Control cabinets|Planned, built and tested.', 'Modernisation|New controls for proven mechanics.', 'Service|Maintenance and help with faults.'],
        ],
    ],
    'taxi' => [
        'scenes' => ['city', 'bridge', 'door', 'facade', 'arches', 'stairs'], 'palette' => 'zitrone',
        'find' => 'chauffeur, flughafentransfer, krankenfahrten, mietwagen mit fahrer, cab',
        'de' => [
            'h' => ['Einsteigen. Ankommen.', 'Wir fahren Sie.'],
            'l' => 'Pünktlich, freundlich und zum richtigen Preis: Wir bringen Sie zum Bahnhof, zum Arzt oder nach Hause.',
            't' => 'Der angenehmste Weg ist der, um den man sich nicht kümmern muss.',
            's' => ['Stadtfahrten|Schnell bestellt und schnell da.', 'Flughafentransfer|Zur vereinbarten Zeit, auch mitten in der Nacht.', 'Krankenfahrten|Zur Behandlung und wieder zurück.', 'Großraumtaxi|Platz für Gruppen und viel Gepäck.', 'Kurierfahrten|Eiliges kommt direkt ans Ziel.', 'Firmenkunden|Fahrten auf Rechnung, einfach abgerechnet.'],
        ],
        'en' => [
            'h' => ['Get in. Arrive.', 'We will drive you.'],
            'l' => 'On time, friendly and fairly priced: we take you to the station, to the doctor or home.',
            't' => 'The best journey is the one you need not think about.',
            's' => ['Around town|Quickly ordered, quickly there.', 'Airport transfers|At the agreed time, even in the middle of the night.', 'Medical journeys|To your treatment and back.', 'Large taxis|Room for groups and plenty of luggage.', 'Courier runs|Urgent things go straight there.', 'Business customers|Journeys on account, simply billed.'],
        ],
    ],
    'metal-processing' => [
        'scenes' => ['gears', 'copper', 'lens', 'robot', 'spheres', 'layers'], 'palette' => 'beton',
        'find' => 'cnc, drehen, fräsen, zerspanung, lohnfertigung, laserschneiden, machining',
        'de' => [
            'h' => ['Auf den Hundertstel.', 'Aus Zeichnung wird Teil.'],
            'l' => 'Wir drehen, fräsen und bearbeiten Metall, vom Einzelstück bis zur Serie.',
            't' => 'Präzision ist, wenn es beim ersten Mal passt.',
            's' => ['CNC-Fräsen|Komplexe Formen in einer Aufspannung.', 'CNC-Drehen|Runde Teile mit engen Toleranzen.', 'Prototypen|Schnell vom Modell zum Muster.', 'Serienfertigung|Gleichbleibend gut, Stück für Stück.', 'Oberflächen|Veredelt nach Ihren Vorgaben.', 'Messtechnik|Geprüft und dokumentiert.'],
        ],
        'en' => [
            'h' => ['To the hundredth.', 'From drawing to part.'],
            'l' => 'We turn, mill and machine metal, from single pieces to series.',
            't' => 'Precision is when it fits the first time.',
            's' => ['CNC milling|Complex shapes in one set-up.', 'CNC turning|Round parts with tight tolerances.', 'Prototypes|Fast from model to sample.', 'Series production|Consistently good, piece by piece.', 'Surfaces|Finished to your specification.', 'Measuring|Checked and documented.'],
        ],
    ],
    'plastics' => [
        'scenes' => ['spheres', 'layers', 'folds', 'robot', 'swatches', 'gears'], 'palette' => 'petrol',
        'find' => 'spritzguss, kunststoff, 3d druck, additive fertigung, formenbau, injection moulding',
        'de' => [
            'h' => ['Form folgt Material.', 'Leicht, fest, in Serie.'],
            'l' => 'Wir entwickeln und fertigen Kunststoffteile, vom ersten Muster bis zum laufenden Bedarf.',
            't' => 'Gute Teile fallen im Gerät nicht auf. Schlechte schon.',
            's' => ['Entwicklung|Vom Bauteil her gedacht.', 'Werkzeugbau|Formen, die lange halten.', 'Spritzguss|Wiederholgenau in großer Zahl.', '3D-Druck|Muster und kleine Serien.', 'Montage|Baugruppen aus einer Hand.', 'Materialberatung|Der passende Werkstoff, auch recycelt.'],
        ],
        'en' => [
            'h' => ['Form follows material.', 'Light, strong, in series.'],
            'l' => 'We develop and make plastic parts, from the first sample to regular supply.',
            't' => 'Good parts go unnoticed in a device. Bad ones do not.',
            's' => ['Development|Thinking from the part outwards.', 'Toolmaking|Moulds that last.', 'Injection moulding|Repeatable in large numbers.', '3D printing|Samples and small series.', 'Assembly|Complete units from one source.', 'Material advice|The right material, recycled too.'],
        ],
    ],
    'packaging' => [
        'scenes' => ['parcels', 'folds', 'swatches', 'layers', 'shelf', 'ribbons'], 'palette' => 'sand',
        'find' => 'karton, verpackungshersteller, wellpappe, etiketten, faltschachteln, boxes',
        'de' => [
            'h' => ['Gut verpackt ist halb verkauft.', 'Die Hülle zählt auch.'],
            'l' => 'Wir entwickeln Verpackungen, die schützen, gut aussehen und sich sinnvoll wiederverwerten lassen.',
            't' => 'Auspacken ist der erste Kontakt mit einem Produkt.',
            's' => ['Faltschachteln|Von schlicht bis veredelt.', 'Versandkartons|Stabil und passend zum Inhalt.', 'Etiketten|Haften, wo sie sollen.', 'Muster|In der Hand, bevor Sie bestellen.', 'Nachhaltigkeit|Weniger Material, gleicher Schutz.', 'Logistik|Lagern und abrufen nach Bedarf.'],
        ],
        'en' => [
            'h' => ['Well packed is half sold.', 'The cover counts too.'],
            'l' => 'We develop packaging that protects, looks good and can be recycled sensibly.',
            't' => 'Unpacking is the first contact with a product.',
            's' => ['Folding boxes|From plain to refined.', 'Shipping cartons|Sturdy and matched to the content.', 'Labels|Sticking where they should.', 'Samples|In your hand before you order.', 'Sustainability|Less material, same protection.', 'Logistics|Stored and called off as needed.'],
        ],
    ],
    'food-production' => [
        'scenes' => ['bread', 'bottles', 'glasses', 'bowl', 'shelf', 'parcels'], 'palette' => 'weizen',
        'find' => 'lebensmittelproduktion, manufaktur, abfüllung, private label, food manufacturer',
        'de' => [
            'h' => ['Vom Rohstoff zum Lieblingsgeschmack.', 'Gemacht, um gegessen zu werden.'],
            'l' => 'Wir stellen Lebensmittel her, sorgfältig, hygienisch und mit Respekt vor den Zutaten.',
            't' => 'Qualität schmeckt man, ohne sie zu kennen.',
            's' => ['Produkte|Unser Sortiment im Überblick.', 'Auftragsproduktion|Ihr Rezept, unsere Anlagen.', 'Entwicklung|Vom Versuch in der Küche zur Charge.', 'Abfüllung und Verpackung|Passend zu Menge und Regal.', 'Qualität|Prüfungen an jedem Schritt.', 'Handelspartner|Informationen für den Einkauf.'],
        ],
        'en' => [
            'h' => ['From raw material to favourite taste.', 'Made to be eaten.'],
            'l' => 'We make food carefully, hygienically and with respect for the ingredients.',
            't' => 'You taste quality without knowing it.',
            's' => ['Products|Our range at a glance.', 'Contract production|Your recipe, our lines.', 'Development|From kitchen trial to batch.', 'Filling and packing|To suit quantity and shelf.', 'Quality|Checks at every step.', 'Trade partners|Information for buyers.'],
        ],
    ],
    'wholesale' => [
        'scenes' => ['parcels', 'shelf', 'city', 'layers', 'laptop', 'bridge'], 'palette' => 'marine',
        'find' => 'großhändler, distribution, import, export, b2b, distributor',
        'de' => [
            'h' => ['Viel da. Schnell dort.', 'Damit bei Ihnen nichts fehlt.'],
            'l' => 'Wir beliefern Handel, Handwerk und Gastronomie, mit breitem Sortiment und festen Ansprechpersonen.',
            't' => 'Ein volles Lager ist die beste Ausrede, die niemand braucht.',
            's' => ['Sortiment|Alles, was Sie regelmäßig brauchen.', 'Bestellung|Telefonisch, per Mail oder online.', 'Lieferung|Geplant und verlässlich.', 'Abholung|Vorbestellen und mitnehmen.', 'Beschaffung|Wir suchen, was fehlt.', 'Konditionen|Klar vereinbart für Geschäftskunden.'],
        ],
        'en' => [
            'h' => ['Plenty here. Quickly there.', 'So that you never run out.'],
            'l' => 'We supply shops, trades and restaurants with a broad range and familiar contacts.',
            't' => 'A full warehouse is the best excuse nobody needs.',
            's' => ['Range|Everything you need regularly.', 'Orders|By phone, mail or online.', 'Delivery|Planned and reliable.', 'Collection|Order ahead and take away.', 'Sourcing|We look for what is missing.', 'Terms|Clearly agreed for business customers.'],
        ],
    ],
    'recycling' => [
        'scenes' => ['layers', 'circle', 'leaves', 'copper', 'city', 'parcels'], 'palette' => 'moos',
        'find' => 'schrott, container, entsorgung, wertstoffhof, containerdienst, skip hire',
        'de' => [
            'h' => ['Abfall ist, was man falsch sortiert.', 'Weg. Und wieder da.'],
            'l' => 'Wir holen, trennen und verwerten Material, damit möglichst viel davon ein zweites Mal gebraucht wird.',
            't' => 'Nichts verschwindet. Es wird nur etwas anderes daraus.',
            's' => ['Containerdienst|Hingestellt, abgeholt, geleert.', 'Schrott und Metall|Annahme und faire Bewertung.', 'Bauschutt|Getrennt und verwertet.', 'Grünschnitt|Aus Ästen wird Erde.', 'Gewerbeabfall|Feste Touren, klare Nachweise.', 'Entrümpelung|Räume leer und sauber.'],
        ],
        'en' => [
            'h' => ['Waste is what was sorted wrongly.', 'Gone. And back again.'],
            'l' => 'We collect, separate and recycle material so that as much as possible is used a second time.',
            't' => 'Nothing disappears. It only becomes something else.',
            's' => ['Skip hire|Placed, collected, emptied.', 'Scrap and metal|Accepted and fairly valued.', 'Rubble|Separated and reused.', 'Green waste|Branches become soil.', 'Commercial waste|Fixed rounds, clear records.', 'Clearance|Rooms empty and clean.'],
        ],
    ],
    'textiles' => [
        'scenes' => ['folds', 'strands', 'swatches', 'ribbons', 'shelf', 'gears'], 'palette' => 'rose',
        'find' => 'weberei, stoffhersteller, textilproduktion, garn, stoffe, fabric',
        'de' => [
            'h' => ['Faden für Faden.', 'Stoffe mit Griff.'],
            'l' => 'Wir weben, stricken und veredeln Textilien für Mode, Möbel und technische Anwendungen.',
            't' => 'Man begreift Stoff mit den Händen.',
            's' => ['Kollektionen|Qualitäten und Farben im Überblick.', 'Entwicklung|Neue Stoffe nach Ihren Anforderungen.', 'Technische Textilien|Fest, leicht oder schwer entflammbar.', 'Färben und Veredeln|Farbe, Griff und Schutz.', 'Muster|Zum Fühlen, bevor Sie bestellen.', 'Konfektion|Zugeschnitten und genäht.'],
        ],
        'en' => [
            'h' => ['Thread by thread.', 'Fabric with a feel.'],
            'l' => 'We weave, knit and finish textiles for fashion, furniture and technical uses.',
            't' => 'You grasp fabric with your hands.',
            's' => ['Collections|Qualities and colours at a glance.', 'Development|New fabrics to your requirements.', 'Technical textiles|Strong, light or flame-retardant.', 'Dyeing and finishing|Colour, touch and protection.', 'Samples|To feel before you order.', 'Making-up|Cut and sewn.'],
        ],
    ],
    'renewables' => [
        'scenes' => ['solar', 'leaves', 'water', 'city', 'ribbons', 'bridge'], 'palette' => 'tanne',
        'find' => 'windkraft, windpark, biogas, energieversorger, stadtwerke, wind power',
        'de' => [
            'h' => ['Energie, die wiederkommt.', 'Aus Wind, Sonne und Weitsicht.'],
            'l' => 'Wir planen, bauen und betreiben Anlagen, die Strom und Wärme aus erneuerbaren Quellen gewinnen.',
            't' => 'Morgen weht auch wieder Wind.',
            's' => ['Projektentwicklung|Von der Fläche bis zur Genehmigung.', 'Solarparks|Strom vom Feld, Leben darunter.', 'Windenergie|Standorte prüfen, Anlagen betreiben.', 'Speicher|Energie für ruhige Stunden.', 'Betriebsführung|Überwachen, warten, optimieren.', 'Beteiligung|Gemeinden und Nachbarn einbeziehen.'],
        ],
        'en' => [
            'h' => ['Energy that comes back.', 'From wind, sun and foresight.'],
            'l' => 'We plan, build and run plants that draw power and heat from renewable sources.',
            't' => 'Tomorrow the wind will blow again.',
            's' => ['Project development|From the site to the permit.', 'Solar parks|Power from the field, life beneath.', 'Wind energy|Assessing sites, running turbines.', 'Storage|Energy for quiet hours.', 'Operations|Monitoring, maintaining, improving.', 'Participation|Involving towns and neighbours.'],
        ],
    ],
];
