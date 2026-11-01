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
    'shop' => [
        'scenes' => ['shelf', 'bottles', 'plant', 'books', 'parcels', 'furniture'], 'palette' => null,
        'find' => 'laden, geschäft, einzelhandel, store',
        'de' => [
            'h' => ['Schöne Dinge. Gut ausgesucht.', 'Ein Laden zum Entdecken.'],
            'l' => 'Wir führen nur, was wir selbst gern mitnehmen würden, und beraten Sie ehrlich dazu.',
            't' => 'Ein guter Laden hat das, wovon man noch nichts wusste.',
            's' => ['Sortiment|Ausgewählte Marken und kleine Hersteller.', 'Beratung|Zeit für Fragen und ehrliche Antworten.', 'Geschenke|Schön verpackt, auch auf den letzten Drücker.', 'Bestellungen|Was nicht da ist, besorgen wir.', 'Gutscheine|Freude zum Weitergeben.', 'Neuheiten|Regelmäßig etwas Neues im Regal.'],
        ],
        'en' => [
            'h' => ['Lovely things. Well chosen.', 'A shop for discovering.'],
            'l' => 'We only stock what we would gladly take home ourselves, and we advise you honestly.',
            't' => 'A good shop has the thing you did not know about yet.',
            's' => ['Our range|Selected brands and small makers.', 'Advice|Time for questions and honest answers.', 'Gifts|Beautifully wrapped, even at the last minute.', 'Orders|What is not here, we will get for you.', 'Vouchers|Joy to pass on.', 'New arrivals|Something new on the shelf regularly.'],
        ],
    ],
    'manufacturer' => [
        'scenes' => ['furniture', 'timber', 'shelf', 'strands', 'gears', 'parcels'], 'palette' => null,
        'find' => 'manufaktur, marke, produzent, brand',
        'de' => [
            'h' => ['Gemacht, um lange zu halten.', 'Von Hand gedacht. Gut gebaut.'],
            'l' => 'Wir stellen Dinge her, die im Alltag bestehen, aus Materialien, die man gern anfasst.',
            't' => 'Qualität ist, was nach zehn Jahren noch Freude macht.',
            's' => ['Kollektion|Unsere Produkte für jeden Tag.', 'Material|Ausgewählt nach Haltbarkeit und Herkunft.', 'Fertigung|Sorgfalt in jedem Arbeitsschritt.', 'Sonderanfertigung|Maße und Ausführung nach Wunsch.', 'Handel|Zusammenarbeit mit Fachgeschäften.', 'Pflege und Reparatur|Damit Gutes gut bleibt.'],
        ],
        'en' => [
            'h' => ['Made to last.', 'Thought out by hand. Built well.'],
            'l' => 'We make things that stand up to everyday life, from materials you like to touch.',
            't' => 'Quality is what still pleases you after ten years.',
            's' => ['Collection|Our products for every day.', 'Materials|Chosen for durability and origin.', 'Production|Care in every step.', 'Custom made|Sizes and finishes to your wishes.', 'Trade|Working with specialist shops.', 'Care and repair|So that good things stay good.'],
        ],
    ],
    'ecommerce' => [
        'scenes' => ['parcels', 'shelf', 'bottles', 'phone', 'plant', 'books'], 'palette' => null,
        'find' => 'onlineshop, versandhandel, webshop, online shop',
        'de' => [
            'h' => ['Ausgesucht für jeden Tag.', 'Gutes, das zu Ihnen kommt.'],
            'l' => 'Ein überschaubares Sortiment, klare Beschreibungen und ein Versand, der hält, was er sagt.',
            't' => 'Weniger Auswahl. Mehr Lieblingsstücke.',
            's' => ['Neuheiten|Frisch eingetroffen.', 'Klassiker|Stücke, die immer wieder gefragt sind.', 'Geschenkideen|Für Menschen, die schon alles haben.', 'Verpackung|Sicher und ohne unnötigen Müll.', 'Versand|Sorgfältig gepackt und nachverfolgbar.', 'Kundenservice|Fragen beantwortet ein Mensch.'],
        ],
        'en' => [
            'h' => ['Chosen for every day.', 'Good things that come to you.'],
            'l' => 'A manageable range, clear descriptions and delivery that keeps its word.',
            't' => 'Less choice. More favourites.',
            's' => ['New in|Freshly arrived.', 'Classics|Pieces people keep coming back for.', 'Gift ideas|For people who already have everything.', 'Packaging|Safe and without needless waste.', 'Delivery|Carefully packed and easy to track.', 'Customer service|Your questions are answered by a person.'],
        ],
    ],
    'kitchens' => [
        'scenes' => ['furniture', 'room', 'table', 'lamps', 'swatches', 'shelf'], 'palette' => 'tinte',
        'find' => 'küchenstudio, möbelhaus, einbauküche, furniture store',
        'de' => [
            'h' => ['Räume, in denen das Leben spielt.', 'Ihre Küche. Bis ins Detail.'],
            'l' => 'Wir planen Küchen und Möbel, die zu Ihrem Raum passen und zu dem, was darin geschieht.',
            't' => 'Die besten Gespräche finden in der Küche statt.',
            's' => ['Küchenplanung|Mit Aufmaß, Zeichnung und viel Zeit für Ihre Fragen.', 'Fronten und Material|Holz, Lack, Glas und Stein zum Anfassen.', 'Geräte|Beratung ohne Fachchinesisch.', 'Stauraum|Jeder Winkel bekommt eine Aufgabe.', 'Lieferung und Aufbau|Unser Team montiert bis zum letzten Griff.', 'Umbau|Aus der alten Küche eine neue machen.'],
        ],
        'en' => [
            'h' => ['Rooms where life happens.', 'Your kitchen. Down to the detail.'],
            'l' => 'We plan kitchens and furniture that suit your room and everything that goes on in it.',
            't' => 'The best conversations happen in the kitchen.',
            's' => ['Kitchen planning|With measurements, drawings and plenty of time for questions.', 'Fronts and materials|Wood, lacquer, glass and stone to touch.', 'Appliances|Advice without the jargon.', 'Storage|Every corner gets a job.', 'Delivery and fitting|Our team fits everything down to the last handle.', 'Renovation|Turning the old kitchen into a new one.'],
        ],
    ],
    'cars' => [
        'scenes' => ['circle', 'bridge', 'city', 'spheres', 'ribbons', 'facade'], 'palette' => 'azur',
        'find' => 'autohändler, gebrauchtwagen, neuwagen, car dealer',
        'de' => [
            'h' => ['Ihr nächstes Auto steht hier.', 'Einsteigen und wohlfühlen.'],
            'l' => 'Neuwagen, Gebrauchte und eine Werkstatt, die beide kennt. Bei uns bleibt es bei einem Ansprechpartner.',
            't' => 'Ein gutes Auto erkennt man auf den ersten Kilometern.',
            's' => ['Neuwagen|Beraten, konfigurieren, Probe fahren.', 'Gebrauchtwagen|Geprüft und mit ehrlicher Geschichte.', 'Finanzierung und Leasing|Raten, die zu Ihnen passen.', 'Werkstatt|Wartung und Reparatur im eigenen Haus.', 'Ankauf|Ein fairer Preis für Ihren Wagen.', 'Zubehör|Räder, Träger und alles für unterwegs.'],
        ],
        'en' => [
            'h' => ['Your next car is here.', 'Get in and feel at home.'],
            'l' => 'New cars, used cars and a workshop that knows both. With us you keep one person to talk to.',
            't' => 'You know a good car within the first few miles.',
            's' => ['New cars|Advice, configuration, test drive.', 'Used cars|Checked, with an honest history.', 'Finance and leasing|Instalments that suit you.', 'Workshop|Servicing and repairs in house.', 'We buy your car|A fair price for the one you have.', 'Accessories|Wheels, racks and everything for the road.'],
        ],
    ],
    'drinks' => [
        'scenes' => ['glasses', 'bottles', 'parcels', 'table', 'lamps', 'shelf'], 'palette' => 'mate',
        'find' => 'getränkemarkt, weinhandlung, feinkost, spirituosen, wine shop',
        'de' => [
            'h' => ['Schmeckt nach mehr.', 'Gut gekühlt. Gut gelaunt.'],
            'l' => 'Getränke und Feines, mit Neugier ausgesucht und mit Freude eingeschenkt.',
            't' => 'Das Leben ist zu kurz für langweilige Getränke.',
            's' => ['Sortiment|Klassiker und Entdeckungen nebeneinander.', 'Neuheiten|Was gerade frisch eingetroffen ist.', 'Für Feste|Kisten, Gläser und Kühlung für Ihre Feier.', 'Geschenke|Schön verpackt und gern verschickt.', 'Verkostung|Probieren, bevor Sie sich entscheiden.', 'Für Gastronomie|Zuverlässig geliefert, auch in größeren Mengen.'],
        ],
        'en' => [
            'h' => ['Tastes like more.', 'Well chilled. In good spirits.'],
            'l' => 'Drinks and fine things, chosen with curiosity and poured with pleasure.',
            't' => 'Life is too short for boring drinks.',
            's' => ['Range|Classics and discoveries side by side.', 'New arrivals|What has just come in.', 'For parties|Crates, glasses and cooling for your celebration.', 'Gifts|Beautifully wrapped and gladly posted.', 'Tastings|Try before you decide.', 'For restaurants|Delivered reliably, in larger quantities too.'],
        ],
    ],
    'florist' => [
        'scenes' => ['plant', 'leaves', 'folds', 'bottles', 'stones', 'water'], 'palette' => 'moos',
        'find' => 'florist, blumen, blumengeschäft, hochzeitsfloristik',
        'de' => [
            'h' => ['Blumen sagen es besser.', 'Jeden Morgen frisch gebunden.'],
            'l' => 'Wir binden Sträuße nach Jahreszeit und Anlass, vom kleinen Gruß bis zum großen Fest.',
            't' => 'Für Blumen braucht es keinen Anlass.',
            's' => ['Sträuße|Frisch gebunden, wie es Ihnen gefällt.', 'Hochzeit|Vom Brautstrauß bis zum Tischschmuck.', 'Trauerfloristik|Mit Ruhe und Feingefühl gestaltet.', 'Pflanzen|Für drinnen und draußen, mit Pflegetipps.', 'Lieferung|Direkt an die Tür, auch als Überraschung.', 'Für Geschäfte|Frische Blumen im Abonnement.'],
        ],
        'en' => [
            'h' => ['Flowers say it better.', 'Freshly tied every morning.'],
            'l' => 'We tie bouquets to suit the season and the occasion, from a small hello to a great celebration.',
            't' => 'Flowers need no occasion.',
            's' => ['Bouquets|Freshly tied, just as you like them.', 'Weddings|From the bridal bouquet to the table.', 'Funeral flowers|Arranged with calm and care.', 'Plants|For indoors and out, with tips for looking after them.', 'Delivery|Straight to the door, as a surprise too.', 'For businesses|Fresh flowers by subscription.'],
        ],
    ],
    'fashion' => [
        'scenes' => ['folds', 'swatches', 'shelf', 'strands', 'door', 'plant'], 'palette' => 'tinte',
        'find' => 'boutique, modegeschäft, kleidung, schuhe, schuhgeschäft, clothes shop',
        'de' => [
            'h' => ['Anziehen, was bleibt.', 'Kleidung, in der man sich erkennt.'],
            'l' => 'Ausgewählte Mode, ehrliche Beratung und Umkleiden, in denen man sich Zeit lassen darf.',
            't' => 'Das beste Teil im Schrank ist das, das man ständig trägt.',
            's' => ['Neue Kollektion|Frisch eingetroffen und gut gemischt.', 'Lieblingsstücke|Basics, die jede Saison überstehen.', 'Schuhe und Taschen|Der Rest vom Bild.', 'Beratung|Ehrlich, auch wenn es nicht passt.', 'Änderungen|Kürzen und anpassen.', 'Gutscheine|Für alle, die gern selbst aussuchen.'],
        ],
        'en' => [
            'h' => ['Wear what lasts.', 'Clothes you recognise yourself in.'],
            'l' => 'Selected fashion, honest advice and fitting rooms where you may take your time.',
            't' => 'The best piece in the wardrobe is the one you always wear.',
            's' => ['New collection|Freshly arrived and well mixed.', 'Favourites|Basics that outlive every season.', 'Shoes and bags|The rest of the picture.', 'Advice|Honest, even when it does not fit.', 'Alterations|Shortening and adjusting.', 'Vouchers|For those who like to choose.'],
        ],
    ],
    'bookshop' => [
        'scenes' => ['books', 'shelf', 'coffee', 'lamps', 'folds', 'door'], 'palette' => 'pflaume',
        'find' => 'bücher, buchladen, antiquariat, bookstore',
        'de' => [
            'h' => ['Hier darf man lesen.', 'Noch ein Kapitel.'],
            'l' => 'Ein Laden voller Geschichten und Menschen, die gern erzählen, welche davon zu Ihnen passt.',
            't' => 'Ein Buch findet man selten. Meistens findet es einen.',
            's' => ['Romane|Neu, vergessen und immer wieder gut.', 'Kinderbücher|Zum Vorlesen und Selberlesen.', 'Sachbücher|Für alle, die es genau wissen möchten.', 'Bestellung|Was nicht da ist, besorgen wir.', 'Lesungen|Abende mit Stimme und Wein.', 'Geschenke|Schön verpackt, mit gutem Tipp.'],
        ],
        'en' => [
            'h' => ['Reading allowed.', 'One more chapter.'],
            'l' => 'A shop full of stories and people who love to tell you which one suits you.',
            't' => 'You rarely find a book. Usually it finds you.',
            's' => ['Novels|New, forgotten and always good.', 'Children\'s books|To read aloud and alone.', 'Non-fiction|For those who like to know exactly.', 'Orders|What is not here, we will get.', 'Readings|Evenings with a voice and wine.', 'Gifts|Beautifully wrapped, with good advice.'],
        ],
    ],
    'jeweller' => [
        'scenes' => ['spheres', 'glasses', 'copper', 'folds', 'lamps', 'door'], 'palette' => 'nacht',
        'find' => 'schmuck, uhren kaufen, juwelier, verlobungsring, jewelry store',
        'de' => [
            'h' => ['Für die Momente, die zählen.', 'Klein. Kostbar. Für immer.'],
            'l' => 'Schmuck und Uhren, die man aussucht, verschenkt und irgendwann weitergibt.',
            't' => 'Manche Dinge sagt man besser mit einem kleinen Kästchen.',
            's' => ['Verlobung und Trauung|Ringe für das große Ja.', 'Schmuck|Ketten, Ohrringe und Armbänder.', 'Uhren|Ausgewählte Modelle und Beratung.', 'Reparatur|Fassungen, Verschlüsse und Bänder.', 'Gravuren|Damit es nur Ihnen gehört.', 'Reinigung|Wieder strahlen wie am ersten Tag.'],
        ],
        'en' => [
            'h' => ['For the moments that matter.', 'Small. Precious. For ever.'],
            'l' => 'Jewellery and watches to choose, to give and one day to pass on.',
            't' => 'Some things are better said with a small box.',
            's' => ['Engagement and wedding|Rings for the big yes.', 'Jewellery|Necklaces, earrings and bracelets.', 'Watches|Selected models and advice.', 'Repairs|Settings, clasps and straps.', 'Engraving|So that it is only yours.', 'Cleaning|Shining like the first day.'],
        ],
    ],
    'grocery' => [
        'scenes' => ['bread', 'leaves', 'shelf', 'bottles', 'table', 'bowl'], 'palette' => 'moos',
        'find' => 'bioladen, supermarkt, feinkostladen, unverpackt, wochenmarkt, käse, obst, organic',
        'de' => [
            'h' => ['Gutes für den Korb.', 'Frisch, ehrlich, um die Ecke.'],
            'l' => 'Obst, Gemüse, Brot und alles, was eine Küche braucht, sorgfältig ausgesucht.',
            't' => 'Gutes Essen beginnt beim Einkaufen.',
            's' => ['Obst und Gemüse|Nach Saison und mit Geschmack.', 'Käse und Molkerei|Von mild bis mutig.', 'Brot|Frisch im Regal.', 'Trockenwaren|Reis, Nudeln, Hülsenfrüchte.', 'Regionales|Von Höfen, die wir kennen.', 'Vorbestellung|Zusammengestellt zum Abholen.'],
        ],
        'en' => [
            'h' => ['Good things for the basket.', 'Fresh, honest, round the corner.'],
            'l' => 'Fruit, vegetables, bread and everything a kitchen needs, chosen with care.',
            't' => 'Good food starts with the shopping.',
            's' => ['Fruit and vegetables|In season and full of flavour.', 'Cheese and dairy|From mild to bold.', 'Bread|Fresh on the shelf.', 'Dry goods|Rice, pasta, pulses.', 'Local produce|From farms we know.', 'Pre-order|Put together for you to collect.'],
        ],
    ],
    'bicycles' => [
        'scenes' => ['circle', 'gears', 'bridge', 'city', 'leaves', 'copper'], 'palette' => 'signal',
        'find' => 'fahrrad, e-bike, fahrradwerkstatt, bike shop, pedelec, lastenrad',
        'de' => [
            'h' => ['Aufsteigen. Losfahren.', 'Rückenwind gibt es bei uns.'],
            'l' => 'Räder für den Weg zur Arbeit, in den Wald und zum Bäcker, dazu eine Werkstatt, die sich kümmert.',
            't' => 'Niemand hat je eine Radtour bereut.',
            's' => ['Stadträder|Bequem, robust und schnell parat.', 'E-Bikes|Probefahren und staunen.', 'Sporträder|Für Straße, Schotter und Wald.', 'Kinderräder|Mitwachsen erwünscht.', 'Werkstatt|Wartung und Reparatur.', 'Zubehör|Licht, Schloss, Helm und Taschen.'],
        ],
        'en' => [
            'h' => ['Get on. Ride off.', 'We stock tailwind.'],
            'l' => 'Bikes for the way to work, into the woods and to the baker\'s, with a workshop that cares.',
            't' => 'Nobody ever regretted a bike ride.',
            's' => ['City bikes|Comfortable, sturdy and ready to go.', 'E-bikes|Test ride and be amazed.', 'Sports bikes|For road, gravel and forest.', 'Children\'s bikes|Growing is welcome.', 'Workshop|Servicing and repairs.', 'Accessories|Lights, locks, helmets and bags.'],
        ],
    ],
    'toys' => [
        'scenes' => ['spheres', 'swatches', 'shelf', 'circle', 'books', 'parcels'], 'palette' => 'himmel',
        'find' => 'spielzeug, spielzeugladen, brettspiele, modellbau, board games',
        'de' => [
            'h' => ['Spielen ist wichtig.', 'Für Kinder. Und für den Rest.'],
            'l' => 'Spielzeug, das lange Freude macht, von der ersten Rassel bis zum Brettspiel für lange Abende.',
            't' => 'Man hört nicht auf zu spielen, weil man älter wird. Umgekehrt.',
            's' => ['Für die Kleinsten|Greifen, stapeln, staunen.', 'Bauen|Klötze, Bahnen und Bausätze.', 'Puppen und Figuren|Freunde für jeden Tag.', 'Brettspiele|Für zwei, vier und viele.', 'Draußen|Bälle, Drachen und Roller.', 'Geschenke|Wir beraten nach Alter und Laune.'],
        ],
        'en' => [
            'h' => ['Play matters.', 'For children. And the rest of us.'],
            'l' => 'Toys that bring lasting joy, from the first rattle to the board game for long evenings.',
            't' => 'You do not stop playing because you grow old. It is the other way round.',
            's' => ['For the smallest|Grasping, stacking, marvelling.', 'Building|Blocks, tracks and kits.', 'Dolls and figures|Friends for every day.', 'Board games|For two, four and many.', 'Outdoors|Balls, kites and scooters.', 'Gifts|Advice by age and mood.'],
        ],
    ],
    'electronics' => [
        'scenes' => ['phone', 'lamps', 'cables', 'laptop', 'shelf', 'ribbons'], 'palette' => 'azur',
        'find' => 'fernseher, haushaltsgeräte, hifi, elektrogeräte, appliances',
        'de' => [
            'h' => ['Technik, die Sie verstehen.', 'Einschalten. Freuen.'],
            'l' => 'Geräte für Küche, Wohnzimmer und unterwegs, mit Beratung, Lieferung und Anschluss.',
            't' => 'Eine Bedienungsanleitung ersetzt kein Gespräch.',
            's' => ['Haushaltsgeräte|Waschen, kühlen, kochen.', 'Fernsehen|Bild und Einstellung passend zum Raum.', 'Musik|Lautsprecher zum Probehören.', 'Kleingeräte|Nützliches für jeden Tag.', 'Lieferung und Anschluss|Hingestellt, angeschlossen, erklärt.', 'Reparatur|Prüfen, ob es sich lohnt.'],
        ],
        'en' => [
            'h' => ['Technology you understand.', 'Switch on. Enjoy.'],
            'l' => 'Devices for kitchen, living room and the road, with advice, delivery and connection.',
            't' => 'A manual is no substitute for a conversation.',
            's' => ['Appliances|Washing, cooling, cooking.', 'Television|Picture and settings to suit the room.', 'Music|Speakers to listen to first.', 'Small devices|Useful things for every day.', 'Delivery and connection|Placed, connected, explained.', 'Repairs|Checking whether it is worth it.'],
        ],
    ],
    'hardware' => [
        'scenes' => ['shelf', 'timber', 'gears', 'swatches', 'copper', 'easel'], 'palette' => 'signal',
        'find' => 'baumarkt, werkzeug, eisenwaren, baustoffe, diy, tools',
        'de' => [
            'h' => ['Schrauben, einzeln. Rat, umsonst.', 'Alles für das nächste Projekt.'],
            'l' => 'Werkzeug, Beschläge und Material, dazu Menschen, die wissen, welcher Dübel hält.',
            't' => 'Jedes Haus besteht aus vielen kleinen Dingen.',
            's' => ['Werkzeug|Für Profis und Sonntagsbastler.', 'Schrauben und Beschläge|Auch in kleinen Mengen.', 'Farben und Lacke|Gemischt und erklärt.', 'Garten|Gießen, schneiden, graben.', 'Baustoffe|Vom Sack bis zur Palette.', 'Schlüssel und Zuschnitt|Gleich zum Mitnehmen.'],
        ],
        'en' => [
            'h' => ['Screws, singly. Advice, free.', 'Everything for the next project.'],
            'l' => 'Tools, fittings and materials, plus people who know which plug will hold.',
            't' => 'Every house is made of many small things.',
            's' => ['Tools|For professionals and Sunday makers.', 'Screws and fittings|In small amounts too.', 'Paints and varnishes|Mixed and explained.', 'Garden|Watering, cutting, digging.', 'Building materials|From a bag to a pallet.', 'Keys and cutting|Ready to take away.'],
        ],
    ],
    'antiques' => [
        'scenes' => ['furniture', 'shelf', 'lamps', 'books', 'copper', 'door'], 'palette' => 'kupfer',
        'find' => 'second hand, vintage, trödel, flohmarkt, antiquitäten, retro',
        'de' => [
            'h' => ['Schon geliebt.', 'Dinge mit Vorleben.'],
            'l' => 'Möbel, Kleidung und Fundstücke, die eine Geschichte mitbringen und noch viele vor sich haben.',
            't' => 'Neu kann jeder.',
            's' => ['Möbel|Geprüft, gepflegt, bereit.', 'Lampen und Kleines|Fundstücke für jedes Regal.', 'Kleidung|Vintage, sorgfältig ausgesucht.', 'Ankauf|Zeigen Sie uns, was Sie haben.', 'Aufarbeitung|Holz und Polster aufgefrischt.', 'Suche|Wir halten die Augen offen.'],
        ],
        'en' => [
            'h' => ['Already loved.', 'Things with a past.'],
            'l' => 'Furniture, clothes and finds that bring a story and have many ahead of them.',
            't' => 'Anyone can do new.',
            's' => ['Furniture|Checked, cared for, ready.', 'Lamps and small things|Finds for every shelf.', 'Clothing|Vintage, carefully chosen.', 'We buy|Show us what you have.', 'Restoration|Wood and upholstery refreshed.', 'Searches|We keep our eyes open.'],
        ],
    ],
    'garden-centre' => [
        'scenes' => ['leaves', 'plant', 'stones', 'water', 'shelf', 'timber'], 'palette' => 'tanne',
        'find' => 'gärtnerei, pflanzen, blumenmarkt, gartenmarkt, plants, nursery',
        'de' => [
            'h' => ['Es wird grün.', 'Mitbringen. Einpflanzen. Zusehen.'],
            'l' => 'Pflanzen, Erde und gute Ratschläge für Fensterbank, Balkon und den ganzen Garten.',
            't' => 'Wer einen Garten hat, hat immer etwas vor.',
            's' => ['Zimmerpflanzen|Für helle und dunkle Ecken.', 'Balkon und Terrasse|Farbe von Frühjahr bis Herbst.', 'Stauden und Gehölze|Wachsen Jahr für Jahr.', 'Kräuter und Gemüse|Vom Beet auf den Teller.', 'Erde und Zubehör|Töpfe, Dünger und Werkzeug.', 'Beratung|Standort nennen, Pflanze finden.'],
        ],
        'en' => [
            'h' => ['Things are turning green.', 'Take home. Plant. Watch.'],
            'l' => 'Plants, soil and good advice for windowsill, balcony and the whole garden.',
            't' => 'Whoever has a garden always has plans.',
            's' => ['House plants|For bright and dark corners.', 'Balcony and terrace|Colour from spring to autumn.', 'Perennials and shrubs|Growing year after year.', 'Herbs and vegetables|From bed to plate.', 'Soil and supplies|Pots, feed and tools.', 'Advice|Name the spot, find the plant.'],
        ],
    ],
    'gifts' => [
        'scenes' => ['parcels', 'swatches', 'books', 'folds', 'plant', 'shelf'], 'palette' => 'rose',
        'find' => 'schreibwaren, papeterie, geschenkladen, bastelbedarf, wohnaccessoires, concept store',
        'de' => [
            'h' => ['Für jemanden, den Sie mögen.', 'Kleine Dinge, große Augen.'],
            'l' => 'Schönes für andere und für sich selbst: Papier, Karten, Keramik und Dinge, die man nicht gesucht hat.',
            't' => 'Ein Geschenk sagt: Ich habe an dich gedacht.',
            's' => ['Karten und Papier|Zum Schreiben von Hand.', 'Wohnen|Vasen, Kerzen und Textilien.', 'Schreiben|Stifte und Hefte, die gut liegen.', 'Für Kinder|Kleine Überraschungen.', 'Verpackung|Wir machen es hübsch.', 'Gutscheine|Wenn Sie sich nicht entscheiden können.'],
        ],
        'en' => [
            'h' => ['For someone you like.', 'Small things, big eyes.'],
            'l' => 'Lovely things for others and yourself: paper, cards, ceramics and what you were not looking for.',
            't' => 'A present says: I thought of you.',
            's' => ['Cards and paper|For writing by hand.', 'Home|Vases, candles and textiles.', 'Writing|Pens and notebooks that feel right.', 'For children|Small surprises.', 'Wrapping|We make it pretty.', 'Vouchers|When you cannot decide.'],
        ],
    ],
    'beds' => [
        'scenes' => ['bed', 'folds', 'room', 'lamps', 'plant', 'towels'], 'palette' => 'himmel',
        'find' => 'matratzen, bettenhaus, boxspringbett, bettwäsche, mattresses',
        'de' => [
            'h' => ['Gute Nacht. Guter Tag.', 'Probeliegen erwünscht.'],
            'l' => 'Betten, Matratzen und Decken, die zu Ihrem Rücken und Ihren Nächten passen.',
            't' => 'Ein Drittel des Lebens hat gute Beratung verdient.',
            's' => ['Matratzen|In Ruhe ausprobiert.', 'Betten|Aus Holz, gepolstert, nach Maß.', 'Decken und Kissen|Für Sommer, Winter und Seitenschläfer.', 'Bettwäsche|Stoffe, die man gern berührt.', 'Schlafberatung|Wie liegen Sie eigentlich?', 'Lieferung|Aufgebaut und altes Bett mitgenommen.'],
        ],
        'en' => [
            'h' => ['Good night. Good day.', 'Please lie down.'],
            'l' => 'Beds, mattresses and duvets to suit your back and your nights.',
            't' => 'A third of your life deserves good advice.',
            's' => ['Mattresses|Tried out in peace.', 'Beds|In wood, upholstered, made to measure.', 'Duvets and pillows|For summer, winter and side sleepers.', 'Bed linen|Fabrics you like to touch.', 'Sleep advice|How do you lie, actually?', 'Delivery|Set up, and the old bed taken away.'],
        ],
    ],
];
