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
    'doctor' => [
        'scenes' => ['room', 'plant', 'spheres', 'door', 'folds', 'water'], 'palette' => null,
        'find' => 'arzt, hausarzt, ärztin, internist, allgemeinmedizin, gp',
        'de' => [
            'h' => ['Medizin, die sich Zeit nimmt.', 'Gut versorgt. Gut verstanden.'],
            'l' => 'Wir begleiten Sie bei Vorsorge, Beschwerden und Behandlung, aufmerksam und mit verständlichen Worten.',
            't' => 'Zuhören ist der Anfang jeder guten Behandlung.',
            's' => ['Sprechstunde|Ihre Beschwerden in Ruhe besprechen und abklären.', 'Vorsorge|Früh hinsehen, damit Sie gesund bleiben.', 'Impfungen|Beratung und Schutz für Alltag und Reise.', 'Labor|Untersuchungen, deren Ergebnisse wir erklären.', 'Chronische Erkrankungen|Regelmäßige Begleitung mit festem Plan.', 'Hausbesuche|Nach Absprache, wenn der Weg zu weit ist.'],
        ],
        'en' => [
            'h' => ['Medicine that takes its time.', 'Well cared for. Well understood.'],
            'l' => 'We are with you for check-ups, complaints and treatment, attentively and in plain words.',
            't' => 'Listening is the start of every good treatment.',
            's' => ['Consultations|Talking through your complaints calmly and looking into them.', 'Check-ups|Looking early so that you stay healthy.', 'Vaccinations|Advice and protection for everyday life and travel.', 'Laboratory|Tests with results we explain.', 'Long-term conditions|Regular care with a fixed plan.', 'Home visits|By arrangement, when the journey is too far.'],
        ],
    ],
    'dentist' => [
        'scenes' => ['spheres', 'plant', 'room', 'water', 'folds', 'door'], 'palette' => null,
        'find' => 'zahnarzt, zahnärztin, implantate, prophylaxe, dentist',
        'de' => [
            'h' => ['Ein gutes Gefühl beim Lächeln.', 'Zahnmedizin ohne Eile.'],
            'l' => 'Von der Vorsorge bis zum Zahnersatz: Wir erklären jeden Schritt und behandeln erst, wenn Sie bereit sind.',
            't' => 'Ein gesundes Lächeln braucht keine Überredung. Nur gute Pflege.',
            's' => ['Vorsorge|Regelmäßige Kontrolle, damit Kleines klein bleibt.', 'Professionelle Reinigung|Gründlich, schonend und spürbar.', 'Füllungen|Unauffällig und auf lange Haltbarkeit ausgelegt.', 'Zahnersatz|Kronen, Brücken und Prothesen, die sitzen.', 'Implantate|Fester Halt nach sorgfältiger Planung.', 'Kinder|Der erste Besuch darf Spaß machen.'],
        ],
        'en' => [
            'h' => ['A good feeling when you smile.', 'Dentistry without the hurry.'],
            'l' => 'From check-ups to replacement teeth: we explain every step and only begin when you are ready.',
            't' => 'A healthy smile needs no persuading. Just good care.',
            's' => ['Check-ups|Regular visits so that small things stay small.', 'Professional cleaning|Thorough, gentle and noticeable.', 'Fillings|Discreet and made to last.', 'Replacement teeth|Crowns, bridges and dentures that fit.', 'Implants|A firm hold after careful planning.', 'Children|The first visit is allowed to be fun.'],
        ],
    ],
    'physio' => [
        'scenes' => ['mat-roll', 'plant', 'stones', 'room', 'towels', 'water'], 'palette' => null,
        'find' => 'physiotherapeut, krankengymnastik, lymphdrainage',
        'de' => [
            'h' => ['Wieder gut in Bewegung.', 'Beweglich bleiben. Beweglich werden.'],
            'l' => 'Wir finden heraus, woher die Beschwerden kommen, und arbeiten mit Ihnen daran, dass Bewegung wieder leichtfällt.',
            't' => 'Der Körper kann mehr, als der Schmerz gerade glaubt.',
            's' => ['Krankengymnastik|Übungen, die zu Ihrem Alltag passen.', 'Manuelle Therapie|Gezielte Griffe für Gelenke und Muskeln.', 'Lymphdrainage|Sanfte Entlastung nach Operation oder bei Schwellung.', 'Sportphysiotherapie|Zurück ins Training, Schritt für Schritt.', 'Massage|Verspannungen lösen, durchatmen.', 'Prävention|Stärken, bevor es zwickt.'],
        ],
        'en' => [
            'h' => ['Moving well again.', 'Stay mobile. Get mobile.'],
            'l' => 'We find out where the trouble comes from and work with you until movement feels easy again.',
            't' => 'Your body can do more than the pain believes right now.',
            's' => ['Exercise therapy|Exercises that fit into your day.', 'Manual therapy|Precise techniques for joints and muscles.', 'Lymphatic drainage|Gentle relief after surgery or with swelling.', 'Sports physiotherapy|Back to training, step by step.', 'Massage|Release tension, breathe out.', 'Prevention|Getting stronger before it twinges.'],
        ],
    ],
    'therapy' => [
        'scenes' => ['room', 'stones', 'plant', 'door', 'water', 'circle'], 'palette' => 'salbei',
        'find' => 'psychotherapeut, psychologe, paartherapie, psychiater, psychologist',
        'de' => [
            'h' => ['Ein geschützter Raum für Sie.', 'Schwere Zeiten müssen Sie nicht allein tragen.'],
            'l' => 'Hier dürfen Dinge ausgesprochen werden. Wir schauen gemeinsam, was belastet und was Ihnen Halt gibt.',
            't' => 'Es braucht Mut, den ersten Satz zu sagen. Den Rest gehen wir zusammen.',
            's' => ['Erstgespräch|Kennenlernen und klären, was Sie brauchen.', 'Einzeltherapie|Regelmäßige Gespräche in Ihrem Tempo.', 'Paargespräche|Wieder miteinander reden lernen.', 'Belastung und Erschöpfung|Kräfte sortieren und zurückgewinnen.', 'Ängste|Verstehen, was passiert, und Schritte wagen.', 'Lebensveränderungen|Begleitung bei Abschied und Neubeginn.'],
        ],
        'en' => [
            'h' => ['A protected space for you.', 'You need not carry hard times alone.'],
            'l' => 'Here, things may be said out loud. Together we look at what weighs on you and what gives you support.',
            't' => 'It takes courage to say the first sentence. We walk the rest together.',
            's' => ['First conversation|Getting to know each other and finding out what you need.', 'Individual therapy|Regular sessions at your own pace.', 'Couples|Learning to talk to each other again.', 'Stress and exhaustion|Sorting out your strength and winning it back.', 'Anxiety|Understanding what happens and daring to take steps.', 'Changes in life|Support with farewells and new beginnings.'],
        ],
    ],
    'care' => [
        'scenes' => ['plant', 'room', 'coffee', 'door', 'bed', 'circle'], 'palette' => 'rose',
        'find' => 'pflegedienst, ambulante pflege, altenpflege, tagespflege',
        'de' => [
            'h' => ['Gut umsorgt. Zu Hause.', 'Pflege mit Herz und Verstand.'],
            'l' => 'Wir unterstützen im Alltag, pflegen mit Respekt und sind für Angehörige ein verlässliches Gegenüber.',
            't' => 'Pflege heißt, einen Menschen zu sehen und nicht nur eine Aufgabe.',
            's' => ['Grundpflege|Hilfe bei Körperpflege, Anziehen und Essen.', 'Behandlungspflege|Medikamente, Verbände und Injektionen nach Verordnung.', 'Betreuung|Gesellschaft, Gespräche und Begleitung.', 'Haushalt|Einkaufen, Kochen und Ordnung halten.', 'Verhinderungspflege|Entlastung, wenn Angehörige eine Pause brauchen.', 'Pflegeberatung|Ansprüche klären und Hilfen organisieren.'],
        ],
        'en' => [
            'h' => ['Well looked after. At home.', 'Care with heart and mind.'],
            'l' => 'We help with everyday life, care with respect and are someone families can rely on.',
            't' => 'Caring means seeing a person, not just a task.',
            's' => ['Personal care|Help with washing, dressing and eating.', 'Nursing care|Medication, dressings and injections as prescribed.', 'Company|Time together, conversation and going out.', 'Household|Shopping, cooking and keeping things tidy.', 'Respite care|Relief when families need a break.', 'Care advice|Clarifying what you are entitled to and arranging help.'],
        ],
    ],
    'vet' => [
        'scenes' => ['bowl', 'plant', 'room', 'leaves', 'door', 'towels'], 'palette' => 'tanne',
        'find' => 'tierarzt, tierklinik, tierärztin, vet',
        'de' => [
            'h' => ['Für alle, die nicht sagen können, wo es wehtut.', 'Tiermedizin mit ruhiger Hand.'],
            'l' => 'Wir behandeln Hunde, Katzen und Kleintiere mit Geduld, und wir erklären Ihnen, was wir tun.',
            't' => 'Vertrauen beginnt damit, dass niemand gezerrt wird.',
            's' => ['Sprechstunde|Untersuchung und Beratung für Ihr Tier.', 'Impfung und Vorsorge|Schutz ein Leben lang.', 'Chirurgie|Eingriffe mit sorgfältiger Überwachung.', 'Zahnbehandlung|Oft unterschätzt und so wichtig.', 'Labor und Röntgen|Klarheit, bevor behandelt wird.', 'Ernährung|Futter, das zu Alter und Gesundheit passt.'],
        ],
        'en' => [
            'h' => ['For all those who cannot say where it hurts.', 'Veterinary care with a calm hand.'],
            'l' => 'We treat dogs, cats and small animals with patience, and we explain what we are doing.',
            't' => 'Trust begins when nobody is pulled about.',
            's' => ['Consultations|Examination and advice for your animal.', 'Vaccination and check-ups|Protection for life.', 'Surgery|Operations with careful monitoring.', 'Dental care|Often underestimated and so important.', 'Laboratory and X-ray|Clarity before treatment.', 'Nutrition|Food that suits age and health.'],
        ],
    ],
    'paediatrics' => [
        'scenes' => ['spheres', 'room', 'plant', 'circle', 'books', 'water'], 'palette' => 'himmel',
        'find' => 'kinderarzt, kinderärztin, jugendmedizin, paediatrician',
        'de' => [
            'h' => ['Für die Kleinen da.', 'Gut aufgehoben, von Anfang an.'],
            'l' => 'Wir begleiten Kinder und Jugendliche durch gesunde und kranke Tage, mit Zeit für ihre Fragen und für Ihre.',
            't' => 'Kinder sind keine kleinen Erwachsenen. Sie sind viel ehrlicher.',
            's' => ['Vorsorge|Untersuchungen vom ersten Tag bis zur Jugend.', 'Impfungen|In Ruhe erklärt und behutsam gegeben.', 'Akute Erkrankungen|Fieber, Husten, Bauchweh und mehr.', 'Entwicklung|Wir schauen gemeinsam, was Ihr Kind braucht.', 'Allergien|Erkennen, einordnen und begleiten.', 'Jugendsprechstunde|Vertraulich und auf Augenhöhe.'],
        ],
        'en' => [
            'h' => ['Here for the little ones.', 'In good hands from the start.'],
            'l' => 'We accompany children and teenagers through well days and sick days, with time for their questions and yours.',
            't' => 'Children are not small adults. They are far more honest.',
            's' => ['Check-ups|Examinations from day one to the teens.', 'Vaccinations|Calmly explained and gently given.', 'Acute illness|Fever, coughs, tummy aches and more.', 'Development|We look together at what your child needs.', 'Allergies|Recognising, understanding and supporting.', 'Teen consultations|In confidence and as equals.'],
        ],
    ],
    'gynaecology' => [
        'scenes' => ['folds', 'plant', 'water', 'room', 'door', 'bottles'], 'palette' => 'rose',
        'find' => 'gynäkologe, frauenärztin, schwangerschaft, geburtshilfe, gynecologist',
        'de' => [
            'h' => ['Zeit für Sie.', 'In jedem Lebensabschnitt gut begleitet.'],
            'l' => 'Eine Praxis, in der Sie offen sprechen können: über Vorsorge, Kinderwunsch, Schwangerschaft und Wechseljahre.',
            't' => 'Manche Fragen brauchen vor allem ein ruhiges Gespräch.',
            's' => ['Vorsorge|Regelmäßig und gut erklärt.', 'Schwangerschaft|Begleitung vom ersten Ultraschall an.', 'Verhütung|Beratung, die zu Ihrem Leben passt.', 'Kinderwunsch|Ein erster Schritt und klare Wege.', 'Wechseljahre|Beschwerden ernst nehmen, Optionen kennen.', 'Mädchensprechstunde|Fragen stellen ohne Untersuchung.'],
        ],
        'en' => [
            'h' => ['Time for you.', 'Well accompanied at every stage of life.'],
            'l' => 'A practice where you can speak openly: about prevention, family planning, pregnancy and menopause.',
            't' => 'Some questions mostly need a calm conversation.',
            's' => ['Prevention|Regular and well explained.', 'Pregnancy|With you from the first ultrasound.', 'Contraception|Advice that suits your life.', 'Fertility|A first step and clear options.', 'Menopause|Taking symptoms seriously, knowing the options.', 'Girls\' consultation|Asking questions without an examination.'],
        ],
    ],
    'dermatology' => [
        'scenes' => ['folds', 'water', 'bottles', 'spheres', 'plant', 'room'], 'palette' => 'sand',
        'find' => 'hautarzt, dermatologe, hautkrebsvorsorge, allergologie, skin doctor',
        'de' => [
            'h' => ['Haut braucht einen genauen Blick.', 'Gut hinsehen. Gut beraten.'],
            'l' => 'Wir untersuchen, behandeln und beraten rund um Haut, Haare und Nägel, gründlich und verständlich.',
            't' => 'Die Haut erzählt viel. Man muss ihr nur zuhören.',
            's' => ['Hautkrebsvorsorge|Von Kopf bis Fuß genau betrachtet.', 'Hauterkrankungen|Von Akne bis Schuppenflechte.', 'Allergien|Testen, erklären und im Alltag umgehen.', 'Ambulante Eingriffe|In der Praxis und gut vorbereitet.', 'Haare und Nägel|Ursachen klären, Wege aufzeigen.', 'Ästhetik|Zurückhaltend und ehrlich beraten.'],
        ],
        'en' => [
            'h' => ['Skin needs a close look.', 'Look well. Advise well.'],
            'l' => 'We examine, treat and advise on skin, hair and nails, thoroughly and in plain words.',
            't' => 'Skin has much to say. You only need to listen.',
            's' => ['Skin cancer screening|Looked at closely from head to toe.', 'Skin conditions|From acne to psoriasis.', 'Allergies|Testing, explaining, coping day to day.', 'Minor procedures|In the practice and well prepared.', 'Hair and nails|Finding causes, showing options.', 'Aesthetics|Advice with restraint and honesty.'],
        ],
    ],
    'orthopaedics' => [
        'scenes' => ['mat-roll', 'beams', 'stairs', 'room', 'plant', 'weights'], 'palette' => 'petrol',
        'find' => 'orthopäde, sportmedizin, rücken, gelenke, orthopedist',
        'de' => [
            'h' => ['In Bewegung bleiben.', 'Für Rücken, Knie und alles dazwischen.'],
            'l' => 'Wir untersuchen den Bewegungsapparat, erklären Befunde verständlich und suchen mit Ihnen den passenden Weg.',
            't' => 'Bewegung fällt erst auf, wenn sie fehlt.',
            's' => ['Sprechstunde|Beschwerden schildern, Ursachen finden.', 'Wirbelsäule|Rücken und Nacken gezielt untersucht.', 'Gelenke|Knie, Hüfte und Schulter im Blick.', 'Sportmedizin|Belastung verstehen und steuern.', 'Konservative Therapie|Behandeln, bevor operiert wird.', 'Einlagen und Hilfen|Passend verordnet und erklärt.'],
        ],
        'en' => [
            'h' => ['Keep moving.', 'For back, knee and all in between.'],
            'l' => 'We examine the musculoskeletal system, explain findings clearly and look for the right path with you.',
            't' => 'You only notice movement when it is missing.',
            's' => ['Consultation|Describing complaints, finding causes.', 'Spine|Back and neck examined precisely.', 'Joints|Knee, hip and shoulder in view.', 'Sports medicine|Understanding and managing strain.', 'Conservative therapy|Treating before operating.', 'Insoles and aids|Prescribed to fit and explained.'],
        ],
    ],
    'ophthalmology' => [
        'scenes' => ['lens', 'spheres', 'glasses', 'water', 'room', 'door'], 'palette' => 'azur',
        'find' => 'augenarzt, sehtest, grauer star, glaukom, eye doctor',
        'de' => [
            'h' => ['Klar sehen.', 'Wir schauen Ihnen in die Augen.'],
            'l' => 'Von der Vorsorge bis zur Behandlung: Wir untersuchen Ihre Augen sorgfältig und erklären, was wir sehen.',
            't' => 'Man sieht nur mit dem Herzen gut. Beim Rest helfen wir.',
            's' => ['Vorsorge|Veränderungen früh erkennen.', 'Sehtest|Für Brille, Führerschein und Beruf.', 'Grauer Star|Beratung und Begleitung rund um den Eingriff.', 'Glaukom|Regelmäßig messen, gut einstellen.', 'Kinderaugen|Spielerisch untersucht.', 'Trockene Augen|Ursachen finden, Alltag erleichtern.'],
        ],
        'en' => [
            'h' => ['See clearly.', 'We look you in the eye.'],
            'l' => 'From prevention to treatment: we examine your eyes carefully and explain what we see.',
            't' => 'One sees well only with the heart. We help with the rest.',
            's' => ['Prevention|Spotting changes early.', 'Eye tests|For glasses, licence and work.', 'Cataracts|Advice and support around the procedure.', 'Glaucoma|Measuring regularly, treating well.', 'Children\'s eyes|Examined playfully.', 'Dry eyes|Finding causes, easing daily life.'],
        ],
    ],
    'orthodontics' => [
        'scenes' => ['spheres', 'swatches', 'plant', 'room', 'water', 'folds'], 'palette' => 'himmel',
        'find' => 'zahnspange, kieferorthopäde, aligner, invisalign, braces',
        'de' => [
            'h' => ['Zähne auf dem richtigen Weg.', 'Ein Lächeln, das passt.'],
            'l' => 'Wir korrigieren Zahn- und Kieferstellungen bei Kindern, Jugendlichen und Erwachsenen, gut geplant und gut erklärt.',
            't' => 'Gerade Zähne sind schön. Richtig zubeißen ist schöner.',
            's' => ['Erste Beratung|Hinschauen, erklären, nichts überstürzen.', 'Zahnspangen für Kinder|Zum passenden Zeitpunkt.', 'Feste Spangen|Bewährt und genau gesteuert.', 'Durchsichtige Schienen|Unauffällig im Alltag.', 'Behandlung für Erwachsene|Es ist selten zu spät.', 'Retainer|Damit bleibt, was erreicht wurde.'],
        ],
        'en' => [
            'h' => ['Teeth on the right track.', 'A smile that fits.'],
            'l' => 'We correct teeth and jaws for children, teenagers and adults, well planned and well explained.',
            't' => 'Straight teeth are nice. A proper bite is nicer.',
            's' => ['First consultation|Looking, explaining, rushing nothing.', 'Braces for children|At the right time.', 'Fixed braces|Proven and precisely guided.', 'Clear aligners|Discreet in daily life.', 'Adult treatment|It is rarely too late.', 'Retainers|To keep what was achieved.'],
        ],
    ],
    'osteopathy' => [
        'scenes' => ['stones', 'towels', 'mat-roll', 'room', 'water', 'folds'], 'palette' => 'salbei',
        'find' => 'osteopath, chiropraktik, manuelle therapie, chiropractor',
        'de' => [
            'h' => ['Mit den Händen verstehen.', 'Den ganzen Menschen im Blick.'],
            'l' => 'Wir nehmen uns Zeit für Ihre Geschichte, untersuchen mit den Händen und behandeln behutsam.',
            't' => 'Der Körper hängt zusammen. Unsere Arbeit auch.',
            's' => ['Erstgespräch|Zuhören, bevor wir untersuchen.', 'Behandlung für Erwachsene|Ruhig, gezielt und gut erklärt.', 'Säuglinge und Kinder|Besonders sanft und mit viel Zeit.', 'Schwangerschaft|Begleitung in einer besonderen Zeit.', 'Sport|Vor und nach der Belastung.', 'Übungen|Kleine Dinge, die Sie zu Hause tun können.'],
        ],
        'en' => [
            'h' => ['Understanding by hand.', 'The whole person in view.'],
            'l' => 'We take time for your story, examine with our hands and treat gently.',
            't' => 'The body is connected. So is our work.',
            's' => ['First talk|Listening before we examine.', 'Adults|Calm, focused and well explained.', 'Babies and children|Especially gentle, with plenty of time.', 'Pregnancy|Support in a special time.', 'Sport|Before and after exertion.', 'Exercises|Small things you can do at home.'],
        ],
    ],
    'naturopathy' => [
        'scenes' => ['leaves', 'bottles', 'stones', 'plant', 'water', 'room'], 'palette' => 'moos',
        'find' => 'heilpraktiker, akupunktur, homöopathie, tcm, naturheilpraxis, acupuncture',
        'de' => [
            'h' => ['Raum zum Gesundwerden.', 'Natur, Zeit und ein offenes Ohr.'],
            'l' => 'Eine Praxis für Menschen, die sich Zeit nehmen möchten für ihre Beschwerden und für sich selbst.',
            't' => 'Zuhören ist der Anfang jeder Behandlung.',
            's' => ['Anamnese|Ein langes erstes Gespräch.', 'Pflanzenheilkunde|Tees, Tinkturen und altes Wissen.', 'Akupunktur|In ruhiger Umgebung und gut erklärt.', 'Ernährung|Kleine Schritte, die sich halten.', 'Entspannung|Verfahren, die Sie mitnehmen können.', 'Begleitung|Ergänzend zur ärztlichen Behandlung.'],
        ],
        'en' => [
            'h' => ['Room to get well.', 'Nature, time and an open ear.'],
            'l' => 'A practice for people who want to take time for their complaints and for themselves.',
            't' => 'Listening is the start of every treatment.',
            's' => ['First consultation|A long opening conversation.', 'Herbal medicine|Teas, tinctures and old knowledge.', 'Acupuncture|In quiet surroundings and well explained.', 'Nutrition|Small steps that last.', 'Relaxation|Techniques you can take home.', 'Support|Alongside medical treatment.'],
        ],
    ],
    'occupational-therapy' => [
        'scenes' => ['circle', 'spheres', 'room', 'table', 'plant', 'swatches'], 'palette' => 'tanne',
        'find' => 'ergotherapeut, handtherapie, occupational therapist',
        'de' => [
            'h' => ['Den Alltag zurückgewinnen.', 'Selbst machen. Wieder.'],
            'l' => 'Wir üben, was im Leben zählt: anziehen, schreiben, kochen, spielen, arbeiten.',
            't' => 'Große Fortschritte sehen oft klein aus.',
            's' => ['Kinder|Konzentration, Motorik und Selbstvertrauen.', 'Neurologie|Nach Schlaganfall oder bei Erkrankungen.', 'Handtherapie|Beweglichkeit und Kraft aufbauen.', 'Ältere Menschen|Selbstständig bleiben, solange es geht.', 'Hausbesuche|Üben, wo der Alltag stattfindet.', 'Hilfsmittel|Auswählen, anpassen, ausprobieren.'],
        ],
        'en' => [
            'h' => ['Winning back daily life.', 'Doing it yourself. Again.'],
            'l' => 'We practise what matters in life: dressing, writing, cooking, playing, working.',
            't' => 'Great progress often looks small.',
            's' => ['Children|Focus, motor skills and confidence.', 'Neurology|After a stroke or with illness.', 'Hand therapy|Building mobility and strength.', 'Older people|Independent for as long as possible.', 'Home visits|Practising where daily life happens.', 'Aids|Choosing, adapting and trying out.'],
        ],
    ],
    'speech-therapy' => [
        'scenes' => ['circle', 'books', 'spheres', 'room', 'plant', 'phone'], 'palette' => 'flieder',
        'find' => 'logopäde, sprachtherapie, sprechstörung, stottern, speech therapist',
        'de' => [
            'h' => ['Worte finden.', 'Gehört und verstanden werden.'],
            'l' => 'Wir helfen Kindern und Erwachsenen bei Sprache, Sprechen, Stimme und Schlucken.',
            't' => 'Jeder hat etwas zu sagen. Manchmal braucht es Übung.',
            's' => ['Sprachentwicklung|Spielend zu mehr Wörtern und Sätzen.', 'Aussprache|Laute üben, die noch nicht klappen.', 'Redefluss|Stottern verstehen und gelassener sprechen.', 'Stimme|Für alle, die viel sprechen.', 'Nach Schlaganfall|Sprache Schritt für Schritt zurückholen.', 'Schlucken|Sicher essen und trinken.'],
        ],
        'en' => [
            'h' => ['Finding words.', 'To be heard and understood.'],
            'l' => 'We help children and adults with language, speech, voice and swallowing.',
            't' => 'Everyone has something to say. Sometimes it takes practice.',
            's' => ['Language development|Playing towards more words and sentences.', 'Pronunciation|Practising sounds that do not work yet.', 'Fluency|Understanding stuttering, speaking more freely.', 'Voice|For everyone who talks a lot.', 'After a stroke|Regaining language step by step.', 'Swallowing|Eating and drinking safely.'],
        ],
    ],
    'midwife' => [
        'scenes' => ['folds', 'bed', 'plant', 'water', 'room', 'towels'], 'palette' => 'rose',
        'find' => 'hebammenpraxis, geburtsvorbereitung, wochenbett, geburtshaus, birth',
        'de' => [
            'h' => ['Willkommen, kleines Leben.', 'An Ihrer Seite, Tag für Tag.'],
            'l' => 'Wir begleiten Sie durch Schwangerschaft, Geburt und die ersten Wochen, ruhig und mit viel Zeit.',
            't' => 'Am Anfang steht ein Staunen.',
            's' => ['Schwangerschaft|Vorsorge und Antworten auf viele Fragen.', 'Geburtsvorbereitung|Allein oder zu zweit.', 'Wochenbett|Besuche in den ersten Wochen.', 'Stillen und Füttern|Ohne Druck, mit viel Geduld.', 'Rückbildung|Wieder bei sich ankommen.', 'Babykurse|Tragen, massieren, kennenlernen.'],
        ],
        'en' => [
            'h' => ['Welcome, little life.', 'At your side, day by day.'],
            'l' => 'We accompany you through pregnancy, birth and the first weeks, calmly and with plenty of time.',
            't' => 'It all begins with wonder.',
            's' => ['Pregnancy|Check-ups and answers to many questions.', 'Birth preparation|Alone or as a couple.', 'Postnatal care|Visits in the first weeks.', 'Feeding|Without pressure and with patience.', 'Recovery|Finding your way back to yourself.', 'Baby classes|Carrying, massage, getting to know each other.'],
        ],
    ],
    'podiatry' => [
        'scenes' => ['towels', 'stones', 'water', 'folds', 'bottles', 'room'], 'palette' => 'petrol',
        'find' => 'fußpflege, podologe, diabetischer fuß, foot care',
        'de' => [
            'h' => ['Auf gutem Fuß.', 'Leichter durch den Tag.'],
            'l' => 'Wir behandeln und pflegen Füße fachkundig, auch bei Diabetes, und geben Tipps für zu Hause.',
            't' => 'Kein anderer Körperteil trägt so viel und klagt so spät.',
            's' => ['Fußpflege|Nägel, Hornhaut und Druckstellen.', 'Diabetischer Fuß|Besonders sorgfältig behandelt.', 'Eingewachsene Nägel|Spangen und Entlastung.', 'Orthosen|Schutz für einzelne Zehen.', 'Hausbesuche|Wenn der Weg zu uns schwerfällt.', 'Beratung|Schuhe, Pflege und Vorbeugung.'],
        ],
        'en' => [
            'h' => ['On good footing.', 'Lighter through the day.'],
            'l' => 'We treat and care for feet professionally, including with diabetes, and share tips for home.',
            't' => 'No other part carries so much and complains so late.',
            's' => ['Foot care|Nails, hard skin and pressure points.', 'Diabetic feet|Treated with particular care.', 'Ingrown nails|Braces and relief.', 'Orthoses|Protection for single toes.', 'Home visits|When the way to us is hard.', 'Advice|Shoes, care and prevention.'],
        ],
    ],
    'pharmacy' => [
        'scenes' => ['bottles', 'leaves', 'shelf', 'spheres', 'water', 'plant'], 'palette' => 'tanne',
        'find' => 'apotheker, medikamente, botendienst, chemist',
        'de' => [
            'h' => ['Guter Rat liegt neben der Kasse.', 'Gesundheit, gleich um die Ecke.'],
            'l' => 'Wir beraten zu Medikamenten, Wechselwirkungen und Hausmitteln und nehmen uns Zeit für Ihre Fragen.',
            't' => 'Manchmal ist das beste Mittel ein gutes Gespräch.',
            's' => ['Beratung|Verständlich, vertraulich und genau.', 'Medikationsanalyse|Prüfen, ob alles zusammenpasst.', 'Vorbestellung|Bestellen und später abholen.', 'Botendienst|Wenn Sie nicht zu uns kommen können.', 'Messungen|Blutdruck und mehr, ohne Aufwand.', 'Eigene Herstellung|Salben und Kapseln nach Rezept.'],
        ],
        'en' => [
            'h' => ['Good advice is next to the till.', 'Health, just around the corner.'],
            'l' => 'We advise on medicines, interactions and home remedies and take time for your questions.',
            't' => 'Sometimes the best remedy is a good conversation.',
            's' => ['Medicine advice|Clear, confidential and precise.', 'Medication review|Checking that everything goes together.', 'Pre-order|Order now and collect later.', 'Delivery|When you cannot come to us.', 'Measurements|Blood pressure and more, without fuss.', 'Own preparations|Ointments and capsules on prescription.'],
        ],
    ],
    'optician' => [
        'scenes' => ['glasses', 'lens', 'shelf', 'spheres', 'room', 'swatches'], 'palette' => 'tinte',
        'find' => 'augenoptiker, brillen, kontaktlinsen, sonnenbrille, eyewear',
        'de' => [
            'h' => ['Gut sehen. Gut aussehen.', 'Ihre Brille kennt Sie.'],
            'l' => 'Wir messen genau, beraten ehrlich und finden die Fassung, die zu Gesicht und Leben passt.',
            't' => 'Eine Brille trägt man mitten im Gesicht. Da darf sie gefallen.',
            's' => ['Sehtest|In Ruhe und mit moderner Technik.', 'Brillen|Fassungen, die zu Ihnen gehören.', 'Kontaktlinsen|Anpassen, üben, nachkontrollieren.', 'Sonnenbrillen|Auch in Ihrer Sehstärke.', 'Arbeitsplatzbrillen|Entspannt sehen am Bildschirm.', 'Werkstatt|Richten, reparieren, reinigen.'],
        ],
        'en' => [
            'h' => ['See well. Look good.', 'Your glasses know you.'],
            'l' => 'We measure exactly, advise honestly and find the frame that suits your face and your life.',
            't' => 'Glasses sit right in the middle of your face. They should please.',
            's' => ['Eye tests|Unhurried and with modern equipment.', 'Glasses|Frames that belong to you.', 'Contact lenses|Fitting, practising, checking.', 'Sunglasses|Also with your prescription.', 'Computer glasses|Relaxed sight at the screen.', 'Workshop|Adjusting, repairing, cleaning.'],
        ],
    ],
    'hearing' => [
        'scenes' => ['spheres', 'ribbons', 'room', 'plant', 'circle', 'phone'], 'palette' => 'petrol',
        'find' => 'hörgeräte, hörakustiker, hörtest, tinnitus, gehörschutz, audiologist',
        'de' => [
            'h' => ['Wieder mitreden.', 'Hören heißt dazugehören.'],
            'l' => 'Wir testen Ihr Gehör, passen Hörsysteme an und bleiben dabei, bis es im Alltag gut klingt.',
            't' => 'Das Lachen der Enkel klingt am schönsten in Originallautstärke.',
            's' => ['Hörtest|Kurz, unkompliziert und verständlich erklärt.', 'Hörsysteme|Ausprobieren, bevor Sie sich entscheiden.', 'Anpassung|Feinarbeit für Ihren Alltag.', 'Gehörschutz|Für Beruf, Musik und Schlaf.', 'Tinnitus|Beratung und Möglichkeiten.', 'Service|Reinigen, prüfen, Batterien, Reparatur.'],
        ],
        'en' => [
            'h' => ['Join the conversation again.', 'Hearing means belonging.'],
            'l' => 'We test your hearing, fit hearing systems and stay with you until daily life sounds right.',
            't' => 'Grandchildren\'s laughter sounds best at original volume.',
            's' => ['Hearing test|Short, simple and clearly explained.', 'Hearing systems|Try before you decide.', 'Fitting|Fine tuning for your daily life.', 'Hearing protection|For work, music and sleep.', 'Tinnitus|Advice and options.', 'Service|Cleaning, checks, batteries, repairs.'],
        ],
    ],
    'medical-supplies' => [
        'scenes' => ['room', 'weights', 'strands', 'door', 'shelf', 'plant'], 'palette' => 'marine',
        'find' => 'sanitätshaus, prothesen, orthesen, rollstuhl, einlagen, prosthetics',
        'de' => [
            'h' => ['Hilfen, die wirklich helfen.', 'Unterstützung nach Maß.'],
            'l' => 'Wir versorgen Menschen mit Hilfsmitteln, die passen: angepasst, erklärt und in Ruhe ausprobiert.',
            't' => 'Ein gutes Hilfsmittel vergisst man beim Benutzen.',
            's' => ['Orthesen und Bandagen|Stützen, ohne einzuengen.', 'Prothesen|Individuell gefertigt und begleitet.', 'Einlagen|Nach Maß für jeden Schuh.', 'Rollstühle und Gehhilfen|Beweglich im eigenen Alltag.', 'Kompression|Genau gemessen und gut angelegt.', 'Pflege zu Hause|Betten und Hilfen für den Alltag.'],
        ],
        'en' => [
            'h' => ['Aids that really help.', 'Support made to measure.'],
            'l' => 'We supply aids that fit: adapted, explained and tried out in peace.',
            't' => 'You forget a good aid while using it.',
            's' => ['Orthoses and supports|Support without constraint.', 'Prostheses|Individually made and accompanied.', 'Insoles|Made to measure for every shoe.', 'Wheelchairs and walkers|Mobile in your own daily life.', 'Compression|Precisely measured and well fitted.', 'Care at home|Beds and aids for every day.'],
        ],
    ],
    'nutrition' => [
        'scenes' => ['bread', 'leaves', 'bowl', 'table', 'plant', 'coffee'], 'palette' => 'moos',
        'find' => 'diätassistent, ernährungsberater, abnehmen, dietitian',
        'de' => [
            'h' => ['Essen, das guttut.', 'Ohne Verbote. Mit Genuss.'],
            'l' => 'Wir finden mit Ihnen eine Ernährung, die zu Körper, Alltag und Vorlieben passt und dabei bleibt.',
            't' => 'Niemand hält durch, was nicht schmeckt.',
            's' => ['Erstgespräch|Gewohnheiten verstehen statt bewerten.', 'Gewicht|Langsam, dauerhaft und ohne Hungern.', 'Unverträglichkeiten|Herausfinden, was Ihnen bekommt.', 'Erkrankungen|Ernährung als Teil der Behandlung.', 'Familien|Ein Tisch, an dem alle satt werden.', 'Kochen|Rezepte für echte Wochentage.'],
        ],
        'en' => [
            'h' => ['Food that does you good.', 'No bans. With pleasure.'],
            'l' => 'Together we find a way of eating that suits your body, day and tastes, and that lasts.',
            't' => 'Nobody keeps up what does not taste good.',
            's' => ['First talk|Understanding habits, not judging them.', 'Weight|Slow, lasting and without hunger.', 'Intolerances|Finding out what agrees with you.', 'Illness|Food as part of the treatment.', 'Families|One table where everyone is fed.', 'Cooking|Recipes for real weekdays.'],
        ],
    ],
    'nursing-home' => [
        'scenes' => ['room', 'plant', 'coffee', 'bed', 'door', 'leaves'], 'palette' => 'ton',
        'find' => 'altenheim, seniorenheim, betreutes wohnen, tagespflege, assisted living',
        'de' => [
            'h' => ['Zu Hause, auch hier.', 'Alt werden in guter Gesellschaft.'],
            'l' => 'Ein Haus, in dem Menschen gepflegt, gesehen und beim Namen genannt werden.',
            't' => 'Ein Leben voller Geschichten verdient jemanden, der zuhört.',
            's' => ['Vollstationäre Pflege|Verlässlich umsorgt im eigenen Zimmer.', 'Kurzzeitpflege|Für den Übergang oder die Pause der Angehörigen.', 'Tagespflege|Tagsüber bei uns, abends daheim.', 'Betreutes Wohnen|Eigenständig mit Hilfe in der Nähe.', 'Aktivitäten|Musik, Garten, Spiele und Ausflüge.', 'Küche|Mahlzeiten, die nach zu Hause schmecken.'],
        ],
        'en' => [
            'h' => ['At home, here too.', 'Growing old in good company.'],
            'l' => 'A house where people are cared for, seen and called by their names.',
            't' => 'A life full of stories deserves someone who listens.',
            's' => ['Residential care|Reliable care in your own room.', 'Short stays|For a transition or a break for relatives.', 'Day care|With us by day, at home at night.', 'Assisted living|Independent, with help close by.', 'Activities|Music, garden, games and outings.', 'Kitchen|Meals that taste of home.'],
        ],
    ],
    'clinic' => [
        'scenes' => ['facade', 'room', 'door', 'plant', 'water', 'stairs'], 'palette' => 'marine',
        'find' => 'krankenhaus, mvz, klinikum, reha, rehabilitation, hospital',
        'de' => [
            'h' => ['Medizin mit Menschen.', 'Unter einem Dach gut versorgt.'],
            'l' => 'Verschiedene Fachrichtungen arbeiten hier zusammen, damit Wege kurz und Entscheidungen klar bleiben.',
            't' => 'Hinter jedem Befund steht ein Mensch.',
            's' => ['Fachabteilungen|Erfahrung aus mehreren Disziplinen.', 'Diagnostik|Untersuchungen ohne lange Wege.', 'Behandlung|Gemeinsam geplant, verständlich erklärt.', 'Aufenthalt|Zimmer, in denen man sich erholt.', 'Reha und Nachsorge|Gut begleitet zurück in den Alltag.', 'Besucher|Zeiten, Wege und Ansprechpersonen.'],
        ],
        'en' => [
            'h' => ['Medicine with people.', 'Well cared for under one roof.'],
            'l' => 'Different specialities work together here so that ways stay short and decisions clear.',
            't' => 'Behind every finding is a person.',
            's' => ['Departments|Experience from several disciplines.', 'Diagnostics|Examinations without long ways.', 'Treatment|Planned together, clearly explained.', 'Your stay|Rooms where people recover.', 'Rehab and aftercare|Well guided back to daily life.', 'Visitors|Hours, directions and contacts.'],
        ],
    ],
];
