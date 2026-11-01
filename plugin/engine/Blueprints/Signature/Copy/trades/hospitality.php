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
    'restaurant' => [
        'scenes' => ['table', 'glasses', 'bread', 'lamps', 'plant', 'coffee'], 'palette' => null,
        'find' => 'gasthaus, gaststätte, gasthof, speiselokal, steakhouse',
        'de' => [
            'h' => ['Gutes Essen. Lange Abende.', 'Setzen Sie sich. Wir kochen.'],
            'l' => 'Eine Küche mit frischen Zutaten, eine Karte, die mit den Jahreszeiten geht, und ein Tisch, an dem man gern bleibt.',
            't' => 'Die schönsten Abende enden später als geplant.',
            's' => ['Mittagstisch|Frisch gekocht für die Pause.', 'Abendkarte|Gerichte, für die man sich Zeit nimmt.', 'Weine|Ausgesucht, damit sie zum Essen passen.', 'Feiern|Geburtstage, Hochzeiten und alles dazwischen.', 'Vegetarisch und vegan|Eigene Ideen und volle Aromen.', 'Terrasse|Draußen sitzen, sobald es warm wird.'],
        ],
        'en' => [
            'h' => ['Good food. Long evenings.', 'Take a seat. We will cook.'],
            'l' => 'A kitchen with fresh ingredients, a menu that follows the seasons and a table where you will want to stay.',
            't' => 'The best evenings end later than planned.',
            's' => ['Lunch|Freshly cooked for your break.', 'Evening menu|Dishes worth taking time for.', 'Wine|Chosen to go with the food.', 'Celebrations|Birthdays, weddings and everything in between.', 'Vegetarian and vegan|Ideas of their own, full of flavour.', 'Terrace|Sitting outside as soon as it turns warm.'],
        ],
    ],
    'cafe' => [
        'scenes' => ['coffee', 'bread', 'shelf', 'table', 'plant', 'lamps'], 'palette' => 'sand',
        'find' => 'kaffeehaus, bistro, konditorei, coffee shop',
        'de' => [
            'h' => ['Kaffee, der den Tag schöner macht.', 'Erst einmal Kaffee.'],
            'l' => 'Sorgfältig gebrühter Kaffee, hausgemachter Kuchen und ein Platz am Fenster.',
            't' => 'Manche Pausen sind das Beste am ganzen Tag.',
            's' => ['Kaffee|Vom schnellen Espresso bis zur langsamen Filtertasse.', 'Frühstück|Süß oder herzhaft, gern auch spät.', 'Kuchen|Selbst gebacken, solange der Vorrat reicht.', 'Mittags|Kleine Gerichte, frisch zubereitet.', 'Bohnen für zu Hause|Frisch geröstet und passend gemahlen.', 'Kleine Feiern|Ein Raum für besondere Runden.'],
        ],
        'en' => [
            'h' => ['Coffee that makes the day better.', 'Coffee first.'],
            'l' => 'Carefully brewed coffee, homemade cake and a seat by the window.',
            't' => 'Some breaks are the best part of the whole day.',
            's' => ['Coffee|From a quick espresso to a slow filter cup.', 'Breakfast|Sweet or savoury, and gladly late.', 'Cake|Baked here, while it lasts.', 'Lunch|Small dishes, freshly made.', 'Beans for home|Freshly roasted and ground to suit.', 'Small parties|A room for special gatherings.'],
        ],
    ],
    'bar' => [
        'scenes' => ['glasses', 'lamps', 'table', 'shelf', 'coffee', 'door'], 'palette' => 'pflaume',
        'find' => 'cocktailbar, weinbar, kneipe, pub, lounge',
        'de' => [
            'h' => ['Der Abend fängt hier an.', 'Gute Drinks. Gute Gesellschaft.'],
            'l' => 'Klassische Drinks, eigene Ideen und Licht, in dem alle gut aussehen.',
            't' => 'Ein guter Drink braucht Eis, Geduld und jemanden gegenüber.',
            's' => ['Klassiker|Gerührt oder geschüttelt, wie es sich gehört.', 'Eigene Drinks|Rezepte, die es nur hier gibt.', 'Ohne Alkohol|Mit derselben Sorgfalt gemixt.', 'Wein und Bier|Eine kleine, gut gewählte Auswahl.', 'Kleinigkeiten|Etwas Gutes zum Teilen.', 'Private Abende|Die Bar für Ihre Runde.'],
        ],
        'en' => [
            'h' => ['The evening starts here.', 'Good drinks. Good company.'],
            'l' => 'Classic drinks, ideas of our own and light that flatters everyone.',
            't' => 'A good drink needs ice, patience and someone across the table.',
            's' => ['Classics|Stirred or shaken, as they should be.', 'House drinks|Recipes you will only find here.', 'Without alcohol|Mixed with the same care.', 'Wine and beer|A small, well-chosen selection.', 'Small plates|Something good to share.', 'Private evenings|The bar for your party.'],
        ],
    ],
    'hotel' => [
        'scenes' => ['bed', 'room', 'table', 'towels', 'coffee', 'door'], 'palette' => 'petrol',
        'find' => 'pension, gästehaus, hostel, bed and breakfast, zimmer',
        'de' => [
            'h' => ['Schön, dass Sie da sind.', 'Gut schlafen. Schön aufwachen.'],
            'l' => 'Ruhige Zimmer, ein gutes Frühstück und Menschen, die sich freuen, dass Sie gekommen sind.',
            't' => 'Zu Hause ist es am schönsten. Hier kommt es ziemlich nah heran.',
            's' => ['Zimmer|Gute Betten, frische Wäsche, viel Ruhe.', 'Frühstück|Mit Zeit und regionalen Zutaten.', 'Familien|Platz für Groß und Klein.', 'Tagungen|Räume, in denen gedacht werden kann.', 'Feiern|Feste, nach denen niemand mehr fahren muss.', 'Umgebung|Unsere Tipps für Wege, Orte und Restaurants.'],
        ],
        'en' => [
            'h' => ['Lovely to have you here.', 'Sleep well. Wake up happy.'],
            'l' => 'Quiet rooms, a good breakfast and people who are glad you came.',
            't' => 'There is no place like home. This comes fairly close.',
            's' => ['Rooms|Good beds, fresh linen, plenty of quiet.', 'Breakfast|With time and regional ingredients.', 'Families|Space for big and small.', 'Meetings|Rooms made for thinking.', 'Celebrations|Parties after which nobody has to drive.', 'Out and about|Our tips for walks, places and restaurants.'],
        ],
    ],
    'catering' => [
        'scenes' => ['table', 'bread', 'glasses', 'plant', 'coffee', 'shelf'], 'palette' => null,
        'find' => 'partyservice, caterer, buffet',
        'de' => [
            'h' => ['Sie feiern. Wir kochen.', 'Gutes Essen kommt zu Ihnen.'],
            'l' => 'Vom kleinen Empfang bis zum großen Fest: Wir kochen, liefern und richten alles so an, dass Sie Gast sein können.',
            't' => 'Wer gastgibt, soll auch mitfeiern dürfen.',
            's' => ['Hochzeiten|Ein Menü, an das man sich erinnert.', 'Firmenfeiern|Vom Frühstück bis zum Sommerfest.', 'Buffet|Reichlich, frisch und schön angerichtet.', 'Fingerfood|Kleine Bissen für lange Gespräche.', 'Vegetarisch und vegan|Mitgedacht von Anfang an.', 'Service vor Ort|Geschirr, Personal und Aufbau auf Wunsch dabei.'],
        ],
        'en' => [
            'h' => ['You celebrate. We cook.', 'Good food comes to you.'],
            'l' => 'From a small reception to a grand party: we cook, deliver and set everything out so that you can be a guest.',
            't' => 'Whoever hosts should get to celebrate too.',
            's' => ['Weddings|A menu people remember.', 'Company events|From breakfast to the summer party.', 'Buffets|Plentiful, fresh and beautifully arranged.', 'Finger food|Small bites for long conversations.', 'Vegetarian and vegan|Thought of from the start.', 'Service on site|Tableware, staff and set-up on request.'],
        ],
    ],
    'bakery' => [
        'scenes' => ['bread', 'coffee', 'shelf', 'table', 'timber', 'plant'], 'palette' => 'sand',
        'find' => 'bäcker, konditor, torten, brot, baker',
        'de' => [
            'h' => ['Brot braucht Zeit.', 'Morgens duftet es zuerst bei uns.'],
            'l' => 'Wir backen mit langer Teigruhe, gutem Mehl und den Händen. Das schmeckt man.',
            't' => 'Mehl, Wasser, Salz und Geduld. Mehr braucht gutes Brot nicht.',
            's' => ['Brot|Kräftige Kruste, saftige Krume.', 'Brötchen|Außen knusprig, innen leicht.', 'Feingebäck|Croissants, Schnecken und Süßes zum Kaffee.', 'Torten|Für Geburtstage und große Tage.', 'Snacks|Frisch belegt für unterwegs.', 'Vorbestellung|Reservieren und einfach abholen.'],
        ],
        'en' => [
            'h' => ['Bread takes time.', 'The morning smells best at ours.'],
            'l' => 'We bake with long-rested dough, good flour and our hands. You can taste it.',
            't' => 'Flour, water, salt and patience. Good bread needs nothing more.',
            's' => ['Bread|A strong crust, a moist crumb.', 'Rolls|Crisp outside, light inside.', 'Pastries|Croissants, swirls and something sweet with coffee.', 'Cakes|For birthdays and big days.', 'Snacks|Freshly filled, to take away.', 'Order ahead|Reserve and simply collect.'],
        ],
    ],
    'butcher' => [
        'scenes' => ['table', 'bread', 'glasses', 'timber', 'shelf', 'lamps'], 'palette' => 'rubin',
        'find' => 'metzger, fleischer, schlachter, wurst, butcher shop',
        'de' => [
            'h' => ['Fleisch mit Herkunft.', 'Handwerk, das man schmeckt.'],
            'l' => 'Wir zerlegen, würzen und räuchern selbst. Woher unser Fleisch kommt, sagen wir Ihnen gern an der Theke.',
            't' => 'Gutes Fleisch braucht einen kurzen Weg und einen langen Atem.',
            's' => ['Frisches Fleisch|Zugeschnitten, wie Sie es brauchen.', 'Wurst und Schinken|Nach eigenen Rezepten, in der eigenen Küche.', 'Zum Grillen|Mariniert, gefüllt oder pur.', 'Heiße Theke|Mittags frisch gekocht, zum Mitnehmen.', 'Partyservice|Platten und Braten für Ihr Fest.', 'Vorbestellung|Anrufen, reservieren, abholen.'],
        ],
        'en' => [
            'h' => ['Meat with a story.', 'Craft you can taste.'],
            'l' => 'We cut, season and smoke everything ourselves. Ask at the counter and we will gladly tell you where our meat comes from.',
            't' => 'Good meat needs a short journey and a long breath.',
            's' => ['Fresh meat|Cut the way you need it.', 'Sausages and ham|Our own recipes, made in our own kitchen.', 'For the grill|Marinated, stuffed or plain.', 'Hot counter|Freshly cooked at midday, to take away.', 'Party service|Platters and roasts for your celebration.', 'Order ahead|Call, reserve, collect.'],
        ],
    ],
    'mill' => [
        'scenes' => ['bread', 'stones', 'shelf', 'leaves', 'timber', 'table'], 'palette' => 'weizen',
        'find' => 'müller, mehl, hofladen, getreide',
        'de' => [
            'h' => ['Vom Korn zum Mehl.', 'Hier wird noch gemahlen.'],
            'l' => 'Wir mahlen Getreide aus der Region und verkaufen es dort, wo es entsteht: direkt bei uns in der Mühle.',
            't' => 'Gutes Mehl erkennt man am Duft.',
            's' => ['Mehle|Weizen, Dinkel und Roggen in vielen Sorten.', 'Müsli und Flocken|Frisch gequetscht und selbst gemischt.', 'Backzutaten|Alles, was in einen guten Teig gehört.', 'Hofladen|Regionales von Nachbarn, die wir kennen.', 'Mühlenführung|Zusehen, wie aus Korn Mehl wird.', 'Geschenkkörbe|Zusammengestellt nach Ihren Wünschen.'],
        ],
        'en' => [
            'h' => ['From grain to flour.', 'We still mill here.'],
            'l' => 'We mill grain from the region and sell it where it is made: right here at the mill.',
            't' => 'You know good flour by its scent.',
            's' => ['Flour|Wheat, spelt and rye in many varieties.', 'Muesli and flakes|Freshly rolled and mixed by us.', 'Baking ingredients|Everything that belongs in a good dough.', 'Farm shop|Local goods from neighbours we know.', 'Mill tours|Watch grain turn into flour.', 'Gift baskets|Put together just as you like.'],
        ],
    ],
    'pizzeria' => [
        'scenes' => ['bread', 'table', 'glasses', 'lamps', 'timber', 'shelf'], 'palette' => 'rubin',
        'find' => 'pizza, italiener, italienisches restaurant, pasta, italian',
        'de' => [
            'h' => ['Heiß. Dünn. Echt.', 'Teig braucht Zeit. Pizza nicht.'],
            'l' => 'Frischer Teig, gute Tomaten und ein sehr heißer Ofen: mehr braucht es nicht für einen gelungenen Abend.',
            't' => 'Über Pizza streitet man nicht. Man teilt sie.',
            's' => ['Pizza|Klassisch belegt oder nach Saison.', 'Pasta|Einfach, frisch und reichlich.', 'Antipasti|Der beste Grund, früher zu kommen.', 'Dolci|Ein süßer Schluss mit Espresso.', 'Zum Mitnehmen|Bestellen, abholen, genießen.', 'Feiern|Lange Tische und viele Teller.'],
        ],
        'en' => [
            'h' => ['Hot. Thin. Real.', 'Dough takes time. Pizza doesn\'t.'],
            'l' => 'Fresh dough, good tomatoes and a very hot oven: a good evening needs no more.',
            't' => 'You do not argue about pizza. You share it.',
            's' => ['Pizza|Classic toppings or by season.', 'Pasta|Simple, fresh and plentiful.', 'Antipasti|The best reason to come early.', 'Dolci|A sweet ending with espresso.', 'Takeaway|Order, collect, enjoy.', 'Parties|Long tables and many plates.'],
        ],
    ],
    'snack-bar' => [
        'scenes' => ['bread', 'coffee', 'lamps', 'table', 'shelf', 'bottles'], 'palette' => 'signal',
        'find' => 'döner, kebab, burger, currywurst, fast food, bistro, takeaway',
        'de' => [
            'h' => ['Schnell. Frisch. Satt.', 'Mittag, wie er sein soll.'],
            'l' => 'Ehrliches Essen auf die Hand oder an den Tisch, frisch gemacht, während Sie zusehen.',
            't' => 'Hunger wartet nicht gern.',
            's' => ['Klassiker|Was Stammgäste immer bestellen.', 'Tagesgericht|Jeden Tag etwas anderes.', 'Vegetarisch|Mehr als eine Beilage.', 'Beilagen|Knusprig, frisch und selbst gemacht.', 'Getränke|Kalt, heiß und zum Mitnehmen.', 'Vorbestellung|Anrufen, abholen, weiter.'],
        ],
        'en' => [
            'h' => ['Quick. Fresh. Filling.', 'Lunch as it should be.'],
            'l' => 'Honest food in your hand or at the table, freshly made while you watch.',
            't' => 'Hunger does not like to wait.',
            's' => ['Classics|What the regulars always order.', 'Dish of the day|Something else every day.', 'Vegetarian|More than a side dish.', 'Sides|Crisp, fresh and home-made.', 'Drinks|Cold, hot and to go.', 'Pre-order|Call, collect, carry on.'],
        ],
    ],
    'food-truck' => [
        'scenes' => ['bread', 'city', 'lamps', 'swatches', 'glasses', 'circle'], 'palette' => 'zitrone',
        'find' => 'streetfood, food truck, mobiler imbiss, street food',
        'de' => [
            'h' => ['Wir kommen angerollt.', 'Gutes Essen parkt gleich hier.'],
            'l' => 'Unsere Küche hat Räder: auf Märkten, Festivals und bei Ihnen auf dem Hof.',
            't' => 'Der beste Tisch der Stadt steht heute dort, wo wir halten.',
            's' => ['Straßenküche|Kleine Karte, frisch zubereitet.', 'Firmenlunch|Mittag direkt vor Ihrem Büro.', 'Hochzeiten|Der Mitternachtssnack, an den alle denken.', 'Festivals|Schnell, gut und in großer Zahl.', 'Private Feiern|Wir kochen, Sie feiern.', 'Standorte|Wo wir diese Woche stehen.'],
        ],
        'en' => [
            'h' => ['We roll up to you.', 'Good food parks right here.'],
            'l' => 'Our kitchen has wheels: at markets, festivals and in your own yard.',
            't' => 'The best table in town is wherever we stop today.',
            's' => ['Street kitchen|A small menu, freshly made.', 'Office lunch|Midday right outside your office.', 'Weddings|The midnight snack everyone remembers.', 'Festivals|Quick, good and in large numbers.', 'Private parties|We cook, you celebrate.', 'Locations|Where we stand this week.'],
        ],
    ],
    'ice-cream' => [
        'scenes' => ['swatches', 'spheres', 'table', 'shelf', 'coffee', 'glasses'], 'palette' => 'himmel',
        'find' => 'eiscafé, eisdiele, gelato, softeis, ice cream',
        'de' => [
            'h' => ['Zwei Kugeln Sommer.', 'Kalt gerührt. Warm empfohlen.'],
            'l' => 'Eis aus der eigenen Küche, mit echten Früchten, guter Milch und Sorten, die mit den Monaten wechseln.',
            't' => 'Glück schmilzt. Man muss sich beeilen.',
            's' => ['Milcheis|Cremig und nicht zu süß.', 'Fruchtsorbets|Viel Frucht und ohne Milch.', 'Eisbecher|Groß genug zum Teilen.', 'Kaffee und Kuchen|Auch an kühlen Tagen.', 'Eistorten|Für Geburtstage und Feste.', 'Eiswagen|Wir kommen zu Ihrer Feier.'],
        ],
        'en' => [
            'h' => ['Two scoops of summer.', 'Churned cold. Warmly recommended.'],
            'l' => 'Ice cream from our own kitchen, with real fruit, good milk and flavours that change with the months.',
            't' => 'Happiness melts. You have to hurry.',
            's' => ['Dairy ice cream|Creamy and not too sweet.', 'Sorbets|Plenty of fruit and no milk.', 'Sundaes|Big enough to share.', 'Coffee and cake|On cool days too.', 'Ice cream cakes|For birthdays and parties.', 'Ice cream cart|We come to your party.'],
        ],
    ],
    'brewery' => [
        'scenes' => ['glasses', 'copper', 'table', 'timber', 'lamps', 'leaves'], 'palette' => 'weizen',
        'find' => 'brauhaus, bier, craft beer, wirtshaus, biergarten, pub',
        'de' => [
            'h' => ['Gebraut, wo Sie sitzen.', 'Wasser, Malz, Hopfen, Zeit.'],
            'l' => 'Eigenes Bier, eine ehrliche Küche und Tische, an denen man schnell ins Gespräch kommt.',
            't' => 'Ein Bier ist so lange gut, wie die Gesellschaft es ist.',
            's' => ['Unsere Biere|Vom Hellen bis zum Saisonbier.', 'Küche|Deftig, frisch und passend zum Glas.', 'Biergarten|Unter Bäumen, solange es hell ist.', 'Brauereiführung|Sehen, riechen, probieren.', 'Feiern|Räume für Runden jeder Größe.', 'Für zu Hause|Flaschen, Kisten und Fässchen.'],
        ],
        'en' => [
            'h' => ['Brewed where you sit.', 'Water, malt, hops, time.'],
            'l' => 'Our own beer, honest cooking and tables where people soon start talking.',
            't' => 'A beer is good for as long as the company is.',
            's' => ['Our beers|From pale lager to seasonal brews.', 'Kitchen|Hearty, fresh and made to match.', 'Beer garden|Under trees while the light lasts.', 'Brewery tour|See, smell, taste.', 'Parties|Rooms for groups of any size.', 'To take home|Bottles, crates and small kegs.'],
        ],
    ],
    'winery' => [
        'scenes' => ['glasses', 'bottles', 'leaves', 'stones', 'arches', 'table'], 'palette' => 'pflaume',
        'find' => 'winzer, weinbau, weinprobe, weinberg, vineyard, wine tasting',
        'de' => [
            'h' => ['Aus dem Weinberg. Aus unserer Hand.', 'Jedes Jahr ein neuer Anfang.'],
            'l' => 'Wir bauen Wein an, lesen, keltern und warten, bis er so schmeckt wie der Hang, von dem er kommt.',
            't' => 'Wein ist Geduld, in Flaschen gefüllt.',
            's' => ['Unsere Weine|Weiß, rot und rosé aus eigenen Lagen.', 'Weinprobe|Einschenken, erzählen, vergleichen.', 'Weinberg|Mit uns zwischen die Reben.', 'Hofverkauf|Direkt vom Keller in Ihren Kofferraum.', 'Feste und Feiern|Lange Abende auf dem Gut.', 'Präsente|Verpackt, wie man sie gern bekommt.'],
        ],
        'en' => [
            'h' => ['From the vineyard. From our hands.', 'Every year a new beginning.'],
            'l' => 'We grow wine, harvest, press and wait until it tastes like the slope it comes from.',
            't' => 'Wine is patience in a bottle.',
            's' => ['Our wines|White, red and rosé from our own slopes.', 'Tastings|Pouring, telling, comparing.', 'Vineyard walks|Among the vines with us.', 'Cellar door|Straight from the cellar to your boot.', 'Celebrations|Long evenings on the estate.', 'Gifts|Wrapped the way people like to get them.'],
        ],
    ],
    'holiday-home' => [
        'scenes' => ['bed', 'room', 'house', 'coffee', 'door', 'leaves'], 'palette' => 'himmel',
        'find' => 'ferienhaus, fewo, chalet, apartment, unterkunft, vacation rental',
        'de' => [
            'h' => ['Ankommen. Ausatmen.', 'Ihr Zuhause auf Zeit.'],
            'l' => 'Eine Unterkunft mit allem, was man braucht, und wenig, was man nicht vermisst.',
            't' => 'Urlaub beginnt, wenn der Schlüssel im Schloss dreht.',
            's' => ['Die Unterkunft|Räume, Betten und Ausstattung.', 'Küche|Kochen, wann und was Sie möchten.', 'Draußen|Garten, Terrasse und frische Luft.', 'Umgebung|Unsere liebsten Wege und Orte.', 'Familien|Platz zum Spielen und Schlafen.', 'Anreise|Schlüssel, Parken und erste Tipps.'],
        ],
        'en' => [
            'h' => ['Arrive. Breathe out.', 'Your home for a while.'],
            'l' => 'A place with everything you need and little you will not miss.',
            't' => 'The holiday starts when the key turns in the lock.',
            's' => ['The house|Rooms, beds and equipment.', 'Kitchen|Cook when and what you like.', 'Outdoors|Garden, terrace and fresh air.', 'Around here|Our favourite walks and places.', 'Families|Room to play and to sleep.', 'Arrival|Keys, parking and first tips.'],
        ],
    ],
    'camping' => [
        'scenes' => ['leaves', 'water', 'timber', 'lamps', 'stones', 'coffee'], 'palette' => 'tanne',
        'find' => 'camping, wohnmobilstellplatz, glamping, zeltplatz, campground',
        'de' => [
            'h' => ['Morgens Tau. Abends Sterne.', 'Ein Platz unter freiem Himmel.'],
            'l' => 'Stellplätze für Zelt, Wohnwagen und Wohnmobil, mit guten Sanitäranlagen und viel Grün dazwischen.',
            't' => 'Wer draußen schläft, wacht anders auf.',
            's' => ['Stellplätze|Für Zelt, Wagen und Mobil.', 'Mietunterkünfte|Komfort ohne Aufbau.', 'Sanitär|Sauber und mit warmem Wasser.', 'Kiosk und Brötchen|Frühstück ohne weite Wege.', 'Kinder|Spielplatz und viel Auslauf.', 'Umgebung|Wandern, Rad fahren, baden.'],
        ],
        'en' => [
            'h' => ['Dew in the morning. Stars at night.', 'A place under the open sky.'],
            'l' => 'Pitches for tent, caravan and motorhome, with good facilities and plenty of green in between.',
            't' => 'Those who sleep outside wake up differently.',
            's' => ['Pitches|For tent, caravan and motorhome.', 'Rentals|Comfort without setting up.', 'Facilities|Clean and with hot water.', 'Shop and rolls|Breakfast without long walks.', 'Children|Playground and room to run.', 'Around here|Hiking, cycling, swimming.'],
        ],
    ],
    'asian' => [
        'scenes' => ['bowl', 'table', 'lamps', 'bread', 'glasses', 'plant'], 'palette' => 'nacht',
        'find' => 'sushi, chinesisch, thai, vietnamesisch, indisch, japanisch, ramen, chinese, indian',
        'de' => [
            'h' => ['Schärfe, Frische, Dampf.', 'Viele kleine Teller, ein langer Abend.'],
            'l' => 'Frische Kräuter, heiße Pfannen und Gerichte, die von weit her kommen und hier zu Hause sind.',
            't' => 'Man bestellt zu viel. Das ist Absicht.',
            's' => ['Vorspeisen|Klein, bunt und zum Teilen.', 'Suppen und Schalen|Wärmen von innen.', 'Aus dem Wok|Schnell, heiß und knackig.', 'Vegetarisch und vegan|Mit Tofu, Gemüse und Gewürz.', 'Mittagskarte|Frisch gekocht, zügig serviert.', 'Zum Mitnehmen|Gut verpackt, noch heiß.'],
        ],
        'en' => [
            'h' => ['Spice, freshness, steam.', 'Many small plates, one long evening.'],
            'l' => 'Fresh herbs, hot pans and dishes that come from far away and are at home here.',
            't' => 'You order too much. That is the idea.',
            's' => ['Starters|Small, colourful and for sharing.', 'Soups and bowls|Warmth from within.', 'From the wok|Quick, hot and crisp.', 'Vegetarian and vegan|With tofu, vegetables and spice.', 'Lunch menu|Freshly cooked, swiftly served.', 'Takeaway|Well packed and still hot.'],
        ],
    ],
    'coffee-roaster' => [
        'scenes' => ['coffee', 'copper', 'parcels', 'shelf', 'timber', 'lamps'], 'palette' => 'kupfer',
        'find' => 'rösterei, kaffeebohnen, espresso, barista, roaster',
        'de' => [
            'h' => ['Langsam geröstet.', 'Wach werden kann so schön sein.'],
            'l' => 'Wir rösten in kleinen Mengen, probieren jede Charge und erzählen gern, woher die Bohnen kommen.',
            't' => 'Guter Kaffee braucht keinen Zucker. Aber er verzeiht ihn.',
            's' => ['Espresso|Kräftig, rund und mit Körper.', 'Filterkaffee|Klar, fruchtig und fein.', 'Tasse vor Ort|Trinken, wo geröstet wird.', 'Barista-Kurse|Mahlen, brühen, schäumen.', 'Büro und Gastronomie|Bohnen, Maschinen und Beratung.', 'Abo|Frisch geröstet, regelmäßig geliefert.'],
        ],
        'en' => [
            'h' => ['Roasted slowly.', 'Waking up can be this good.'],
            'l' => 'We roast in small batches, taste every one and love to tell where the beans come from.',
            't' => 'Good coffee needs no sugar. But it forgives it.',
            's' => ['Espresso|Strong, round and full-bodied.', 'Filter coffee|Clear, fruity and fine.', 'A cup here|Drink it where it is roasted.', 'Barista classes|Grind, brew, froth.', 'Offices and restaurants|Beans, machines and advice.', 'Subscription|Freshly roasted, regularly delivered.'],
        ],
    ],
    'private-chef' => [
        'scenes' => ['table', 'bread', 'glasses', 'bowl', 'plant', 'lamps'], 'palette' => 'ton',
        'find' => 'mietkoch, kochkurs, koch, cooking class',
        'de' => [
            'h' => ['Ihr Tisch. Unsere Küche.', 'Kochen ist eine Einladung.'],
            'l' => 'Wir kochen bei Ihnen zu Hause oder mit Ihnen gemeinsam, frisch und nach Ihren Wünschen.',
            't' => 'Die besten Gespräche entstehen neben dem Herd.',
            's' => ['Menü zu Hause|Einkaufen, kochen, servieren, aufräumen.', 'Kochkurse|Handgriffe, die man behält.', 'Teamabende|Zusammen schneiden, zusammen essen.', 'Feste|Mehrere Gänge für viele Gäste.', 'Besondere Ernährung|Vegan, glutenfrei, verträglich.', 'Gutscheine|Ein Abend zum Verschenken.'],
        ],
        'en' => [
            'h' => ['Your table. Our kitchen.', 'Cooking is an invitation.'],
            'l' => 'We cook in your home or together with you, fresh and to your wishes.',
            't' => 'The best conversations happen next to the stove.',
            's' => ['Dinner at home|Shopping, cooking, serving, clearing up.', 'Cookery classes|Skills that stay with you.', 'Team evenings|Chop together, eat together.', 'Celebrations|Several courses for many guests.', 'Special diets|Vegan, gluten-free, easy to digest.', 'Vouchers|An evening to give away.'],
        ],
    ],
    'nightclub' => [
        'scenes' => ['lamps', 'ribbons', 'glasses', 'servers', 'stairs', 'door'], 'palette' => 'flieder',
        'find' => 'disco, diskothek, tanzlokal, party, club',
        'de' => [
            'h' => ['Bis es hell wird.', 'Musik zuerst.'],
            'l' => 'Ein Raum, ein guter Klang und Menschen, die gekommen sind, um zu tanzen.',
            't' => 'Zu Hause ist es auch schön. Aber leiser.',
            's' => ['Programm|Wer auflegt und was läuft.', 'Bar|Drinks, die schnell kommen.', 'Lounge|Ein Platz zum Durchatmen.', 'Reservierung|Tische für Gruppen.', 'Vermietung|Der Club für Ihre eigene Nacht.', 'Einlass|Alter, Garderobe und Regeln.'],
        ],
        'en' => [
            'h' => ['Until it gets light.', 'Music first.'],
            'l' => 'One room, good sound and people who came to dance.',
            't' => 'Home is nice too. But quieter.',
            's' => ['Programme|Who plays and what is on.', 'Bar|Drinks that come quickly.', 'Lounge|A place to catch your breath.', 'Reservations|Tables for groups.', 'Hire|The club for your own night.', 'Entry|Age, cloakroom and rules.'],
        ],
    ],
];
