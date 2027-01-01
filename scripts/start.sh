#!/usr/bin/env bash
set -euo pipefail

ROOT="$(cd "$(dirname "$0")/.." && pwd)"

if ! grep -qE '[[:space:]]matriks\.loc([[:space:]]|$)' /etc/hosts; then
  echo "127.0.0.1 matriks.loc" | sudo tee -a /etc/hosts >/dev/null
fi

sudo mkdir -p /run/php
if ! pgrep -x php-fpm8.3 >/dev/null 2>&1 && ! pgrep -f 'php-fpm: master' >/dev/null 2>&1; then
  sudo php-fpm8.3 --daemonize
fi

if ! sudo mysqladmin ping --silent >/dev/null 2>&1; then
  sudo service mariadb start || true
  sleep 2
fi

if [[ ! -f "$ROOT/wordpress/wp-config.php" ]]; then
  "$ROOT/scripts/setup.sh"
fi

chmod -R a+rX "$ROOT/wordpress"
sudo chgrp -R www-data "$ROOT/wordpress/wp-content"
sudo chmod -R g+rwX "$ROOT/wordpress/wp-content"

sudo cp "$ROOT/config/nginx-matriks.conf" /etc/nginx/sites-available/matriks.loc
sudo ln -sfn /etc/nginx/sites-available/matriks.loc /etc/nginx/sites-enabled/matriks.loc
sudo rm -f /etc/nginx/sites-enabled/default
sudo nginx -t
if pgrep -x nginx >/dev/null 2>&1; then
  sudo nginx -s reload
else
  sudo nginx
fi

echo "Sajt radi na http://matriks.loc"
echo "Lokalno i na http://127.0.0.1"
