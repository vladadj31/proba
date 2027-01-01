#!/usr/bin/env bash
set -euo pipefail

ROOT="$(cd "$(dirname "$0")/.." && pwd)"
WP_DIR="$ROOT/wordpress"
LOCAL_DIR="$ROOT/.local"
SITE_URL="${SITE_URL:-http://matriks.loc}"
DB_NAME="${DB_NAME:-matrixprint}"
DB_USER="${DB_USER:-matrixprint}"

need() {
  command -v "$1" >/dev/null 2>&1 || {
    echo "Nedostaje alat: $1" >&2
    exit 1
  }
}

need php
need mysql
need curl
need unzip
need tar

mkdir -p "$LOCAL_DIR"
chmod 700 "$LOCAL_DIR"

if [[ ! -f "$LOCAL_DIR/db.env" ]]; then
  DB_PASSWORD="$(php -r 'echo bin2hex(random_bytes(12));')"
  ADMIN_PASSWORD="$(php -r 'echo bin2hex(random_bytes(9));')"
  cat > "$LOCAL_DIR/db.env" <<EOF
DB_NAME="$DB_NAME"
DB_USER="$DB_USER"
DB_PASSWORD="$DB_PASSWORD"
ADMIN_USER="admin"
ADMIN_PASSWORD="$ADMIN_PASSWORD"
ADMIN_EMAIL="admin@matriks.loc"
SITE_URL="$SITE_URL"
EOF
  chmod 600 "$LOCAL_DIR/db.env"
fi

# shellcheck disable=SC1091
source "$LOCAL_DIR/db.env"

if [[ ! -x "$LOCAL_DIR/wp-cli.phar" ]]; then
  echo "Preuzimanje WP-CLI..."
  curl -fsSL -o "$LOCAL_DIR/wp-cli.phar" https://raw.githubusercontent.com/wp-cli/builds/gh-pages/phar/wp-cli.phar
  chmod +x "$LOCAL_DIR/wp-cli.phar"
fi

wpcli() {
  php "$LOCAL_DIR/wp-cli.phar" --path="$WP_DIR" "$@"
}

echo "Priprema baze..."
sudo mysql <<SQL
CREATE DATABASE IF NOT EXISTS \`$DB_NAME\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS '$DB_USER'@'localhost' IDENTIFIED BY '$DB_PASSWORD';
CREATE USER IF NOT EXISTS '$DB_USER'@'127.0.0.1' IDENTIFIED BY '$DB_PASSWORD';
ALTER USER '$DB_USER'@'localhost' IDENTIFIED BY '$DB_PASSWORD';
ALTER USER '$DB_USER'@'127.0.0.1' IDENTIFIED BY '$DB_PASSWORD';
GRANT ALL PRIVILEGES ON \`$DB_NAME\`.* TO '$DB_USER'@'localhost';
GRANT ALL PRIVILEGES ON \`$DB_NAME\`.* TO '$DB_USER'@'127.0.0.1';
FLUSH PRIVILEGES;
SQL

if [[ ! -f "$WP_DIR/wp-settings.php" ]]; then
  echo "Preuzimanje WordPress-a na srpskom..."
  TMP="$(mktemp -d)"
  curl -fsSL -o "$TMP/wordpress.zip" https://sr.wordpress.org/latest-sr_RS.zip
  unzip -q "$TMP/wordpress.zip" -d "$TMP"
  rm -rf "$WP_DIR"
  mv "$TMP/wordpress" "$WP_DIR"
  rm -rf "$TMP"
fi

echo "Upis wp-config.php..."
php -r '
$root = $argv[1];
$env = parse_ini_file($root."/.local/db.env", false, INI_SCANNER_RAW);
if ($env === false) { fwrite(STDERR, "Ne mogu da procitam .local/db.env\n"); exit(1); }
$keys = [];
foreach (["AUTH_KEY","SECURE_AUTH_KEY","LOGGED_IN_KEY","NONCE_KEY","AUTH_SALT","SECURE_AUTH_SALT","LOGGED_IN_SALT","NONCE_SALT"] as $k) {
  $keys[$k] = bin2hex(random_bytes(32));
}
$sample = file_get_contents($root."/config/wp-config.sample.php");
$sample = str_replace("matrixprint", $env["DB_NAME"], $sample);
$sample = preg_replace("/define\\(\\x27DB_USER\\x27,\\s*\\x27[^\\x27]*\\x27\\);/", "define(\x27DB_USER\x27, \x27".$env["DB_USER"]."\x27);", $sample);
$sample = preg_replace("/define\\(\\x27DB_PASSWORD\\x27,\\s*\\x27[^\\x27]*\\x27\\);/", "define(\x27DB_PASSWORD\x27, \x27".$env["DB_PASSWORD"]."\x27);", $sample);
foreach ($keys as $k => $v) {
  $sample = preg_replace("/define\\(\\x27".$k."\\x27,\\s*\\x27[^\\x27]*\\x27\\);/", "define(\x27".$k."\x27, \x27".$v."\x27);", $sample);
}
$sample = preg_replace("/define\\(\\x27WP_HOME\\x27,\\s*\\x27[^\\x27]*\\x27\\);/", "define(\x27WP_HOME\x27, \x27".$env["SITE_URL"]."\x27);", $sample);
$sample = preg_replace("/define\\(\\x27WP_SITEURL\\x27,\\s*\\x27[^\\x27]*\\x27\\);/", "define(\x27WP_SITEURL\x27, \x27".$env["SITE_URL"]."\x27);", $sample);
file_put_contents($root."/wordpress/wp-config.php", $sample);
' "$ROOT"

if ! wpcli core is-installed >/dev/null 2>&1; then
  echo "Instalacija WordPress-a..."
  wpcli core install \
    --url="$SITE_URL" \
    --title="MATRIX PRINT DOO" \
    --admin_user="$ADMIN_USER" \
    --admin_password="$ADMIN_PASSWORD" \
    --admin_email="$ADMIN_EMAIL" \
    --skip-email \
    --locale=sr_RS
fi

wpcli language core install sr_RS --activate || true
wpcli option update WPLANG sr_RS
wpcli rewrite structure '/%postname%/' --hard

echo "WooCommerce i Storefront..."
mkdir -p "$WP_DIR/wp-content/mu-plugins" "$WP_DIR/wp-content/plugins/srlatin" "$LOCAL_DIR/packages"
curl -fsSL -o "$LOCAL_DIR/packages/woocommerce.zip" https://downloads.wordpress.org/plugin/woocommerce.latest-stable.zip
curl -fsSL -o "$LOCAL_DIR/packages/storefront.zip" https://downloads.wordpress.org/theme/storefront.latest-stable.zip
cp "$ROOT/content/mu-plugins/matrixprint-http.php" "$WP_DIR/wp-content/mu-plugins/matrixprint-http.php"
cp "$ROOT/content/plugins/srlatin/srlatin.php" "$WP_DIR/wp-content/plugins/srlatin/srlatin.php"
wpcli plugin install "$LOCAL_DIR/packages/woocommerce.zip" --activate --force
wpcli language plugin install woocommerce sr_RS || true
wpcli plugin activate srlatin
wpcli plugin deactivate akismet hello || true
wpcli theme install "$LOCAL_DIR/packages/storefront.zip" --force
wpcli theme activate storefront
wpcli language theme install storefront sr_RS || true

# Remove default sample content.
wpcli post delete 1 --force >/dev/null 2>&1 || true
wpcli post delete 2 --force >/dev/null 2>&1 || true
wpcli post delete 3 --force >/dev/null 2>&1 || true

echo "Uvoz stranica i proizvoda..."
wpcli eval-file "$ROOT/scripts/import-site.php"

chmod -R a+rX "$WP_DIR"
sudo chgrp -R www-data "$WP_DIR/wp-content" || true
sudo chmod -R g+rwX "$WP_DIR/wp-content" || true

echo
echo "Sajt je spreman: $SITE_URL"
echo "Admin: $SITE_URL/wp-admin/"
echo "Korisnik: $ADMIN_USER"
echo "Lozinka je sačuvana u .local/db.env (nije u git-u)."
