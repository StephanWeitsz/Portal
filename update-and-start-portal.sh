#!/usr/bin/env bash

set -euo pipefail

APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"

cd "$APP_DIR"

echo "Pulling latest code..."
git pull --ff-only

if [[ -f composer.json ]]; then
    echo "Installing PHP dependencies..."
    composer install
fi

if [[ -f package.json ]]; then
    echo "Installing Node dependencies..."
    npm install
fi

exec bash "$APP_DIR/start-portal.sh"
