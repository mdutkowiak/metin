# metin.daqu.eu

Strona dla graczy serwera Yohara Boost w Metin2: postęp do poziomu czempiona, plan eventów i odliczanie bonusu Uriela.
PHP 8.3 z Apache w jednym kontenerze, dane w pliku SQLite. Osobna baza nie jest potrzebna.

## Uruchomienie na mini PC

Potrzebne: Docker z Compose, nginx i certbot na hoście oraz rekord DNS `metin.daqu.eu` wskazujący na mini PC.

```sh
git clone https://github.com/mdutkowiak/metin.git
cd metin
cp .env.example .env      # uzupełnij skrzynkę SMTP, jeśli chcesz wysyłać linki do hasła
docker compose up -d --build
```

Strona działa wtedy lokalnie pod `http://127.0.0.1:8086`. Inny port ustawisz w `.env` (`METIN_PORT`); zmień go też w pliku nginx.

```sh
sudo cp nginx/metin.daqu.eu.conf /etc/nginx/sites-available/metin.daqu.eu
sudo ln -s /etc/nginx/sites-available/metin.daqu.eu /etc/nginx/sites-enabled/
sudo nginx -t && sudo systemctl reload nginx
sudo certbot --nginx -d metin.daqu.eu --redirect
```

`certbot --nginx` wymaga pakietu `python3-certbot-nginx`.

## Konto administratora

Otwórz https://metin.daqu.eu, a potem odczytaj na mini PC jednorazowy kod:

```sh
sudo cat storage/data/kod-administratora.txt
```

Hasło administratora musi mieć co najmniej 10 znaków. Zaraz po zalogowaniu włącz w zakładce Konto kod z aplikacji.

Gdy zgubisz telefon i kody zapasowe, wyłącz kod z terminala mini PC:

```sh
docker compose exec -u www-data metin php app/wylacz-kod.php TWOJ_LOGIN
```

## Poczta

Po uzupełnieniu pól `SMTP_...` w `.env` i poleceniu `docker compose up -d` strona:

- wysyła link do nowego hasła,
- tworzy nowe konto dopiero po kliknięciu linku z e-maila, więc nie zdradza, kto ma tu konto.

Zaraz potem załóż próbne konto. Jeśli wiadomość nie dochodzi, powód zobaczysz w `docker compose logs metin`.
Bez SMTP konta powstają od razu, a liczba prób jest ograniczona.

## Logowanie przez Google

1. Otwórz https://console.cloud.google.com, utwórz projekt i wejdź w „Google Auth Platform”.
2. Uzupełnij dane aplikacji (nazwa i e-mail), a jako odbiorców wybierz „External”.
3. W „Clients” utwórz klienta typu „Web application” z adresem powrotnym dokładnie `https://metin.daqu.eu/google.php`.
4. Wpisz identyfikator i sekret do `.env` (`GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`) i uruchom `docker compose up -d`.
5. W „Audience” opublikuj aplikację. W trybie testowym zalogują się tylko osoby dodane do listy testerów.

Istniejące konto połączysz z Google w zakładce Konto. Strona prosi Google tylko o adres e-mail.

## Metiny

Mapy, obszary i domyślne czasy są w `app/maps.php`. Długość odliczania i widoczność map zmienisz w panelu, w dziale Metiny.

## Aktualizacja

```sh
git pull && docker compose up -d --build
```

Raz w miesiącu pobierz też poprawki bezpieczeństwa PHP i Apache: `docker compose build --pull && docker compose up -d`.

Dane w folderze `storage` zostają. Nie ma go w repozytorium, tak samo jak pliku `.env`.

## Kopia zapasowa

```sh
docker compose stop && sudo tar czf metin-kopia.tar.gz storage .env && docker compose start
```

## Hosting bez Dockera

Wgraj pliki do katalogu z PHP 8.1+ i Apache. Blokady dostępu są w plikach `.htaccess`, a ustawienia w `config.php`.
