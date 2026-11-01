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
    'farm' => [
        'scenes' => ['leaves', 'bread', 'timber', 'stones', 'bowl', 'table'], 'palette' => 'moos',
        'find' => 'landwirt, bauer, hofladen, biohof, solawi, farmer',
        'de' => [
            'h' => ['Vom Feld. Von hier.', 'Wir sehen, wie es wächst.'],
            'l' => 'Wir bewirtschaften Felder, versorgen Tiere und verkaufen, was dabei herauskommt.',
            't' => 'Ein Hof steht früh auf und redet nicht viel darüber.',
            's' => ['Hofladen|Was gerade reif ist.', 'Ackerbau|Getreide, Gemüse und gesunder Boden.', 'Tiere|Wie sie bei uns leben.', 'Gemüsekiste|Jede Woche etwas anderes.', 'Hofbesuche|Zeigen, woher das Essen kommt.', 'Mithelfen|Ernte, Ferien und Praktikum.'],
        ],
        'en' => [
            'h' => ['From the field. From here.', 'We watch it grow.'],
            'l' => 'We work the fields, look after animals and sell what comes of it.',
            't' => 'A farm gets up early and says little about it.',
            's' => ['Farm shop|Whatever is ripe.', 'Crops|Grain, vegetables and healthy soil.', 'Animals|How they live with us.', 'Vegetable box|Something new every week.', 'Farm visits|Showing where food comes from.', 'Lend a hand|Harvest, holidays and internships.'],
        ],
    ],
    'forestry' => [
        'scenes' => ['timber', 'leaves', 'strands', 'layers', 'stairs', 'beams'], 'palette' => 'tanne',
        'find' => 'forstbetrieb, brennholz, waldpflege, sägewerk, holzhandel, logging, sawmill',
        'de' => [
            'h' => ['Der Wald denkt in Jahrzehnten.', 'Holz mit Herkunft.'],
            'l' => 'Wir pflegen Wald, ernten mit Maß und liefern Holz für Ofen, Bau und Werkstatt.',
            't' => 'Wer Bäume fällt, sollte auch welche pflanzen.',
            's' => ['Waldpflege|Durchforsten, pflanzen, schützen.', 'Holzernte|Schonend für Boden und Bestand.', 'Brennholz|Trocken, gespalten, geliefert.', 'Schnittholz|Bohlen und Balken nach Liste.', 'Wegebau|Zugänge, die halten.', 'Beratung|Für alle, die Wald besitzen.'],
        ],
        'en' => [
            'h' => ['The forest thinks in decades.', 'Wood with an origin.'],
            'l' => 'We tend woodland, harvest in measure and supply wood for stove, building and workshop.',
            't' => 'Those who fell trees should plant some too.',
            's' => ['Woodland care|Thinning, planting, protecting.', 'Harvesting|Gentle on soil and stock.', 'Firewood|Dry, split, delivered.', 'Sawn timber|Planks and beams to your list.', 'Tracks|Access that lasts.', 'Advice|For everyone who owns woodland.'],
        ],
    ],
    'tree-care' => [
        'scenes' => ['leaves', 'timber', 'house', 'roof', 'stones', 'plant'], 'palette' => 'tanne',
        'find' => 'baumfällung, baumpfleger, wurzelfräsen, baumkontrolle, tree surgeon',
        'de' => [
            'h' => ['Bäumen aufs Dach steigen.', 'Schnitt mit Verstand.'],
            'l' => 'Wir pflegen, sichern und fällen Bäume mit Seil und Erfahrung, wo kein Kran hinkommt.',
            't' => 'Ein Baum braucht hundert Jahre. Ein falscher Schnitt nur eine Minute.',
            's' => ['Kronenpflege|Totholz raus, Licht hinein.', 'Fällung|Stück für Stück, auch auf engem Raum.', 'Baumkontrolle|Standsicherheit geprüft und notiert.', 'Wurzelstöcke|Gefräst, damit Neues wachsen kann.', 'Pflanzung|Der passende Baum für den Ort.', 'Obstbäume|Schnitt für gute Ernten.'],
        ],
        'en' => [
            'h' => ['Going out on a limb.', 'Pruning with sense.'],
            'l' => 'We tend, secure and fell trees with rope and experience where no crane can go.',
            't' => 'A tree takes a hundred years. A wrong cut takes a minute.',
            's' => ['Crown care|Dead wood out, light in.', 'Felling|Piece by piece, in tight spaces too.', 'Tree inspection|Stability checked and recorded.', 'Stumps|Ground down so new things can grow.', 'Planting|The right tree for the place.', 'Fruit trees|Pruned for good harvests.'],
        ],
    ],
    'riding' => [
        'scenes' => ['timber', 'leaves', 'strands', 'stones', 'door', 'layers'], 'palette' => 'kupfer',
        'find' => 'reitstall, reitschule, pferdestall, reitunterricht, horse riding',
        'de' => [
            'h' => ['Aufsitzen.', 'Das Glück hat vier Hufe.'],
            'l' => 'Unterricht, Pension und Ausritte auf einem Hof, auf dem Pferde Pferde sein dürfen.',
            't' => 'Pferde merken alles. Auch gute Laune.',
            's' => ['Reitunterricht|Für Kinder, Anfänger und Wiedereinsteiger.', 'Pferdepension|Boxen, Weide und tägliche Pflege.', 'Ausritte|Durch Wald und Feld.', 'Ferienkurse|Tage rund ums Pferd.', 'Longe und Sitz|Die Grundlage für alles.', 'Beritt|Ausbildung mit Geduld.'],
        ],
        'en' => [
            'h' => ['Saddle up.', 'Happiness has four hooves.'],
            'l' => 'Lessons, livery and rides on a yard where horses may be horses.',
            't' => 'Horses notice everything. Good moods too.',
            's' => ['Riding lessons|For children, beginners and returners.', 'Livery|Boxes, pasture and daily care.', 'Hacks|Through wood and field.', 'Holiday courses|Days around horses.', 'Lunge and seat|The basis of everything.', 'Schooling|Training with patience.'],
        ],
    ],
    'beekeeping' => [
        'scenes' => ['leaves', 'bottles', 'swatches', 'bread', 'glasses', 'timber'], 'palette' => 'weizen',
        'find' => 'imker, honig, bienen, honey, beekeeper',
        'de' => [
            'h' => ['Fleißig war hier jemand anderes.', 'Honig, wie er aus der Wabe kommt.'],
            'l' => 'Unsere Bienen fliegen, wohin sie möchten. Wir passen auf sie auf und füllen ab, was übrig bleibt.',
            't' => 'Ein Glas Honig ist ein ganzer Sommer.',
            's' => ['Honig|Je nach Blüte hell oder kräftig.', 'Wachs und Kerzen|Aus der eigenen Imkerei.', 'Geschenke|Gläser, hübsch verpackt.', 'Führungen|Den Bienen über die Schulter sehen.', 'Schwarmfang|Rufen Sie uns, bitte nicht sprühen.', 'Kurse|Selbst mit Bienen beginnen.'],
        ],
        'en' => [
            'h' => ['Someone else did the hard work.', 'Honey as it leaves the comb.'],
            'l' => 'Our bees fly where they like. We look after them and bottle what is left over.',
            't' => 'A jar of honey is a whole summer.',
            's' => ['Honey|Light or strong, depending on the blossom.', 'Wax and candles|From our own hives.', 'Gifts|Jars, prettily wrapped.', 'Tours|Looking over the bees\' shoulders.', 'Swarms|Call us, please do not spray.', 'Courses|Starting with bees yourself.'],
        ],
    ],
    'contractor' => [
        'scenes' => ['layers', 'gears', 'stones', 'leaves', 'bridge', 'copper'], 'palette' => 'signal',
        'find' => 'landmaschinen, traktor, lohnunternehmer, landtechnik, mähdrescher, winterdienst, farm machinery',
        'de' => [
            'h' => ['Große Maschinen, kleine Zeitfenster.', 'Bereit, wenn das Wetter passt.'],
            'l' => 'Wir säen, ernten und transportieren mit eigener Technik und halten Maschinen am Laufen.',
            't' => 'Das Wetter fragt nicht nach dem Kalender.',
            's' => ['Aussaat|Genau abgelegt, gut gestartet.', 'Ernte|Getreide, Mais und Gras.', 'Pflege|Mähen, mulchen, düngen.', 'Transporte|Vom Feld zum Lager.', 'Winterdienst|Räumen und streuen.', 'Werkstatt|Wartung und Reparatur von Landtechnik.'],
        ],
        'en' => [
            'h' => ['Big machines, small windows.', 'Ready when the weather is.'],
            'l' => 'We sow, harvest and haul with our own equipment and keep machines running.',
            't' => 'The weather does not check the calendar.',
            's' => ['Sowing|Placed precisely, off to a good start.', 'Harvest|Grain, maize and grass.', 'Upkeep|Mowing, mulching, fertilising.', 'Haulage|From field to store.', 'Winter service|Clearing and gritting.', 'Workshop|Servicing and repairing farm machinery.'],
        ],
    ],
];
