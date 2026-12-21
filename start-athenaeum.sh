#!/usr/bin/env bash
# Portable launcher for macOS and Linux (local evaluation or single-desk archive)
set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
cd "$SCRIPT_DIR"

PORT="${1:-8001}"
HOST="${ATHENAEUM_HOST:-127.0.0.1}"

mkdir -p data archive-map public/uploads

# Prefer FrankenPHP if installed (multi-threaded embedded PHP + Caddy)
if command -v frankenphp >/dev/null 2>&1; then
    echo "Starting Athenaeum with FrankenPHP at http://${HOST}:${PORT}"
    exec frankenphp php-server --listen "${HOST}:${PORT}" --root "${SCRIPT_DIR}/public"
fi

# Fallback to PHP's built-in web server
if ! command -v php >/dev/null 2>&1; then
    echo "Error: PHP 8.2+ is required (or install FrankenPHP: https://frankenphp.dev)."
    echo "  macOS:  brew install php"
    echo "  Ubuntu: sudo apt install php8.2-cli php8.2-sqlite3 php8.2-mbstring php8.2-xml"
    exit 1
fi

if ! php -r 'exit(extension_loaded("pdo_sqlite") ? 0 : 1);'; then
    echo "Error: PHP extension 'pdo_sqlite' is not enabled."
    exit 1
fi

echo "============================================================"
echo " Athenaeum Archive Research Portal (Local Portable Server)"
echo " URL: http://${HOST}:${PORT}"
echo " Note: PHP built-in server is single-threaded (best for 1-2"
echo " local users). Use Docker, FrankenPHP, or Nginx/Apache for"
echo " multi-staff production reading rooms."
echo " Press Ctrl+C to stop."
echo "============================================================"

exec php -S "${HOST}:${PORT}" -t public public/router.php
