#!/usr/bin/env bash
set -euo pipefail

# ==============================================================================
# Royall Coffe (Laravel + Reverb + Echo) - Ubuntu Auto-Deploy Script
# Jalankan di VPS Ubuntu (22.04 / 24.04) sebagai root: sudo bash deploy-ubuntu.sh
# ==============================================================================

if [[ $EUID -ne 0 ]]; then
  echo "❌ Jalankan script ini sebagai root / sudo: sudo bash deploy-ubuntu.sh"
  exit 1
fi

APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"

echo "=========================================="
echo "  Royall Coffe - Ubuntu Auto Deploy"
echo "  Folder project: $APP_DIR"
echo "=========================================="

read -rp "Masukkan Domain atau IP Server (contoh: cafe.domain.com atau 123.45.67.89): " SERVER_HOST
read -rp "Gunakan HTTPS/SSL dengan Certbot? (y/n) [n]: " USE_SSL
USE_SSL="${USE_SSL:-n}"

read -rp "Pilih Database: (1) SQLite [default] atau (2) MySQL [1/2]: " DB_CHOICE
DB_CHOICE="${DB_CHOICE:-1}"

DB_NAME="royall_coffe"
DB_USER="royall_user"
DB_PASS=""
if [[ "$DB_CHOICE" == "2" ]]; then
  read -rp "Masukkan password baru untuk user MySQL ($DB_USER): " DB_PASS
fi

if [[ "$USE_SSL" =~ ^[Yy]$ ]]; then
  SCHEME="https"
  REVERB_PUBLIC_PORT="443"
else
  SCHEME="http"
  REVERB_PUBLIC_PORT="80"
fi

echo ""
echo ">>> [1/7] Update apt & install Nginx, Supervisor, Git, Curl..."
apt-get update -y
apt-get install -y software-properties-common curl git unzip nginx supervisor

echo ">>> [2/7] Install PHP & Ekstensi Laravel..."
if ! command -v php >/dev/null 2>&1; then
  add-apt-repository -y ppa:ondrej/php
  apt-get update -y
fi
PHP_VER=$(php -r 'echo PHP_MAJOR_VERSION.".".PHP_MINOR_VERSION;' 2>/dev/null || echo "8.3")
apt-get install -y "php${PHP_VER}-fpm" "php${PHP_VER}-cli" "php${PHP_VER}-common" \
  "php${PHP_VER}-sqlite3" "php${PHP_VER}-mysql" "php${PHP_VER}-mbstring" \
  "php${PHP_VER}-xml" "php${PHP_VER}-curl" "php${PHP_VER}-zip" "php${PHP_VER}-bcmath" \
  "php${PHP_VER}-intl" "php${PHP_VER}-gd"

echo ">>> [3/7] Install Composer & Node.js (jika belum ada)..."
if ! command -v composer >/dev/null 2>&1; then
  curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer
fi
if ! command -v node >/dev/null 2>&1; then
  curl -fsSL https://deb.nodesource.com/setup_22.x | bash -
  apt-get install -y nodejs
fi

echo ">>> [4/7] Setup Database..."
if [[ "$DB_CHOICE" == "2" ]]; then
  apt-get install -y mysql-server
  systemctl enable --now mysql
  DB_PASS_ESC=${DB_PASS//\'/\'\'}
  mysql <<SQL
CREATE DATABASE IF NOT EXISTS \`${DB_NAME}\`;
CREATE USER IF NOT EXISTS '${DB_USER}'@'localhost' IDENTIFIED BY '${DB_PASS_ESC}';
GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, INDEX, REFERENCES ON \`${DB_NAME}\`.* TO '${DB_USER}'@'localhost';
FLUSH PRIVILEGES;
SQL
fi

echo ">>> [5/7] Setup .env, Composer, Build Vite & Migrasi..."
cd "$APP_DIR"
if [[ ! -f .env ]]; then
  cp .env.example .env
fi

set_env() {
  local key="$1"
  local val="$2"
  if grep -q "^${key}=" .env; then
    sed -i "s|^${key}=.*|${key}=${val}|" .env
  else
    echo "${key}=${val}" >> .env
  fi
}

REVERB_ID=$((100000 + RANDOM % 900000))
REVERB_KEY=$(openssl rand -hex 10)
REVERB_SECRET=$(openssl rand -hex 10)

set_env "APP_ENV" "production"
set_env "APP_DEBUG" "false"
set_env "APP_URL" "${SCHEME}://${SERVER_HOST}"
set_env "SESSION_ENCRYPT" "true"
if [[ "$USE_SSL" =~ ^[Yy]$ ]]; then
  set_env "SESSION_SECURE_COOKIE" "true"
fi

if [[ "$DB_CHOICE" == "2" ]]; then
  set_env "DB_CONNECTION" "mysql"
  set_env "DB_HOST" "127.0.0.1"
  set_env "DB_PORT" "3306"
  set_env "DB_DATABASE" "${DB_NAME}"
  set_env "DB_USERNAME" "${DB_USER}"
  set_env "DB_PASSWORD" "\"${DB_PASS}\""
else
  set_env "DB_CONNECTION" "sqlite"
  mkdir -p database
  touch database/database.sqlite
fi

set_env "BROADCAST_CONNECTION" "reverb"
set_env "REVERB_APP_ID" "${REVERB_ID}"
set_env "REVERB_APP_KEY" "${REVERB_KEY}"
set_env "REVERB_APP_SECRET" "${REVERB_SECRET}"
set_env "REVERB_HOST" "\"${SERVER_HOST}\""
set_env "REVERB_PORT" "${REVERB_PUBLIC_PORT}"
set_env "REVERB_SCHEME" "${SCHEME}"

set_env "VITE_REVERB_APP_KEY" "\"\${REVERB_APP_KEY}\""
set_env "VITE_REVERB_HOST" "\"\${REVERB_HOST}\""
set_env "VITE_REVERB_PORT" "\"\${REVERB_PORT}\""
set_env "VITE_REVERB_SCHEME" "\"\${REVERB_SCHEME}\""

export COMPOSER_ALLOW_SUPERUSER=1
composer install --no-dev --optimize-autoloader --no-interaction
npm install
npm run build

php artisan key:generate --force
php artisan storage:link || true
php artisan migrate --seed --force
php artisan optimize

chown -R www-data:www-data "$APP_DIR/storage" "$APP_DIR/bootstrap/cache" "$APP_DIR/database"
chmod -R 775 "$APP_DIR/storage" "$APP_DIR/bootstrap/cache" "$APP_DIR/database"

echo ">>> [6/7] Konfigurasi Nginx (+ WebSocket Proxy /app untuk Reverb)..."
PHP_FPM_SOCK="/run/php/php${PHP_VER}-fpm.sock"
cat > /etc/nginx/sites-available/royall-coffe <<EOF
server {
    listen 80;
    server_name ${SERVER_HOST};
    root ${APP_DIR}/public;

    add_header X-Frame-Options "SAMEORIGIN";
    add_header X-Content-Type-Options "nosniff";
    server_tokens off;

    index index.php;
    charset utf-8;

    location / {
        try_files \$uri \$uri/ /index.php?\$query_string;
    }

    location /app {
        proxy_pass http://127.0.0.1:8080;
        proxy_http_version 1.1;
        proxy_set_header Upgrade \$http_upgrade;
        proxy_set_header Connection "upgrade";
        proxy_set_header Host \$host;
        proxy_set_header X-Forwarded-For \$proxy_add_x_forwarded_for;
        proxy_read_timeout 60s;
    }

    location ~ \.php$ {
        fastcgi_pass unix:${PHP_FPM_SOCK};
        fastcgi_param SCRIPT_FILENAME \$realpath_root\$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
EOF

ln -sf /etc/nginx/sites-available/royall-coffe /etc/nginx/sites-enabled/royall-coffe
rm -f /etc/nginx/sites-enabled/default
nginx -t
systemctl reload nginx

echo ">>> [7/7] Konfigurasi Supervisor untuk Laravel Reverb..."
cat > /etc/supervisor/conf.d/royall-reverb.conf <<EOF
[program:royall-reverb]
command=php ${APP_DIR}/artisan reverb:start --host=127.0.0.1 --port=8080
autostart=true
autorestart=true
user=www-data
redirect_stderr=true
stdout_logfile=${APP_DIR}/storage/logs/reverb.log
EOF

supervisorctl reread
supervisorctl update
supervisorctl restart royall-reverb || supervisorctl start royall-reverb

if [[ "$USE_SSL" =~ ^[Yy]$ ]]; then
  echo ">>> Memasang SSL Gratis via Certbot..."
  apt-get install -y certbot python3-certbot-nginx
  certbot --nginx -d "${SERVER_HOST}" --non-interactive --agree-tos --register-unsafely-without-email || true
fi

echo ""
echo "=========================================="
echo "  DEPLOY SELESAI!"
echo "  URL: ${SCHEME}://${SERVER_HOST}"
echo "  Login Demo: owner@coffeeshop.com / password123"
echo "=========================================="
