#!/usr/bin/env bash
# Update FinTrack on a server. Run from the project folder: bash scripts/deploy.sh
# If any step fails the site stays in maintenance mode; fix it, then run `php artisan up`.
set -euo pipefail

php artisan down --retry=15 || true

git pull --ff-only
composer install --no-dev --optimize-autoloader --no-interaction

# Servers without Node.js: upload public/build from your computer before running this.
if command -v npm >/dev/null 2>&1; then
    npm ci --no-audit --no-fund
    npm run build
fi

php artisan migrate --force
php artisan optimize

php artisan up
echo "FinTrack updated."
