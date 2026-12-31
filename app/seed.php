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

/** Ogłoszenia „Wspaniałe eventy na Nowy Rok” i „Metin2 kończy 20 lat” (28.12.2026) oraz strona Twitch Drops. Dopisywane także do istniejącej bazy. */
function seed_newyear_2027(PDO $d): void {
    $forumNy = 'https://board.pl.metin2.gameforge.com/index.php?thread/180008-wspania%C5%82e-eventy-na-nowy-rok/';
    $forum20 = 'https://board.pl.metin2.gameforge.com/index.php?thread/180020-metin2-ko%C5%84czy-20-lat-przegl%C4%85d-nagr%C3%B3d-jubileuszowych/';
    $drops = 'https://play.metin2.gameforge.com/twitchdrops';
    $w = 'https://pl-wiki.metin2.gameforge.com/images/';
    $img = [
        'title' => $w . '8/8d/Tytu%C5%82_%28System_Tytu%C5%82%C3%B3w%29.png', 'chest' => $w . '8/85/Skrzynia_Jubileuszowa.png', 'fire' => $w . '9/91/Fajerwerki.png',
        'loot' => $w . '2/29/Przepustka_%C5%81upu.png', 'deer' => $w . 'c/c2/Renifer_%C5%9Bnie%C5%BCycy_%28piecz%C4%99%C4%87%29.png', 'smith' => $w . 'e/e6/Kamie%C5%84_Kowala.png',
        'rit' => $w . '2/2c/Kamie%C5%84_Rytualny.png', 'sm' => $w . '4/4a/Kupon_SM_%28100%29.png', 'flame' => $w . '1/19/Smoczy_P%C5%82omie%C5%84.png',
        'ring' => $w . 'b/b9/Pier%C5%9Bcie%C5%84_Do%C5%9Bwiadczenia.png', 'nazar' => $w . '5/51/Amulet_Nazara.png', 'manni' => $w . '9/91/Manni_%28piecz%C4%99%C4%87%29.png',
        'bonsai' => $w . 'c/c5/Bonsai_%28piecz%C4%99%C4%87%29.png', 'gloves' => $w . '3/3f/R%C4%99kawice_Z%C5%82odzieja.png', 'tp' => $w . 'c/c3/Kamie%C5%84_Teleportacji.png',
        'ench' => $w . '9/9a/Zaczarowanie_Przedmiotu.png', 'spiral' => $w . 'e/e7/Spirala_Czasu_%2830%25%29.png', 'shop' => $w . 'f/f0/Osobisty_Sklepik_Premium.png',
        'auto' => $w . '2/22/Auto_%C5%81owy.png', 'enasir' => $w . '1/15/Dozorca_Enasir_%28h%29.png', 'orison' => 'https://en-wiki.metin2.gameforge.com/images/6/61/Orison.png',
    ];
    $items = fn(array $l) => implode("\n", array_map(fn($n, $k) => $k === '' ? $n : "$n | {$img[$k]}", array_keys($l), $l));
    $how = "\nJak odebrać:\n- połącz konto Metin2 z Twitchem: w kliencie Gameforge wybierz Metin2, konto i „Twitch Linking” (menu z trzema kropkami),\n- oglądaj dowolny stream Metin2 z włączonymi dropami, czas z różnych kanałów się sumuje,\n- odbierz nagrodę w ekwipunku dropów na Twitchu najpóźniej 24 godziny po końcu kampanii,\n- przedmiot trafi do magazynu Item-Shopu i tam przypiszesz go postaci.\nJedno konto Twitch łączy się z jednym kontem gry, więc wybierz właściwe. Nazwy z angielskim dopiskiem w nawiasie są przetłumaczone przez nas.";
    $raffle = "\nLosowania na żywo:\n- odbywają się tylko na Twitchu, kilka razy podczas streamu,\n- na stronie łączenia konta zaznacz nowe pole zgody na losowania, także gdy konto jest już połączone,\n- konto gry musi być założone przed 1 grudnia 2026, mieć postać na co najmniej 75 poziomie i nie może być zablokowane,\n- na jedno konto przypada najwyżej jedna wygrana dziennie, a potwierdzenie przychodzi pocztą w grze.";

    // Tombola była już wpisana z datą z wiki. Oficjalne ogłoszenie podaje 26 stycznia i nazwę edycji.
    $tom = ['Tombola Gwiazdy Polarnej', $img['title'], $forumNy, 'Codzienne losy w Item-Shopie. Główna nagroda: stały tytuł Gwiazda Polarna.',
        "Losy odbierasz i kupujesz w Item-Shopie w grze. Nowy dzień zaczyna się o 0:00.\n- Darmowy los dostajesz raz dziennie na konto, jeśli masz ukończone Badanie Biologa 1.\n- Dokupić możesz do 10 losów dziennie: od 24 do 81 SZ. Losy na następny dzień są tańsze, od 22 do 61 SZ.\n- Każdy los coś daje: przedmiot albo Symbol Szczęścia. Trzy symbole wymieniasz na nagrodę zależną od sumy punktów.\n- Tytuł Gwiazda Polarna jest za 26–27 punktów, a najwyższa nagroda, Smoczy Płomień, za 43–45.\nWygrane dnia znane do tej pory:\n- 29 grudnia: Kupon SM (100),\n- 30 grudnia: Magiczny Kamień.\nKolejne pojawiają się na bieżąco na wiki.",
        $items(['Tytuł: Gwiazda Polarna' => 'title', 'Smoczy Płomień' => 'flame', 'Kupon SM (100)' => 'sm', 'Przepustka Łupu (7 dni)' => 'loot', 'Renifer śnieżycy (15 dni)' => 'deer', 'Kamień Kowala' => 'smith', 'Kamień Rytualny' => 'rit']),
        '2026-12-25 05:00', '2027-01-26 23:59'];
    $d->prepare("UPDATE events SET name = ?, image = ?, link = ?, summary = ?, details = ?, items = ?, starts_at = ?, ends_at = ? WHERE kind = 'extra' AND name = 'Zimowa Tombola'")->execute($tom);
    $d->exec("UPDATE dates SET at = '2027-01-26 23:59', title = 'Koniec Tomboli Gwiazdy Polarnej' WHERE title = 'Koniec Zimowej Tomboli'");

    $s = $d->prepare("INSERT INTO events (kind, name, image, link, summary, details, items, starts_at, ends_at, focus, focus_note, min_level) VALUES ('extra', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0)");
    $has = $d->prepare("SELECT 1 FROM events WHERE name = ?");
    foreach ([
        [...$tom, '', ''],
        ['Fajerwerki Metin2', $img['fire'], $forumNy, 'Kolorowe fajerwerki na powitanie 2027 roku.',
            "Pokaz fajerwerków w grze z okazji Sylwestra i Nowego Roku.\n- Ogłoszenie nie wspomina o żadnych nagrodach ani bonusach, to event do oglądania.",
            '', '2026-12-29 00:00', '2027-01-01 23:59', '', ''],
        ['Jubileusz: misje przygotowawcze', $img['chest'], $forum20, 'Misje dla wszystkich graczy przed 20. urodzinami Metin2.',
            "Misje przygotowawcze są dostępne w grze od 4 stycznia.\n- Od 8 do 10 stycznia dochodzą trzy misje specjalne. Odblokujesz je przez Twitch Drops, po jednej na dzień streamu.\n- Od 12 stycznia pojawią się kolejne misje, razem z nowym eventem jubileuszowym.\nGameforge nie podał, na czym polegają misje, co dają ani kiedy się kończą. Data końca tutaj to dzień przed startem nowego eventu.",
            '', '2027-01-04 00:00', '2027-01-11 23:59', '', ''],
        ['Twitch Drops przed jubileuszem', $img['ring'], $drops, 'Siedem nagród za łącznie 8 godzin oglądania streamów Metin2.',
            "Łączny czas oglądania i nagrody:\n- 1 godz.: Pierścień Doświadczenia (3 dni),\n- 2 godz.: 3x Orison, zmienia bonusy 6 i 7,\n- 3 godz.: Przepustka Łupu (7 dni),\n- 5 godz.: Bonsai, zwierzak zbierający łup (7 dni),\n- 6 godz.: Fragment pieczęci (Seal Fragment) i wierzchowiec Manni (5 dni),\n- 7 godz.: Błogosławieństwo taoisty (Taoist Blessing, 7 dni) i Amulet Nazara (7 dni),\n- 8 godz.: Aura maski I (Mask Aura I)." . $how,
            $items(['Pierścień Doświadczenia (3 dni)' => 'ring', 'Orison x3' => 'orison', 'Przepustka Łupu (7 dni)' => 'loot', 'Bonsai (7 dni)' => 'bonsai', 'Manni (5 dni)' => 'manni', 'Amulet Nazara (7 dni)' => 'nazar']),
            '2027-01-04 12:00', '2027-01-11 10:00', 'exp', 'Po godzinie oglądania masz Pierścień Doświadczenia, a po siedmiu Amulet Nazara z +50% PD.'],
        ['Stream jubileuszowy, dzień 1', $img['chest'], $drops, 'Drops za 1,5 godziny oglądania i losowania nagród na żywo.',
            "Oficjalny stream trwa od 14:00 do 16:00. Dropy zbierasz do 23:59.\nŁączny czas oglądania i nagrody:\n- 30 min: Dozorca Enasir (3 dni),\n- 45 min: 25x Kamień Teleportacji i Eliksir żelaznego smoka S (Iron Dragon Elixir),\n- 1 godz.: 3x Skrzynia Jubileuszowa,\n- 1 godz. 30 min: 3x Zaczarowanie Przedmiotu i Amulet Nazara (3 dni).\nTego dnia przez Twitch Drops odblokujesz też pierwszą misję specjalną." . $raffle . $how,
            $items(['Dozorca Enasir (3 dni)' => 'enasir', 'Kamień Teleportacji x25' => 'tp', 'Skrzynia Jubileuszowa x3' => 'chest', 'Zaczarowanie Przedmiotu x3' => 'ench', 'Amulet Nazara (3 dni)' => 'nazar']),
            '2027-01-08 14:00', '2027-01-08 23:59', 'rozwoj', 'Półtorej godziny oglądania daje komplet nagród z tego dnia.'],
        ['Stream jubileuszowy, dzień 2', $img['chest'], $drops, 'Drops za 1,5 godziny oglądania i losowania nagród na żywo.',
            "Oficjalny stream trwa od 14:00 do 16:00. Dropy zbierasz do 23:59.\nŁączny czas oglądania i nagrody:\n- 30 min: Osobisty Sklepik Premium (3 dni),\n- 45 min: 25x Kamień Teleportacji i Spirala Czasu (30%), skraca czekanie u Biologa,\n- 1 godz.: 3x Skrzynia Jubileuszowa,\n- 1 godz. 30 min: Rękawice Złodzieja (3 dni) i Auto Łowy (3 dni).\nTego dnia przez Twitch Drops odblokujesz też drugą misję specjalną." . $raffle . $how,
            $items(['Osobisty Sklepik Premium (3 dni)' => 'shop', 'Kamień Teleportacji x25' => 'tp', 'Spirala Czasu (30%)' => 'spiral', 'Skrzynia Jubileuszowa x3' => 'chest', 'Rękawice Złodzieja (3 dni)' => 'gloves', 'Auto Łowy (3 dni)' => 'auto']),
            '2027-01-09 14:00', '2027-01-09 23:59', 'zarobek', 'Rękawice Złodzieja zwiększają drop, a sklepik ułatwia sprzedaż. Razem 1,5 godziny oglądania.'],
        ['Stream jubileuszowy, dzień 3', $img['chest'], $drops, 'Pierwszy pokaz nowego eventu, Drops i losowania na żywo.',
            "Oficjalny stream trwa od 14:00 do 16:00. Dropy zbierasz do 23:59.\nTego dnia Gameforge pokaże nowy event jubileuszowy, który rusza 12 stycznia.\nŁączny czas oglądania i nagrody:\n- 30 min: Handlarz Enasir (Merchant Enasir, 3 dni),\n- 45 min: 25x Kamień Teleportacji i Orison,\n- 1 godz.: 3x Skrzynia Jubileuszowa,\n- 1 godz. 30 min: 3x Zaczarowanie Przedmiotu i Eliksir białego smoka S (White Dragon Elixir).\nTego dnia przez Twitch Drops odblokujesz też trzecią misję specjalną." . $raffle . $how,
            $items(['Kamień Teleportacji x25' => 'tp', 'Orison' => 'orison', 'Skrzynia Jubileuszowa x3' => 'chest', 'Zaczarowanie Przedmiotu x3' => 'ench']),
            '2027-01-10 14:00', '2027-01-10 23:59', 'rozwoj', 'Półtorej godziny oglądania daje komplet nagród z tego dnia.'],
        ['Event jubileuszowy: 20 lat Metin2', $img['chest'], $forum20, 'Nowy event w grze i kolejne misje od 12 stycznia.',
            "12 stycznia 2027 mija 20 lat Metin2. Tego dnia rusza nowy event jubileuszowy z nagrodami, a z nim kolejne misje.\n- Szczegóły Gameforge pokaże na streamie w niedzielę 10 stycznia.\n- Godziny startu i daty końca jeszcze nie podano. Koniec ustawiony tutaj na 31 stycznia to na razie data końca kampanii Twitch Drops.",
            '', '2027-01-12 00:00', '2027-01-31 23:59', '', ''],
        ['Twitch Drops po jubileuszu', $img['gloves'], $drops, 'Siedem nagród za łącznie 8 godzin oglądania streamów Metin2.',
            "Łączny czas oglądania i nagrody:\n- 1 godz.: Esencja pradawnego smoka (Ancient Dragon Essence) i Eliksir białego smoka S (White Dragon Elixir),\n- 2 godz.: Esencja pradawnego smoka i Rękawice Złodzieja (7 dni),\n- 3 godz.: Esencja pradawnego smoka i 3x Zaczarowanie Przedmiotu,\n- 5 godz.: 3x Pakiet lampionów (Lantern Bundle) i Auto Łowy (7 dni),\n- 6 godz.: Esencja pradawnego smoka i Bonsai, zwierzak zbierający łup (7 dni),\n- 7 godz.: Esencja pradawnego smoka i Amulet Nazara (7 dni),\n- 8 godz.: 3x Pakiet lampionów i wierzchowiec Manni (5 dni)." . $how,
            $items(['Rękawice Złodzieja (7 dni)' => 'gloves', 'Zaczarowanie Przedmiotu x3' => 'ench', 'Auto Łowy (7 dni)' => 'auto', 'Bonsai (7 dni)' => 'bonsai', 'Amulet Nazara (7 dni)' => 'nazar', 'Manni (5 dni)' => 'manni']),
            '2027-01-12 12:00', '2027-01-31 23:59', 'zarobek', 'Po dwóch godzinach oglądania masz Rękawice Złodzieja na 7 dni.'],
    ] as $e) { $has->execute([$e[0]]); if (!$has->fetchColumn()) $s->execute($e); $has->closeCursor(); }

    $dt = $d->prepare('INSERT INTO dates (at, title, note, important) SELECT ?, ?, ?, ? WHERE NOT EXISTS (SELECT 1 FROM dates WHERE title = ?)');
    foreach ([
        ['2027-01-04 12:00', 'Start Twitch Drops i misji jubileuszowych', 'Wcześniej połącz konto Metin2 z Twitchem i zaznacz zgodę na losowania.', 1],
        ['2027-01-08 14:00', 'Streamy jubileuszowe, 8–10 stycznia', 'Codziennie 14:00–16:00 na Twitchu. Do losowań potrzebujesz postaci na 75 poziomie.', 1],
        ['2027-01-12 00:00', 'Nowy event na 20 lat Metin2', 'Godziny startu jeszcze nie podano.', 1],
        ['2027-01-31 23:59', 'Koniec Twitch Drops', 'Zdobyte nagrody odbierz na Twitchu w ciągu 24 godzin.', 0],
        ['2027-01-26 23:59', 'Koniec Tomboli Gwiazdy Polarnej', '', 0],
    ] as $r) $dt->execute([...$r, $r[1]]);
}

/** Ogłoszenie „Event jubileuszowy i event Łowcy Bossów” (1–11.01.2027). Zasady i ceny uzupełnione z wiki. */
function seed_anniversary_2027(PDO $d): void {
    $forum = 'https://board.pl.metin2.gameforge.com/index.php?thread/180009-event-jubileuszowy-i-event-%C5%82owcy-boss%C3%B3w/';
    $w = 'https://pl-wiki.metin2.gameforge.com/images/';
    $shop = [ // cena w monetach => przedmioty
        1 => ['Kawałek Ciasta' => '6/69/Kawa%C5%82ek_Ciasta.png'],
        5 => ['Flaga Jubileuszowa' => '6/60/Flaga_Jubileuszowa.png'],
        7 => ['Fryzura Muszkietera' => '7/78/Fryzura_Muszkietera.png', 'Kostium Muszkietera' => '8/8e/Kostium_Muszkietera.png', 'Sukienka Salsa' => '2/2c/Sukienka_Salsa.png'],
        9 => ['Kok Salsa' => '5/59/Kok_Salsa.png'],
        19 => ['Karta Przetasowania' => 'a/a9/Karta_Przetasowania.png', 'Karta Resetu' => '6/60/Karta_Resetu.png', 'Transformuj Kostium' => '2/2b/Transformuj_Kostium.png', 'Zaczaruj Kostium' => '9/95/Zaczaruj_Kostium.png'],
        20 => ['Skrzynia Jubileuszowa' => '8/85/Skrzynia_Jubileuszowa.png'],
        30 => ['Szarfa Jubile. (prosta)' => '9/90/Szarfa_Jubile._%28prosta%29.png'],
        40 => ['Kamień Kowala' => 'e/e6/Kamie%C5%84_Kowala.png', 'Księga Obróbki Kamienia' => '1/16/Ksi%C4%99ga_Obr%C3%B3bki_Kamienia.png'],
        45 => ['Wzmocnienie Przedmiotu(n)' => 'b/bd/Wzmocnienie_Przedmiotu%28n%29.png', 'Zaczarowanie Przedmiotu(n)' => 'a/a9/Zaczarowanie_Przedm.%28n%29.png'],
        49 => ['Różowa Smocza Fasola' => 'd/da/R%C3%B3%C5%BCowa_Smocza_Fasola.png'],
        100 => ['Bonsai (pieczęć)' => 'c/c5/Bonsai_%28piecz%C4%99%C4%87%29.png'],
        120 => ['Jajo Nemere' => 'e/e2/Jajo_Nemere.png', 'Jajo Razadora' => 'f/f7/Jajo_Razadora.png'],
        500 => ['Szlach.Sm. Skrz. (kol.)' => 'f/f2/Szlach.Sm._Skrz._%28kol.%29.png'],
    ];
    $items = '';
    foreach ($shop as $price => $l) foreach ($l as $n => $u) $items .= "$n | $w$u | $price " . ($price === 1 ? 'moneta' : 'monet') . "\n";

    $s = $d->prepare("INSERT INTO events (kind, name, image, link, summary, details, items, focus, focus_note, min_level, starts_at, ends_at) VALUES ('extra', ?, ?, ?, ?, ?, ?, ?, ?, ?, '2027-01-01 00:00', '2027-01-11 23:59')");
    $has = $d->prepare("SELECT 1 FROM events WHERE name = ?");
    foreach ([
        ['Event jubileuszowy: chorągiewki i monety', $w . '8/8f/Moneta_Jubileuszowa.png', $forum, 'Zbieraj chorągiewki z potworów. Wymienisz je na +100% PD albo monety do sklepiku.',
            "Chorągiewki wypadają z potworów. Zanosisz je do NPC Torcik w wiosce:\n- 10 chorągiewek to Kawałek Ciasta: +100% PD przez 30 minut,\n- 50 chorągiewek to 1 Moneta Jubileuszowa, najwyżej 7 monet dziennie. Na komplet potrzebujesz 350 chorągiewek.\nMonety dostaniesz też gdzie indziej:\n- 5 monet dziennie na konto w Item-Shopie, jeśli masz ukończone Badanie Biologa z 30 poziomu,\n- kolejne 5 dziennie na konto z aktywnym Metin+, również do odbioru w Item-Shopie,\n- skrzynie Decimus i nagrody dnia w evencie Łowcy Bossów.\nIle da się uzbierać przez 11 dni: 77 monet od Torcika i 55 za Biologa, razem 132. Z Metin+ to 187. Do tego dochodzą monety z Łowców Bossów.\nGdzie szukać NPC:\n- Torcik: Yongan 663, 623; Joan 670, 650; Pyungmoo 350, 625,\n- Handlarz Jubileuszowy: Yongan 685, 577; Joan 610, 656; Pyungmoo 373, 693.\nMonet nie można sprzedać ani oddać innemu graczowi. Wydaj je do 11 stycznia, bo nie wiadomo, czy handlarz zostanie dłużej.\nCeny poniżej pochodzą z polskiej wiki, z poprzednich edycji (ostatnia aktualizacja: styczeń 2023). Ogłoszenie na ten rok ich nie podaje, więc sprawdź je u handlarza przed zbieraniem na coś drogiego.\nobraz: {$w}8/81/Oferta_Handlarza_Jubileuszowego.jpg | Sklepik Handlarza Jubileuszowego. Zrzut z wiki z 2017 roku, w tym roku oferta może się trochę różnić.",
            trim($items), 'exp', '10 chorągiewek daje pół godziny z +100% PD. Zbierasz je przy zwykłym expieniu.', 0],
        ['Łowcy Bossów: Wojownik Cieni', $w . 'e/ee/Z%C5%82ota_Skrzynia_Decimus.png', $forum, 'Uderzaj Wojownika Cieni i wymieniaj trafienia na skrzynie Decimus.',
            "Wojownik Cieni pojawia się w Dolinie Orków, na Pustyni, Lodowej Ziemi i Ognistej Ziemi. Według wiki wraca po 4 godzinach.\n- Każde trafienie zadaje 1 punkt obrażeń, więc ekwipunek nie ma znaczenia. Liczy się tylko liczba trafień.\n- Podczas walki masz o 20% niższą szybkość ataku.\n- Z bossa nic nie wypada. Zostań przy nim, aż zginie, bo odejście wcześniej zeruje licznik trafień i zabiera nagrodę dnia.\n- Po jego śmierci dostajesz +20% PD na 30 minut. Uwaga: ten bonus zastępuje +100% PD z Kawałka Ciasta, więc ciasto zjedz dopiero po walce.\nTrafienia wymieniasz u NPC Pan Kicaj w wiosce:\n- 500 trafień: Brązowa Skrzynia Decimus, może dać 1 monetę,\n- 1000 trafień: Srebrna Skrzynia Decimus, może dać 3 monety,\n- 2000 trafień: Złota Skrzynia Decimus, może dać 5 monet.\nMonety są tylko jedną z możliwych zawartości skrzyni.\nNagroda dnia: wystarczy jedno trafienie i obecność przy śmierci bossa. Odbierasz ją tego samego dnia przyciskiem Event przy minimapie (Shift + E). W poprzedniej edycji było tak:\n- dzień 1: Wino z Kwiatu Brzoskwini,\n- dzień 2: Peleryna Męstwa,\n- dzień 3: Mikstura Szybkości,\n- dzień 4: Moneta Jubileuszowa,\n- dzień 5: Mikstura Pośpiechu,\n- dzień 6: Mikstura Zarania,\n- dzień 7: Moneta Jubileuszowa,\n- dzień 8: Eliksir Księżyca,\n- dzień 9: Jajo Małpiszona,\n- dzień 10: Moneta Jubileuszowa,\n- dzień 11: Księga Młodego Zwierza.\nOgłoszenie nie podaje szczegółów, zasady pochodzą z wiki i poprzednich edycji.",
            "Złota Skrzynia Decimus | {$w}e/ee/Z%C5%82ota_Skrzynia_Decimus.png\nSrebrna Skrzynia Decimus | {$w}3/32/Srebrna_Skrzynia_Decimus.png\nBrązowa Skrzynia Decimus | {$w}0/0c/Br%C4%85zowa_Skrzynia_Decimus.png\nMoneta Jubileuszowa | {$w}8/8f/Moneta_Jubileuszowa.png",
            'rozwoj', 'Jedno trafienie dziennie wystarcza do nagrody dnia, a w skrzyniach mogą być monety.', 30],
    ] as $e) { $has->execute([$e[0]]); if (!$has->fetchColumn()) $s->execute($e); $has->closeCursor(); }

    $d->prepare('INSERT INTO dates (at, title, note, important) SELECT ?, ?, ?, ? WHERE NOT EXISTS (SELECT 1 FROM dates WHERE title = ?)')
      ->execute(['2027-01-11 23:59', 'Koniec eventu jubileuszowego i Łowców Bossów', 'Wydaj wcześniej Monety Jubileuszowe i wymień trafienia na skrzynie.', 1, 'Koniec eventu jubileuszowego i Łowców Bossów']);
    // 12 stycznia rusza osobny, zupełnie nowy event. Nazwa ma ich nie mylić.
    $d->exec("UPDATE events SET name = 'Nowy event na 20 lat Metin2' WHERE name = 'Event jubileuszowy: 20 lat Metin2'");
}
