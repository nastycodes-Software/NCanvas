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
    'design' => [
        'scenes' => ['swatches', 'spheres', 'books', 'folds', 'ribbons', 'arches'], 'palette' => null,
        'find' => 'grafikdesign, branding, designer, corporate design',
        'de' => [
            'h' => ['Gestaltung mit einer Meinung.', 'Marken, die man wiedererkennt.'],
            'l' => 'Wir entwickeln Erscheinungsbilder, Verpackungen und Publikationen, die auf den ersten Blick stimmen und auf den zweiten halten.',
            't' => 'Gutes Design erklärt sich nicht. Es zeigt.',
            's' => ['Markenentwicklung|Name, Zeichen und Haltung aus einem Gedanken.', 'Erscheinungsbild|Schrift, Farbe und Bild als System.', 'Verpackung|Der erste Moment, in dem man ein Produkt berührt.', 'Editorial|Bücher, Magazine und Berichte, die gelesen werden.', 'Digitales Design|Oberflächen mit derselben Sorgfalt wie Gedrucktes.', 'Leitsysteme|Orientierung, die zum Ort gehört.'],
        ],
        'en' => [
            'h' => ['Design with an opinion.', 'Brands you recognise.'],
            'l' => 'We develop identities, packaging and publications that feel right at first sight and hold up at the second.',
            't' => 'Good design does not explain itself. It shows.',
            's' => ['Brand development|Name, mark and stance from one thought.', 'Identity|Type, colour and image as a system.', 'Packaging|The first moment you touch a product.', 'Editorial|Books, magazines and reports that get read.', 'Digital design|Screens with the same care as print.', 'Wayfinding|Orientation that belongs to the place.'],
        ],
    ],
    'marketing' => [
        'scenes' => ['ribbons', 'phone', 'swatches', 'laptop', 'circle', 'spheres'], 'palette' => null,
        'find' => 'werbeagentur, pr agentur, kommunikation, advertising agency',
        'de' => [
            'h' => ['Gesehen werden. Von den Richtigen.', 'Marketing, das man gern sieht.'],
            'l' => 'Wir finden heraus, was Ihre Kundschaft bewegt, und machen daraus Kampagnen, die Wirkung zeigen.',
            't' => 'Aufmerksamkeit bekommt, wer etwas zu sagen hat.',
            's' => ['Strategie|Wen erreichen, womit und warum gerade jetzt.', 'Kampagnen|Eine Idee, durchgezogen auf allen Kanälen.', 'Suchmaschinen|Gefunden werden, wenn gesucht wird.', 'Soziale Medien|Inhalte mit eigenem Ton.', 'Texte und Inhalte|Worte, die man zu Ende liest.', 'Auswertung|Sehen, was wirkt, und lassen, was nicht wirkt.'],
        ],
        'en' => [
            'h' => ['Be seen. By the right people.', 'Marketing people like to see.'],
            'l' => 'We find out what moves your customers and turn it into campaigns that have an effect.',
            't' => 'Attention goes to those with something to say.',
            's' => ['Strategy|Whom to reach, with what, and why right now.', 'Campaigns|One idea, carried through every channel.', 'Search|Being found when people are looking.', 'Social media|Content with a voice of its own.', 'Words and content|Texts people read to the end.', 'Analysis|Seeing what works and dropping what does not.'],
        ],
    ],
    'photography' => [
        'scenes' => ['lens', 'room', 'folds', 'arches', 'plant', 'glasses'], 'palette' => 'tinte',
        'find' => 'fotograf, fotografin, hochzeitsfotograf, fotostudio, photographer',
        'de' => [
            'h' => ['Bilder, die bleiben.', 'Der richtige Moment. Festgehalten.'],
            'l' => 'Porträts, Reportagen und Produktbilder mit natürlichem Licht und einem ruhigen Blick.',
            't' => 'Ein gutes Bild zeigt mehr, als man in dem Moment gesehen hat.',
            's' => ['Porträt|Bilder, auf denen Sie sich wiedererkennen.', 'Hochzeit|Ein ganzer Tag, unaufdringlich begleitet.', 'Unternehmen|Menschen und Räume, wie sie wirklich sind.', 'Produkte|Klare Bilder für Shop und Katalog.', 'Architektur|Gebäude im richtigen Licht.', 'Familie|Echte Momente statt Aufstellung.'],
        ],
        'en' => [
            'h' => ['Pictures that stay.', 'The right moment. Kept.'],
            'l' => 'Portraits, stories and product pictures with natural light and a calm eye.',
            't' => 'A good picture shows more than you saw at the time.',
            's' => ['Portraits|Pictures in which you recognise yourself.', 'Weddings|A whole day, followed discreetly.', 'Companies|People and places as they really are.', 'Products|Clear pictures for shop and catalogue.', 'Architecture|Buildings in the right light.', 'Families|Real moments instead of line-ups.'],
        ],
    ],
    'web' => [
        'scenes' => ['laptop', 'phone', 'swatches', 'ribbons', 'desk', 'spheres'], 'palette' => null,
        'find' => 'webdesign, webentwicklung, internetagentur, website',
        'de' => [
            'h' => ['Websites, die arbeiten.', 'Ihr bester Auftritt im Netz.'],
            'l' => 'Wir gestalten und entwickeln Websites, die schnell laden, klar führen und sich leicht pflegen lassen.',
            't' => 'Eine gute Website beantwortet die Frage, bevor man sie stellt.',
            's' => ['Konzept|Inhalte ordnen, bevor gestaltet wird.', 'Gestaltung|Ein Auftritt, der zu Ihnen passt.', 'Entwicklung|Schnell, zugänglich und sauber gebaut.', 'Onlineshops|Einkaufen ohne Umwege.', 'Sichtbarkeit|Technik und Inhalte, die Suchmaschinen verstehen.', 'Pflege|Updates und Änderungen, zuverlässig erledigt.'],
        ],
        'en' => [
            'h' => ['Websites that work.', 'Your best side, online.'],
            'l' => 'We design and develop websites that load fast, guide clearly and are easy to look after.',
            't' => 'A good website answers the question before it is asked.',
            's' => ['Concept|Sorting content before designing.', 'Design|A look that suits you.', 'Development|Fast, accessible and cleanly built.', 'Online shops|Shopping without detours.', 'Visibility|Technology and content that search engines understand.', 'Maintenance|Updates and changes, reliably done.'],
        ],
    ],
    'video' => [
        'scenes' => ['lens', 'lamps', 'folds', 'city', 'ribbons', 'laptop'], 'palette' => 'nacht',
        'find' => 'videograf, imagefilm, filmproduktion, drohnenaufnahmen, videographer',
        'de' => [
            'h' => ['Bewegte Bilder, die bewegen.', 'Ruhe bitte. Und Action.'],
            'l' => 'Wir drehen Filme für Unternehmen, Marken und Menschen, von der Idee bis zum letzten Schnitt.',
            't' => 'Eine gute Geschichte braucht selten mehr als zwei Minuten.',
            's' => ['Imagefilme|Zeigen, wer Sie sind.', 'Produktvideos|Sehen, wie es funktioniert.', 'Social Media|Kurz, hochkant und auf den Punkt.', 'Veranstaltungen|Der Tag, noch einmal erlebt.', 'Luftaufnahmen|Der Blick von oben.', 'Schnitt und Ton|Der Feinschliff, den man spürt.'],
        ],
        'en' => [
            'h' => ['Moving pictures that move.', 'Quiet please. And action.'],
            'l' => 'We shoot films for companies, brands and people, from the idea to the final cut.',
            't' => 'A good story rarely needs more than two minutes.',
            's' => ['Company films|Showing who you are.', 'Product videos|Seeing how it works.', 'Social media|Short, upright and to the point.', 'Events|The day, lived once more.', 'Aerials|The view from above.', 'Editing and sound|The finish you can feel.'],
        ],
    ],
    'illustration' => [
        'scenes' => ['easel', 'swatches', 'books', 'folds', 'circle', 'plant'], 'palette' => 'ton',
        'find' => 'illustrator, zeichner, comic, kinderbuch, grafiker, graphic artist',
        'de' => [
            'h' => ['Ein Strich sagt mehr.', 'Gezeichnet, nicht gefunden.'],
            'l' => 'Wir zeichnen Bilder für Bücher, Magazine, Verpackungen und Ideen, die noch keine Form haben.',
            't' => 'Wo Worte aufhören, fängt der Stift an.',
            's' => ['Buchillustration|Figuren, die man wiedererkennt.', 'Editorial|Bilder, die Texte weiterdenken.', 'Verpackung und Produkt|Muster und Motive.', 'Erklärgrafiken|Kompliziertes einfach gezeichnet.', 'Porträts|Nach Foto oder nach Gefühl.', 'Wandbilder|Groß gedacht, vor Ort gemalt.'],
        ],
        'en' => [
            'h' => ['A line says more.', 'Drawn, not found.'],
            'l' => 'We draw pictures for books, magazines, packaging and ideas that have no shape yet.',
            't' => 'Where words end, the pen begins.',
            's' => ['Book illustration|Characters you recognise.', 'Editorial|Images that take texts further.', 'Packaging and product|Patterns and motifs.', 'Explanatory graphics|Complex things drawn simply.', 'Portraits|From a photo or a feeling.', 'Murals|Thought big, painted on site.'],
        ],
    ],
    'copywriting' => [
        'scenes' => ['books', 'desk', 'coffee', 'laptop', 'folds', 'plant'], 'palette' => 'tinte',
        'find' => 'texter, lektorat, redaktion, journalist, ghostwriter, content, copywriter',
        'de' => [
            'h' => ['Worte, die sitzen.', 'Weniger Text. Mehr gesagt.'],
            'l' => 'Wir schreiben und redigieren Texte, die man gern zu Ende liest.',
            't' => 'Ein guter Satz steht nicht im Weg.',
            's' => ['Websites|Klar, freundlich und auffindbar.', 'Unternehmenskommunikation|Berichte, Reden und Magazine.', 'Werbung|Zeilen, die hängen bleiben.', 'Lektorat|Fehler raus, Stimme bleibt.', 'Newsletter|Post, die geöffnet wird.', 'Workshops|Besser schreiben im Team.'],
        ],
        'en' => [
            'h' => ['Words that fit.', 'Less text. More said.'],
            'l' => 'We write and edit texts people like to read to the end.',
            't' => 'A good sentence does not stand in the way.',
            's' => ['Websites|Clear, friendly and easy to find.', 'Corporate communication|Reports, speeches and magazines.', 'Advertising|Lines that stick.', 'Editing|Mistakes out, voice kept.', 'Newsletters|Mail that gets opened.', 'Workshops|Writing better as a team.'],
        ],
    ],
    'translation' => [
        'scenes' => ['books', 'circle', 'desk', 'columns', 'laptop', 'door'], 'palette' => 'petrol',
        'find' => 'übersetzer, dolmetscher, beglaubigte übersetzung, translator, interpreter',
        'de' => [
            'h' => ['Gleich gemeint, anders gesagt.', 'Zwischen den Sprachen zu Hause.'],
            'l' => 'Wir übertragen Texte und Gespräche so, dass Sinn, Ton und Absicht ankommen.',
            't' => 'Übersetzen heißt, zweimal zuzuhören.',
            's' => ['Fachübersetzungen|Technik, Recht und Wirtschaft.', 'Beglaubigte Übersetzungen|Urkunden für Ämter und Behörden.', 'Websites|Angepasst an Land und Leute.', 'Dolmetschen|Bei Terminen, Tagungen und Verhandlungen.', 'Lektorat|Vorhandene Texte geprüft.', 'Untertitel|Filme, die überall verstanden werden.'],
        ],
        'en' => [
            'h' => ['Same meaning, other words.', 'At home between languages.'],
            'l' => 'We carry texts and conversations across so that sense, tone and intent arrive.',
            't' => 'To translate is to listen twice.',
            's' => ['Specialist translation|Technology, law and business.', 'Certified translation|Documents for offices and authorities.', 'Websites|Adapted to country and people.', 'Interpreting|At meetings, conferences and negotiations.', 'Proofreading|Existing texts checked.', 'Subtitles|Films understood everywhere.'],
        ],
    ],
    'printing' => [
        'scenes' => ['swatches', 'folds', 'parcels', 'books', 'ribbons', 'shelf'], 'palette' => 'signal',
        'find' => 'druck, offsetdruck, digitaldruck, visitenkarten, copyshop, textildruck, print shop',
        'de' => [
            'h' => ['Schwarz auf weiß. Und in Farbe.', 'Papier, das man anfasst.'],
            'l' => 'Wir drucken, falzen und binden, von der Visitenkarte bis zum Buch, und beraten zu Papier und Farbe.',
            't' => 'Gedrucktes bleibt liegen. Im besten Sinne.',
            's' => ['Geschäftsausstattung|Karten, Briefbögen und Umschläge.', 'Flyer und Broschüren|Kleine und große Auflagen.', 'Plakate und Banner|Sichtbar aus der Ferne.', 'Bücher und Kataloge|Gebunden, wie sie es verdienen.', 'Textildruck|Shirts und Taschen mit Ihrem Motiv.', 'Datenprüfung|Wir schauen hin, bevor gedruckt wird.'],
        ],
        'en' => [
            'h' => ['Black on white. And in colour.', 'Paper you want to touch.'],
            'l' => 'We print, fold and bind, from business cards to books, and advise on paper and colour.',
            't' => 'Printed things stay around. In the best sense.',
            's' => ['Stationery|Cards, letterheads and envelopes.', 'Flyers and brochures|Small and large runs.', 'Posters and banners|Visible from afar.', 'Books and catalogues|Bound as they deserve.', 'Textile printing|Shirts and bags with your motif.', 'File checks|We look before we print.'],
        ],
    ],
    'sound-studio' => [
        'scenes' => ['ribbons', 'lamps', 'folds', 'cables', 'room', 'spheres'], 'palette' => 'pflaume',
        'find' => 'tonstudio, podcast produktion, musikproduktion, mastering, sprecher, audio',
        'de' => [
            'h' => ['Aufnahme läuft.', 'Klang, der nahkommt.'],
            'l' => 'Ein ruhiger Raum, gute Mikrofone und jemand, der hört, was noch fehlt.',
            't' => 'Stille ist der wichtigste Ton im Raum.',
            's' => ['Musikaufnahmen|Einzeln oder mit der ganzen Band.', 'Mischung und Mastering|Rund auf jedem Lautsprecher.', 'Podcasts|Konzept, Aufnahme und Schnitt.', 'Sprachaufnahmen|Werbung, Hörbuch und Telefon.', 'Sounddesign|Geräusche, die erzählen.', 'Studiomiete|Raum und Technik auf Zeit.'],
        ],
        'en' => [
            'h' => ['We are recording.', 'Sound that comes close.'],
            'l' => 'A quiet room, good microphones and someone who hears what is still missing.',
            't' => 'Silence is the most important sound in the room.',
            's' => ['Music recording|Solo or with the whole band.', 'Mixing and mastering|Right on every speaker.', 'Podcasts|Concept, recording and editing.', 'Voice recording|Adverts, audiobooks and phone lines.', 'Sound design|Sounds that tell stories.', 'Studio hire|Room and equipment for a time.'],
        ],
    ],
    'social-media' => [
        'scenes' => ['phone', 'swatches', 'ribbons', 'circle', 'laptop', 'spheres'], 'palette' => 'flieder',
        'find' => 'instagram, tiktok, content creator, influencer marketing, online marketing, seo',
        'de' => [
            'h' => ['Beiträge mit Grund.', 'Gefolgt wird, wer etwas zu sagen hat.'],
            'l' => 'Wir planen, gestalten und betreuen Kanäle, die zu Ihnen passen und mit Menschen sprechen.',
            't' => 'Reichweite ist schön. Gemeint sein ist schöner.',
            's' => ['Strategie|Welche Kanäle, welche Themen, welcher Ton.', 'Inhalte|Fotos, Videos und Texte aus einer Hand.', 'Redaktionsplan|Regelmäßig statt hektisch.', 'Betreuung|Antworten, die nach Ihnen klingen.', 'Anzeigen|Gezielt und mit klarem Budget.', 'Auswertung|Lernen, was ankommt.'],
        ],
        'en' => [
            'h' => ['Posts with a point.', 'People follow those with something to say.'],
            'l' => 'We plan, design and look after channels that suit you and talk with people.',
            't' => 'Reach is nice. Being meant is nicer.',
            's' => ['Strategy|Which channels, topics and tone.', 'Content|Photos, videos and texts from one source.', 'Editorial plan|Regular rather than rushed.', 'Community|Answers that sound like you.', 'Ads|Targeted and with a clear budget.', 'Evaluation|Learning what works.'],
        ],
    ],
    'product-design' => [
        'scenes' => ['spheres', 'furniture', 'lamps', 'folds', 'swatches', 'timber'], 'palette' => 'tinte',
        'find' => 'industriedesign, designer, prototyping, möbeldesign, industrial design',
        'de' => [
            'h' => ['Dinge, die man behält.', 'Form mit gutem Grund.'],
            'l' => 'Wir gestalten Produkte, die sich gut anfühlen, einfach benutzen lassen und lange bleiben dürfen.',
            't' => 'Gutes Design erklärt sich selbst und entschuldigt sich nie.',
            's' => ['Recherche|Zusehen, wie Menschen Dinge benutzen.', 'Entwurf|Viele Skizzen, eine Richtung.', 'Modelle und Prototypen|Früh in die Hand nehmen.', 'Material und Farbe|Oberflächen, die altern dürfen.', 'Fertigung|Gestalten, was sich bauen lässt.', 'Verpackung|Der erste Eindruck zum Auspacken.'],
        ],
        'en' => [
            'h' => ['Things people keep.', 'Form with good reason.'],
            'l' => 'We design products that feel good, are easy to use and are allowed to stay.',
            't' => 'Good design explains itself and never apologises.',
            's' => ['Research|Watching how people use things.', 'Design|Many sketches, one direction.', 'Models and prototypes|In the hand early on.', 'Material and colour|Surfaces that may age.', 'Manufacture|Designing what can be made.', 'Packaging|The first impression to unwrap.'],
        ],
    ],
];
