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
    'moving' => [
        'scenes' => ['parcels', 'house', 'door', 'furniture', 'city', 'stairs'], 'palette' => 'marine',
        'find' => 'umzug, umzüge, möbeltransport, möbelspedition, moving company',
        'de' => [
            'h' => ['Neue Tür, gleiche Tasse.', 'Wir tragen. Sie ziehen ein.'],
            'l' => 'Wir packen, tragen und bauen auf, damit Ihr neues Zuhause schon am ersten Abend eines ist.',
            't' => 'Man merkt erst beim Umzug, wie viele Bücher man hat.',
            's' => ['Privatumzüge|Von Tür zu Tür.', 'Firmenumzüge|Freitag dort, Montag hier.', 'Packservice|Eingewickelt und beschriftet.', 'Möbelmontage|Abgebaut und wieder aufgebaut.', 'Lagerung|Wenn das Neue noch nicht fertig ist.', 'Schwere Stücke|Klaviere und Tresore.'],
        ],
        'en' => [
            'h' => ['New door, same mug.', 'We carry. You move in.'],
            'l' => 'We pack, carry and set up so that your new home is one on the very first evening.',
            't' => 'Only when you move do you see how many books you own.',
            's' => ['Home moves|From door to door.', 'Office moves|There on Friday, here on Monday.', 'Packing|Wrapped and labelled.', 'Furniture|Taken apart and put back together.', 'Storage|When the new place is not ready.', 'Heavy items|Pianos and safes.'],
        ],
    ],
    'car-rental' => [
        'scenes' => ['bridge', 'city', 'circle', 'door', 'layers', 'arches'], 'palette' => 'azur',
        'find' => 'mietwagen, transporter mieten, wohnmobil mieten, carsharing, leihwagen, rental car',
        'de' => [
            'h' => ['Heute hier. Morgen am Meer.', 'Einsteigen genügt.'],
            'l' => 'Autos, Transporter und Reisemobile für einen Tag oder länger, gepflegt und vollgetankt mit Möglichkeiten.',
            't' => 'Man muss nicht alles besitzen, um damit wegzufahren.',
            's' => ['Kleinwagen|Für Stadt und kurze Wege.', 'Familienautos|Platz für alle und alles.', 'Transporter|Für Umzug und Baumarkt.', 'Reisemobile|Das Hotel fährt mit.', 'Langzeitmiete|Monatsweise beweglich.', 'Geschäftskunden|Fahrzeuge nach Bedarf.'],
        ],
        'en' => [
            'h' => ['Here today. By the sea tomorrow.', 'Just get in.'],
            'l' => 'Cars, vans and motorhomes for a day or longer, well kept and full of possibilities.',
            't' => 'You need not own a thing to drive off in it.',
            's' => ['Small cars|For town and short trips.', 'Family cars|Room for everyone and everything.', 'Vans|For moving and the DIY store.', 'Motorhomes|The hotel comes along.', 'Long-term hire|Mobile by the month.', 'Business customers|Vehicles as needed.'],
        ],
    ],
    'motorcycles' => [
        'scenes' => ['circle', 'gears', 'copper', 'bridge', 'ribbons', 'city'], 'palette' => 'rubin',
        'find' => 'motorrad, roller, motorradwerkstatt, zweirad, scooter, motorbike',
        'de' => [
            'h' => ['Zwei Räder reichen.', 'Die Kurve wartet.'],
            'l' => 'Motorräder und Roller, neu und gebraucht, dazu eine Werkstatt, die selbst fährt.',
            't' => 'Vier Räder bewegen den Körper. Zwei den Rest.',
            's' => ['Neue Maschinen|Ansehen, aufsitzen, Probe fahren.', 'Gebrauchte|Geprüft und ehrlich beschrieben.', 'Werkstatt|Inspektion, Reifen und Reparatur.', 'Umbau|Aus Serie wird Ihres.', 'Bekleidung|Helm, Jacke und Handschuhe.', 'Einlagerung|Gut durch den Winter.'],
        ],
        'en' => [
            'h' => ['Two wheels are enough.', 'The bend is waiting.'],
            'l' => 'Motorcycles and scooters, new and used, with a workshop that rides too.',
            't' => 'Four wheels move the body. Two move the rest.',
            's' => ['New bikes|Look, sit, test ride.', 'Used bikes|Checked and honestly described.', 'Workshop|Servicing, tyres and repairs.', 'Custom work|From standard to yours.', 'Clothing|Helmet, jacket and gloves.', 'Storage|Safely through the winter.'],
        ],
    ],
    'car-care' => [
        'scenes' => ['water', 'spheres', 'towels', 'ribbons', 'circle', 'bottles'], 'palette' => 'himmel',
        'find' => 'fahrzeugaufbereitung, autowäsche, waschstraße, keramikversiegelung, car wash',
        'de' => [
            'h' => ['Wieder wie beim ersten Mal.', 'Glanz ist Handarbeit.'],
            'l' => 'Wir reinigen, polieren und schützen Fahrzeuge, innen bis in die Ritzen und außen bis zum Glanz.',
            't' => 'Krümel haben ein gutes Gedächtnis.',
            's' => ['Handwäsche|Schonend für den Lack.', 'Innenreinigung|Polster, Teppich und Leder.', 'Politur|Kratzer und Schleier verschwinden.', 'Versiegelung|Schutz, an dem Wasser abperlt.', 'Verkaufsaufbereitung|Der erste Eindruck zählt.', 'Wohnmobile|Auch die großen passen.'],
        ],
        'en' => [
            'h' => ['Like the first time again.', 'Shine is handmade.'],
            'l' => 'We clean, polish and protect vehicles, inside down to the gaps and outside up to the gloss.',
            't' => 'Crumbs have a good memory.',
            's' => ['Hand wash|Gentle on the paint.', 'Interior cleaning|Upholstery, carpet and leather.', 'Polishing|Scratches and haze disappear.', 'Sealing|Protection that makes water bead.', 'Sale preparation|First impressions count.', 'Motorhomes|The big ones fit too.'],
        ],
    ],
    'bus-travel' => [
        'scenes' => ['bridge', 'city', 'arches', 'layers', 'door', 'water'], 'palette' => 'tanne',
        'find' => 'busreisen, reisebus, omnibus, gruppenreise, coach hire',
        'de' => [
            'h' => ['Zurücklehnen. Rausschauen.', 'Gemeinsam unterwegs.'],
            'l' => 'Wir fahren Gruppen, Vereine und Schulen an ihr Ziel und zeigen unterwegs die schöne Strecke.',
            't' => 'Die besten Plätze sind hinten. Fragen Sie Ihre Schulzeit.',
            's' => ['Tagesfahrten|Morgens los, abends voller Eindrücke.', 'Gruppenreisen|Geplant nach Ihren Wünschen.', 'Vereine und Schulen|Zum Turnier, ins Museum, ans Meer.', 'Busanmietung|Mit Fahrer, in passender Größe.', 'Transfers|Vom Bahnhof bis zum Fest.', 'Unsere Busse|Bequem und gut gewartet.'],
        ],
        'en' => [
            'h' => ['Lean back. Look out.', 'On the road together.'],
            'l' => 'We take groups, clubs and schools where they want to go and show them the scenic route.',
            't' => 'The best seats are at the back. Ask your school days.',
            's' => ['Day trips|Off in the morning, full of impressions by night.', 'Group tours|Planned around your wishes.', 'Clubs and schools|To matches, museums and the sea.', 'Coach hire|With driver, in the right size.', 'Transfers|From the station to the party.', 'Our coaches|Comfortable and well maintained.'],
        ],
    ],
    'courier' => [
        'scenes' => ['parcels', 'city', 'bridge', 'layers', 'door', 'ribbons'], 'palette' => 'signal',
        'find' => 'kurierdienst, spedition, frachtführer, expresslieferung, transportunternehmen, freight',
        'de' => [
            'h' => ['Angekommen.', 'Von A nach B ohne Umwege.'],
            'l' => 'Wir transportieren Pakete, Paletten und Eiliges, zuverlässig und mit klarer Rückmeldung.',
            't' => 'Die beste Nachricht einer Lieferung ist kurz: Ist da.',
            's' => ['Kurierfahrten|Direkt und ohne Umladen.', 'Stückgut|Paletten sicher ans Ziel.', 'Feste Touren|Regelmäßig nach Plan.', 'Sperriges|Großes, Schweres, Empfindliches.', 'Lagerung|Zwischenstopp nach Bedarf.', 'Auftrag|Strecke nennen, Angebot erhalten.'],
        ],
        'en' => [
            'h' => ['Arrived.', 'From A to B with no detours.'],
            'l' => 'We carry parcels, pallets and urgent items reliably and with clear updates.',
            't' => 'The best news about a delivery is short: it is here.',
            's' => ['Courier runs|Direct and without reloading.', 'General cargo|Pallets safely delivered.', 'Regular rounds|Scheduled and steady.', 'Bulky goods|Large, heavy, delicate.', 'Storage|A stopover when needed.', 'Orders|Name the route, get a quote.'],
        ],
    ],
    'towing' => [
        'scenes' => ['copper', 'gears', 'circle', 'city', 'cables', 'bridge'], 'palette' => 'zitrone',
        'find' => 'abschleppen, pannendienst, bergung, roadside assistance',
        'de' => [
            'h' => ['Liegen geblieben? Wir kommen.', 'Haken dran.'],
            'l' => 'Wir helfen bei Panne und Unfall, starten, schleppen und bringen Ihr Fahrzeug, wohin es soll.',
            't' => 'Warnweste an, tief durchatmen, anrufen.',
            's' => ['Pannenhilfe|Vieles lässt sich vor Ort lösen.', 'Abschleppen|Sicher verladen, sicher abgestellt.', 'Unfallbergung|Ruhig und mit passender Technik.', 'Starthilfe|Wenn die Batterie nicht will.', 'Transporte|Oldtimer, Motorräder, Anhänger.', 'Falschparker|Einfahrt wieder frei.'],
        ],
        'en' => [
            'h' => ['Broken down? We are coming.', 'Hooked up.'],
            'l' => 'We help after breakdowns and accidents, start, tow and take your vehicle where it needs to go.',
            't' => 'Hi-vis on, deep breath, call.',
            's' => ['Roadside help|Much can be solved on the spot.', 'Towing|Safely loaded, safely delivered.', 'Accident recovery|Calm and with the right equipment.', 'Jump starts|When the battery refuses.', 'Transport|Classic cars, motorbikes, trailers.', 'Blocked driveways|Clear again.'],
        ],
    ],
];
