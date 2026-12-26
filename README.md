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

## Aktualizacja

```sh
git pull && docker compose up -d --build
```

Dane w folderze `storage` zostają. Nie ma go w repozytorium, tak samo jak pliku `.env`.

## Kopia zapasowa

```sh
docker compose stop && sudo tar czf metin-kopia.tar.gz storage .env && docker compose start
```

## Hosting bez Dockera

Wgraj pliki do katalogu z PHP 8.1+ i Apache. Blokady dostępu są w plikach `.htaccess`, a ustawienia w `config.php`.
