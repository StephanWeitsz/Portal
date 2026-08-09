#!/usr/bin/env bash

set -euo pipefail

APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
HOST="${HOST:-127.0.0.1}"
PORT="${PORT:-8000}"
RUN_BUILD="${RUN_BUILD:-1}"

cd "$APP_DIR"

echo "Checking MariaDB..."
if ! systemctl is-active --quiet mariadb; then
    echo "Starting MariaDB..."
    sudo systemctl start mariadb
fi

sudo systemctl status mariadb --no-pager

if [[ "$RUN_BUILD" == "1" ]]; then
    echo "Building Database assets..."
    php artisan migrate:refresh --seed
    php artisan properties:import ./storage/app/private/properties.csv --fresh
    php artisan households:import ./storage/app/private/households.csv --fresh
fi

if [[ "$RUN_BUILD" == "1" ]]; then
    echo "Building frontend assets..."
    npm run build
fi

echo "Clearing Laravel caches..."
php artisan optimizer:clear

echo "Starting Laravel server at http://${HOST}:${PORT}"
php artisan serve --host="$HOST" --port="$PORT"
