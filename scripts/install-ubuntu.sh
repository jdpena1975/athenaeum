#!/usr/bin/env bash
# Ubuntu / Debian installer for Athenaeum (Nginx + PHP-FPM + SQLite)
# Usage: sudo bash scripts/install-ubuntu.sh your-domain.org
set -euo pipefail

if [[ "${EUID}" -ne 0 ]]; then
    echo "Please run as root: sudo bash scripts/install-ubuntu.sh <domain>"
    exit 1
fi

DOMAIN="${1:-_}"
APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"

echo "Installing Nginx, PHP-FPM, and required extensions..."
apt-get update -qq
apt-get install -y nginx php-fpm php-sqlite3 php-mbstring php-xml sqlite3

# Detect installed PHP-FPM socket
PHP_SOCK="$(ls /run/php/php*-fpm.sock 2>/dev/null | sort -V | tail -n 1 || true)"
if [[ -z "$PHP_SOCK" ]]; then
    PHP_VER="$(php -r 'echo PHP_MAJOR_VERSION.".".PHP_MINOR_VERSION;')"
    systemctl enable --now "php${PHP_VER}-fpm"
    PHP_SOCK="/run/php/php${PHP_VER}-fpm.sock"
fi

echo "Configuring writable directories in ${APP_DIR}..."
mkdir -p "${APP_DIR}/data" "${APP_DIR}/archive-map" "${APP_DIR}/public/uploads"
chown -R www-data:www-data "${APP_DIR}/data" "${APP_DIR}/archive-map" "${APP_DIR}/public/uploads"
chmod -R 775 "${APP_DIR}/data" "${APP_DIR}/archive-map" "${APP_DIR}/public/uploads"

NGINX_CONF="/etc/nginx/sites-available/athenaeum"
cat > "$NGINX_CONF" <<EOF
server {
    listen 80;
    server_name ${DOMAIN};
    root ${APP_DIR}/public;
    index index.php;

    client_max_body_size 15M;

    location ~ /\. {
        deny all;
    }

    location / {
        try_files \$uri \$uri/ /index.php?\$query_string;
    }

    location ~ \.php\$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:${PHP_SOCK};
    }
}
EOF

ln -sf "$NGINX_CONF" /etc/nginx/sites-enabled/athenaeum
nginx -t
systemctl reload nginx

echo ""
echo "Athenaeum installed successfully!"
echo "  App directory : ${APP_DIR}"
echo "  PHP-FPM socket: ${PHP_SOCK}"
echo "  Nginx config  : ${NGINX_CONF}"
echo "  Next step     : Open http://${DOMAIN} to run the /install and /setup wizard."
echo "  Enable HTTPS  : sudo apt install -y certbot python3-certbot-nginx && sudo certbot --nginx -d ${DOMAIN}"
