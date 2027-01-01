# MATRIX PRINT DOO — WordPress / WooCommerce

Lokalna WooCommerce prodavnica za **MATRIX PRINT DOO**.

U briefu je firma jednom napisana kao „MATHIX PRINT doo“. Na sajtu je korišćen naziv projekta: **MATRIX PRINT DOO**.

Klijentska tema još nije dostavljena. Postavljena je Storefront tema da bi se kasnije mogla zameniti.

Jezik sajta je srpski. Zvanični WordPress prevod je na ćirilici, pa je uključen dodatak „Srpski prevod na latinici“ sa sr.wordpress.org da interfejs bude na latinici, kao i brief.

Početnih 10 proizvoda preuzeto je iz javnog kataloga dobavljača [smesko.rs](https://smesko.rs). Telefon, adresa, PIB i e-mail firme nisu uneti jer nisu navedeni.

## Preduslovi

- PHP 8.1+ sa ekstenzijama: mysqli, curl, gd, zip, xml, mbstring, intl
- MariaDB ili MySQL
- nginx
- `curl`, `unzip`

Na Ubuntu 24.04:

```bash
sudo apt-get update
sudo apt-get install -y php-cli php-fpm php-mysql php-xml php-mbstring php-curl php-gd php-zip php-intl mariadb-server nginx unzip curl
```

## Pokretanje

```bash
./scripts/setup.sh
./scripts/start.sh
```

Zatim otvorite [http://matriks.loc](http://matriks.loc).

Skripta `start.sh` dodaje `matriks.loc` u `/etc/hosts` ako već nije upisan.

Admin nalog se pravi pri prvom `setup.sh`. Korisničko ime i lozinka su u `.local/db.env`. Taj fajl i `wordpress/wp-config.php` se ne commit-uju.

## Šta je u repou

- `scripts/setup.sh` — preuzima WordPress (sr_RS), WooCommerce i Storefront, pravi bazu i uvozi sadržaj
- `scripts/start.sh` — pokreće PHP, bazu i nginx
- `scripts/import-site.php` — stranice, meni i proizvodi
- `data/products.json` — 10 proizvoda sa smesko.rs
- `data/images/` — javne fotografije tih proizvoda
- `config/wp-config.sample.php` — uzorak konfiguracije bez tajni
- `config/nginx-matriks.conf` — nginx vhost za `matriks.loc`
- `content/mu-plugins/matrixprint-http.php` — dozvola HTTP zahteva ka wordpress.org u okruženjima gde DNS koristi 198.18.0.0/15
- `content/plugins/srlatin/` — zvanični dodatak za srpski na latinici

WordPress jezgro se ne čuva u git-u; skida se pri podešavanju.

## Stranice

- Početna
- Prodavnica
- O nama
- Kontakt

## Napomena o nazivu

Ako firma treba da se zove MATHIX PRINT doo, to treba potvrditi pre izmene naziva sajta.
