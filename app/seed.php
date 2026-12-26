<?php
// Dane startowe spisane z pl-wiki.metin2.gameforge.com (stan na 26.12.2026). Wszystko można zmienić w panelu.
function seed(PDO $d): void {
    $img = 'https://pl-wiki.metin2.gameforge.com/images/';
    $wiki = 'https://pl-wiki.metin2.gameforge.com/index.php/';
    $set = $d->prepare('INSERT INTO settings VALUES (?, ?)');
    foreach (['server_name' => 'Yohara Boost 2026', 'server_start' => '2026-11-13 10:00', 'server_end' => '2027-02-24 10:00',
        'server_link' => $wiki . 'Serwery_Yohara_Boost_2026', 'registration' => '1',
        'routine' => "- Codziennie: misja „Bossowie instancji” (Nemere, Razador lub Beran-Setaou). Odnawia się o północy.\n- W poniedziałek rano odnawiają się misje „Zniszcz 50 bossów” i „Zniszcz 50 kamieni Metin” (na poziomie 100+). Skończ je najpóźniej w niedzielę wieczorem.\n- W poniedziałki i piątki częściej pojawiają się Superkamienie Metin.\nPrzed końcem serwera:\n- Do transferu poziomu I potrzebujesz poziomu czempiona 1 i misji Badania Biologa 1.\n- Do transferu poziomu II dodatkowo: Badania Biologa 3, 3 instancje przebudzenia lub Szczeliny Czasu i 34 poziom Świątyni Zodiaku.\n- Na liście rzeczy przenoszonych w transferze wiki nie wymienia Yang. Wydaj go wcześniej na ekwipunek.\n- Nie przeniesiesz m.in. Siły Tygrysa, Zwojów Lodu, Złotej Skrzyni Zodiaku ani Gwiezdnego Skarbu.", 'secret' => bin2hex(random_bytes(24))] as $k => $v) $set->execute([$k, $v]);

    $ev = $d->prepare('INSERT INTO events (kind, name, image, link, summary, details, items, focus, focus_note, min_level, starts_at, ends_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)');
    $sl = $d->prepare('INSERT INTO slots VALUES (?, ?, ?)');
    $weekly = function ($name, $file, $page, $sum, $det, $items, $focus, $note, $slots) use ($d, $ev, $sl, $img, $wiki) {
        $list = "$name | $img$file";
        foreach ($items as $n => $f) $list .= "\n$n | " . ($f ? $img . $f : '');
        $ev->execute(['weekly', $name, $img . $file, $wiki . $page, $sum, $det, $list, $focus, $note, 0, null, null]);
        $id = $d->lastInsertId();
        foreach ($slots as $hour => $days) foreach ($days as $day) $sl->execute([$id, $day, $hour]);
    };
    $all = [1,2,3,4,5,6,7];
    $weekly('Zielona Smocza Fasola', '7/7a/Zielona_Smocza_Fasola.png', 'Zielona_Smocza_Fasola',
        'Podnosi poziom smoczego kamienia w alchemii.',
        "Fasola wypada z bossów i kamieni Metin. Ulepszenie kamienia może się nie udać.\n- Można nią handlować z graczami, sprzedać w tobole i wysłać pocztą.\n- Łączy się w stosy.\n- W Item-Shopie kosztuje 19 SM, w sklepie Gaya 291 Gaya.\n- Wyjątek: fasola ze Skrzyni Płatków Śniegu nie nadaje się do handlu.",
        [], 'zarobek', 'Jest codziennie przez 12 godzin i można nią swobodnie handlować, więc masz stały towar na sprzedaż.', [0 => $all]);
    $weekly('Event Rybacki - Puzzle', '6/6f/Pud%C5%82o_w%C4%99dkarskich_puzzli.png', 'Event_Rybacki_-_Puzzle',
        'Łów ryby, zbieraj pudełka z puzzlami i wymieniaj ułożony obrazek na skrzynię.',
        "Pudełko z puzzlami dostajesz przy udanym połowie: z szansą 30%, a z Rybimi Wnętrznościami zawsze.\nUkładankę otwierasz przyciskiem „Event” obok minimapy, potem „Fish”. Im mniej elementów zużyjesz, tym lepsza skrzynia (mała, średnia lub duża).\n- Ukończenie układanki daje 30 000 EXP.\n- Skrzynie mogą zawierać m.in. 50 000, 100 000 lub 500 000 Yang, Kulę Błogosławieństwa, Zwój Błogosławieństwa, Medale Smoka i Zwój Egzorcyzmu.",
        [], 'zarobek', 'Skrzynie za puzzle mogą dać do 500 000 Yang. Przyda się zapas Rybich Wnętrzności, bo gwarantują pudełko.', [0 => [1,3,5]]);
    $weekly('Mikstura Mądrości', '8/88/Mikstura_M%C4%85dro%C5%9Bci.png', 'Mikstura_M%C4%85dro%C5%9Bci',
        '+100% doświadczenia przez 3 godziny.',
        "Najważniejszy przedmiot na drodze do 120 poziomu.\n- Po aktywacji nie da się jej wyłączyć, więc włączaj ją tuż przed dłuższym expieniem.\n- Nie można nią handlować, ale da się ją magazynować i łączyć w stosy.\n- Wykorzystaj ją razem z bonusem PD od Uriela.",
        [], 'exp', 'Najważniejszy event do expienia. Zbieraj zapas, bo mikstury można odłożyć na później.', [0 => [2,4,6,7], 16 => [1,3,5,7]]);
    $weekly('Zaczarowanie Przedm.(n)', 'a/a9/Zaczarowanie_Przedm.%28n%29.png', 'Zaczarowanie_Przedm.(n)',
        'Usuwa bonusy z przedmiotu i losuje nowe (bonusy od 1 do 5).',
        "Wersja (n) jest niezdatna do handlu i nie można jej włożyć do magazynu.\n- Zużyj ją na własny ekwipunek jeszcze na tym serwerze.",
        [], 'rozwoj', 'Nie sprzedasz tego. Zbieraj tylko tyle, ile zużyjesz na swój ekwipunek.', [12 => [1,3,5,7]]);
    $weekly('Wzmocnienie Przedmiotu(n)', 'b/bd/Wzmocnienie_Przedmiotu%28n%29.png', 'Wzmocnienie_Przedmiotu(n)',
        'Dodaje nowy bonus do przedmiotu (maksymalnie do 4 bonusów).',
        "Dodanie bonusu może się nie udać.\n- Wersja (n) jest niezdatna do handlu i nie można jej włożyć do magazynu.",
        [], 'rozwoj', 'Nie sprzedasz tego. Przydaje się przed użyciem Zaczarowania.', [12 => [2,4,6]]);
    $weekly('Błogosławieństwo Smoka', '9/93/B%C5%82ogos%C5%82awie%C5%84stwo_Smoka.png', 'B%C5%82ogos%C5%82awie%C5%84stwo_Smoka',
        'Natychmiast odnawia całe PŻ i PE.', "- Nie można nim handlować, ale da się je magazynować i łączyć.\n- Zostaw zapas na bossów i Hydrę.",
        [], 'walka', 'Zostaw zapas na walkę z Hydrą.', [12 => $all]);
    $weekly('Rada Pustelnika', '7/7e/Rada_Pustelnika.png', 'Rada_Pustelnika',
        'Zwiększa szansę na udane przeczytanie Księgi Umiejętności lub Kamienia Duchowego do 250%.',
        "Klikasz Radę Pustelnika, a potem czytasz wybraną księgę.\n- Nie można nią handlować, ale da się ją magazynować i łączyć.\n- Najlepiej używać razem ze Zwojem Egzorcyzmu.",
        [], 'rozwoj', 'Codziennie od 16:00. Zbieraj, jeśli rozwijasz umiejętności.', [16 => $all]);
    $weekly('Zwój Egzorcyzmu', 'e/e8/Zw%C3%B3j_Egzorcyzmu.png', 'Zw%C3%B3j_Egzorcyzmu',
        'Pozwala od razu przeczytać kolejną księgę, bez czekania.',
        "Działa na Księgi Umiejętności, Kamienie Duchowe i Kamienie Duchowe+.\n- Nie można nim handlować, ale da się go magazynować i łączyć.",
        [], 'rozwoj', 'Razem z Radą Pustelnika najszybciej podnosi umiejętności.', [16 => [2,4,6]]);
    $weekly('Atak Boga Smoków', '8/8d/Atak_Boga_Smok%C3%B3w.png', 'Atak_Boga_Smok%C3%B3w',
        'Zwiększa zadawane obrażenia o 12–20% na 30 minut.', "- Nie można nim handlować, ale da się go magazynować i łączyć.\n- Przydatny na bossów, instancje i Hydrę.",
        [], 'walka', 'Zostaw zapas na bossów i Hydrę.', [20 => [1,2,3,4,5]]);
    $weekly('Obrona Boga Smoków', '3/3a/Obrona_Boga_Smok%C3%B3w.png', 'Obrona_Boga_Smok%C3%B3w',
        'Zmniejsza otrzymywane obrażenia na 30 minut.', "Wiki podaje w opisie zakres 12–20%, a w funkcji 12–15%.\n- Nie można nią handlować, ale da się ją magazynować i łączyć.",
        [], 'walka', 'Przydatna w instancjach i przy Hydrze.', [20 => [1,3]]);
    $weekly('Księga Umiejętności', '3/32/Ksi%C4%99ga_Umiej%C4%99tno%C5%9Bci.png', 'Ksi%C4%99ga_Umiej%C4%99tno%C5%9Bci',
        'Podnosi umiejętność od M1 do G1.',
        "Szansa na udane przeczytanie to 40%. Od M1 do G1 potrzeba łącznie 55 udanych prób.\n- Można nią handlować z graczami, sprzedać w tobole i wysłać pocztą.",
        [], 'zarobek', 'Można nią handlować, a każdy gracz potrzebuje wielu sztuk.', [20 => [2,4,5]]);
    $weekly('Eliks. białego smoka (S)', '9/91/Eliks._bia%C5%82ego_smoka_%28S%29.png', 'Eliks._bia%C5%82ego_smoka_(S)',
        '+10% obrażeń przez 200 ataków.', "Każdy atak zużywa jeden ładunek.\n- Sprzedasz go u NPC, ale nie innym graczom.",
        [], 'walka', 'Tylko do własnego użytku.', [20 => [6,7]]);
    $weekly('Szkatułka Blasku Księżyca', '5/5c/Szkatu%C5%82ka_Blasku_Ksi%C4%99%C5%BCyca.png', 'Szkatu%C5%82ka_Blasku_Ksi%C4%99%C5%BCyca',
        'Wypada ze zwykłych potworów i zawiera losowy przedmiot.',
        "Może zawierać m.in. Kulę Błogosławieństwa, Zwój Błogosławieństwa, Medale Smoka, Dłoń Krytyka i Przebicia, Zwój Boga Smoków, Pierścień Języka albo od 10 000 do 100 000 EXP.\n- Można nią handlować i łączyć ją w stosy do 200 sztuk.\n- Wypada z potworów, więc zbierasz ją przy okazji expienia.",
        ['Kula Błogosławieństwa' => 'a/a8/Kula_B%C5%82ogos%C5%82awie%C5%84stwa.png', 'Dłoń Krytyka' => '5/53/D%C5%82o%C5%84_Krytyka.png', 'Dłoń Przebicia' => '9/93/D%C5%82o%C5%84_Przebicia.png', 'Zwój Boga Smoków' => '3/3b/Zw%C3%B3j_Boga_Smok%C3%B3w.png'],
        'zarobek', 'Łączy expienie z zarobkiem: wypada z potworów i można ją sprzedać.', [20 => [6,7]]);

    $extra = function ($name, $file, $page, $sum, $det, $items, $focus, $note, $lvl, $from, $to) use ($ev, $img, $wiki) {
        $list = []; foreach ($items as $n => $f) $list[] = "$n | $img$f";
        $ev->execute(['extra', $name, $file ? $img . $file : '', $wiki . $page, $sum, $det, implode("\n", $list), $focus, $note, $lvl, $from, $to]);
    };
    $xmas = 'Event_%C5%9Awi%C4%85teczny_2026'; $yb = 'Serwery_Yohara_Boost_2026';
    $extra('Event Świąteczny 2026', '9/94/Skarpetka.png', $xmas, 'Szukaj skradzionych skarpetek Mikołaja i odbieraj nagrody.',
        "Znajdź skarpetki skradzione Świętemu Mikołajowi i oddaj mu je za nagrody. W wioskach stoją też choinka i świąteczne dekoracje.\n- W Item-Shopie do 8 stycznia działa oferta świąteczna, m.in. Transfer bonusów za 97 SM (5 razy na 7 dni).\n- Kalendarz adwentowy skończył się 24 grudnia, a Koło Zimowego Blasku 18 grudnia.\nUwaga: świąteczna lista eventów pobocznych (dropy 16:00–20:00 i 20:00–24:00) według wiki nie obejmuje serwerów tymczasowych. Na Yohara Boost trzymaj się planu tygodnia.",
        ['Skarpetka' => '9/94/Skarpetka.png', 'Świąteczna Skrzynia' => '4/45/%C5%9Awi%C4%85teczna_Skrzynia.png'], '', '', 0, '2026-12-01 00:00', '2027-01-08 23:59');
    $extra('Event Płatków Śniegu', 'b/ba/Czar_P%C5%82atk%C3%B3w_%C5%9Aniegu.png', 'Event_P%C5%82atk%C3%B3w_%C5%9Aniegu', 'Buff z dodatkowym doświadczeniem i skrzynie z nagrodami.',
        "Liczby poniżej pochodzą z opisu poprzedniej edycji na wiki i w tym roku mogą być inne.\nCzar Płatków Śniegu trwa 24 godziny i poniżej poziomu czempiona daje +30% PD, +5% szansy na drop i +3% siły przeciwko potworom.\nTrzy sposoby na aktywację:\n- pokonuj potwory stopnia 2, 3 i 4 oraz Metiny ze swojego zakresu poziomów, aż zbierzesz 4 buffy,\n- przynieś Mikołajowi 5 skarpetek,\n- przynieś Mikołajowi 6 szklanek Grzańca.\nZ aktywnym czarem zbierasz Śnieżne Kule i Gałązki Bałwana. 12 + 12 sztuk wymienisz na Czarodziejską Różdżkę (5 razy na 24 godziny). Różdżka zamienia potwory w bałwany, z których może wypaść Skrzynia Płatków Śniegu.\n- 15 różdżek wymienisz na wierzchowca Śnieżna Kometa albo zwierzaka Śnieżny Bambi. Oba razem dają +50% PD.",
        ['Skrzynia Płatków Śniegu' => 'e/ec/Skrzynia_P%C5%82atk%C3%B3w_%C5%9Aniegu.png', 'Śnieżna Czar. Różdżka' => 'a/a8/%C5%9Anie%C5%BCna_Czar._R%C3%B3%C5%BCd%C5%BCka.png', 'Śnieżna Kometa' => '9/94/%C5%9Anie%C5%BCna_Kometa_%28piecz%C4%99%C4%87%29.png', 'Śnieżny Bambi' => '0/01/%C5%9Anie%C5%BCny_Bambi_%28piecz%C4%99%C4%87%29.png'],
        'exp', 'Buff z PD działa przez całą dobę, więc warto odnawiać go codziennie do 8 stycznia.', 60, '2026-12-01 00:00', '2027-01-08 23:59');
    $extra('Odświętny Event Okey', '8/8c/Z%C5%82ota_Skrzynia_Okey.png', 'Minigra:_Karty_Okey', 'Karcianka Okey w wersji świątecznej. Karty wypadały z potworów do 24 grudnia.',
        "Event skończył się 25 grudnia o 23:59.\n- NPC z nagrodami jest dostępny do 1 stycznia 2027. Odbierz do tego czasu zaległe nagrody.",
        ['Złota Skrzynia Okey' => '8/8c/Z%C5%82ota_Skrzynia_Okey.png', 'Srebrna Skrzynia Okey' => '9/95/Srebrna_Skrzynia_Okey.png', 'Brązowa Skrzynia Okey' => '4/41/Br%C4%85zowa_Skrzynia_Okey.png'], '', '', 70, '2026-12-01 00:00', '2026-12-25 23:59');
    $extra('Zimowa Tombola', '6/6a/Tombola_2025_edycja_zimowa_-_banner.png', $xmas, 'Codziennie darmowy los w Item-Shopie.',
        "Zaglądaj do Item-Shopu w grze codziennie od 4:00, żeby odebrać darmowy los.\n- Według ogólnego opisu Tomboli na wiki możesz też dokupić do 5 losów dziennie, od 22 SZ za sztukę.",
        [], '', '', 0, '2026-12-25 00:00', '2027-01-27 23:59');
    $extra('Echa Mocy', 'b/bc/Echo_Si%C5%82y_%2B0.png', 'Echa_Mocy', 'Buff do ataku lub umiejętności, dostępny od 70 poziomu.',
        "Na 70 poziomie dostajesz misję od Ah-Yu. Po jej ukończeniu wybierasz Echo Siły (zwykłe ataki) albo Echo Umiejętności.\nEcho ładuje się od 1 do 5 godzin czasu online, a potem daje buff:\n- Echo Siły: od 1,1x (500 ataków) na +0 do 2x (2500 ataków) na +4,\n- Echo Umiejętności: od 1,1x (50 użyć) na +0 do 2x (400 użyć) na +4.\nEcha od +0 do +4 nie przechodzą w transferze postaci, więc zużyj je tutaj.",
        ['Echo Siły +0' => 'b/bc/Echo_Si%C5%82y_%2B0.png', 'Echo Siły +4' => '2/27/Echo_Si%C5%82y_%2B4.png', 'Echo Umiejętności +0' => 'b/be/Echo_Umiej%C4%99tno%C5%9Bci_%2B0.png', 'Echo Umiejętności +4' => 'a/ad/Echo_Umiej%C4%99tno%C5%9Bci_%2B4.png'],
        'walka', 'Echo nie przechodzi w transferze. Używaj go na bieżąco.', 70, '2026-11-13 10:00', '2027-02-24 10:00');
    $extra('Dzieci Kwiaty', '1/19/Nasiona_Kwiat%C3%B3w.png', 'Dzieci_Kwiaty', 'Nasiona ze wszystkich potworów, a z nich kwiaty z bonusami na 12 godzin.',
        "Nasiona Kwiatów wypadają ze wszystkich potworów. Każda saszetka daje jedną z pięciu latorośli. 10 takich samych zamienisz na pudełko z nagrodą.\nKwiaty działają 12 godzin, jeśli użycie się powiedzie:\n- Narcyz: więcej doświadczenia,\n- Lilia: więcej przedmiotów z potworów,\n- Konwalia: większa siła ataku,\n- Chryzantema: większa szansa na cios krytyczny.",
        ['Narcyz' => '8/81/Narcyz.png', 'Lilia' => '6/6c/Lilia.png', 'Konwalia' => 'd/d3/Konwalia.png', 'Chryzantema' => '1/11/Chryzantema.png', 'Losowa Skrzynka' => 'd/dd/Losowa_Skrzynka.png'],
        'exp', 'Narcyz zwiększa zdobywane doświadczenie na 12 godzin, a nasiona wypadają przy okazji.', 0, '2026-11-13 10:00', '2027-02-24 10:00');
    $extra('Superkamienie Metin', '', 'Super_Kamienie_Metin', 'W poniedziałki i piątki pojawiają się częściej niż w inne dni.',
        "Podczas eventu w miejscu jednego kamienia Metin może stać nawet pięć takich samych.\n- Wiki nie podaje konkretnych godzin, więc obserwuj ogłoszenia w grze.\n- Nakłada się na cotygodniową misję „Zniszcz 50 kamieni Metin” (poziom 100+).",
        [], 'zarobek', 'Dużo Metinów w jednym miejscu to więcej dropu z aktywnego eventu.', 0, '2026-11-13 10:00', '2027-02-24 10:00');

    $dt = $d->prepare('INSERT INTO dates (at, title, note, important) VALUES (?, ?, ?, ?)');
    foreach ([
        ['2026-11-13 10:00', 'Start serwera', '', 0],
        ['2027-01-01 23:59', 'Ostatni dzień odbioru nagród Okey', 'Wiki podaje „do 01.01.2027” bez godziny. Lepiej nie czekać do wieczora.', 0],
        ['2027-01-08 23:59', 'Koniec Eventu Świątecznego i Płatków Śniegu', 'Do tego czasu korzystaj z buffa PD i oddaj skarpetki.', 1],
        ['2027-01-27 23:59', 'Koniec Zimowej Tomboli', '', 0],
        ['2027-02-17 00:00', 'Start rejestracji transferu postaci', 'Wcześniej odblokuj transfer poziomu I: poziom czempiona 1 i misja Badania Biologa 1.', 1],
        ['2027-02-24 10:00', 'Zamknięcie serwera i koniec rankingu', 'Pakiety w Item-Shopie znikną kilka godzin wcześniej. Czempiona zdobądź najpóźniej kilka dni przed tą datą.', 1],
        ['2027-02-25 00:00', 'Pierwsza tura transferów', 'Wiki podaje w jednym miejscu 24, a w drugim 25 lutego. Sprawdź oficjalne ogłoszenie.', 0],
        ['2027-03-03 09:00', 'Koniec rejestracji transferu', 'Tego samego dnia odbywa się druga tura transferów. Po tej godzinie nie zgłosisz już postaci.', 1],
    ] as $r) $dt->execute($r);
}

/** Ogłoszenie z forum „Nasze świąteczne eventy” (24–26.12.2026). Dopisywane także do istniejącej bazy. */
function seed_xmas_2026(PDO $d): void {
    $forum = 'https://board.pl.metin2.gameforge.com/index.php?thread/180007-nasze-%C5%9Bwi%C4%85teczne-eventy/';
    $box = 'https://pl-wiki.metin2.gameforge.com/images/5/5c/Szkatu%C5%82ka_Blasku_Ksi%C4%99%C5%BCyca.png';
    $s = $d->prepare("INSERT INTO events (kind, name, image, link, summary, details, items, focus, focus_note, min_level, starts_at, ends_at) VALUES ('extra', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $has = $d->prepare("SELECT 1 FROM events WHERE name = ? AND starts_at = ?");
    foreach ([
        ['Świąteczny dopalacz PD i łupów', '', '+50% PD i +20% dropów od 18:00 do 22:00.',
            "Dopalacz działa przez trzy wieczory, zawsze od 18:00 do 22:00:\n- 24 grudnia,\n- 25 grudnia,\n- 26 grudnia.\nW tym czasie dostajesz 50% więcej doświadczenia i 20% więcej łupów.",
            '', 'exp', 'Cztery godziny z dodatkowym doświadczeniem. Zaplanuj na nie dłuższe expienie.', 0, '2026-12-26 18:00', '2026-12-26 22:00'],
        ['Świąteczne Szkatuły Blasku Księżyca', $box, 'Szkatuły wypadają z przeciwników na wszystkich mapach.',
            "Zwykle szkatuły wypadają w weekendy dopiero od 20:00. Tego dnia zaczynają już od 12:00.\n- Można nimi handlować i łączyć je w stosy do 200 sztuk.\n- Zawierają losowe przedmioty, m.in. Kulę Błogosławieństwa i Zwój Błogosławieństwa.",
            "Szkatułka Blasku Księżyca | $box", 'zarobek', '10 godzin ze szkatułami, które można sprzedać. Zbierasz je przy okazji expienia.', 0, '2026-12-26 12:00', '2026-12-26 22:00'],
        ['Gorączka Metin', '', 'Niszcz kamienie Metin i przywołuj trudnych bossów.',
            "Zniszcz 5 kamieni Metin ze swojego przedziału poziomów, a dostaniesz zwój wyzwania.\nZwój przywołuje specjalny kamień Metin. Po jego zniszczeniu pojawia się wyjątkowo trudny przeciwnik, np. Beran-Setaou, Jotun Thrym albo Tajemniczy Mnich.",
            '', 'zarobek', '', 30, '2026-12-25 00:00', '2026-12-25 23:59'],
    ] as [$name, $img, $sum, $det, $items, $focus, $note, $lvl, $from, $to]) {
        $has->execute([$name, $from]);
        if (!$has->fetchColumn()) $s->execute([$name, $img, $forum, $sum, $det, $items, $focus, $note, $lvl, $from, $to]);
        $has->closeCursor();
    }
}
