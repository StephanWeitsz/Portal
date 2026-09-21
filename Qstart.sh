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

echo "Clearing Laravel caches..."
php artisan optimize:clear

echo "Starting queue worker..."
php artisan queue:work --queue=imports,reconciliation,default --tries=1 --timeout=0 & QUEUE_PID=$!

echo "Starting Laravel server at http://${HOST}:${PORT}"
php artisan serve --host="$HOST" --port="$PORT"

kill "$QUEUE_PID"