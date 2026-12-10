#!/usr/bin/env bash
# Rilis versi baru di VPS:  cd /var/www/tripsummit && sudo -u www-data bash deploy/deploy.sh
set -euo pipefail

cd "$(dirname "$0")/.."

php artisan down --render="errors::503" --retry=30 || true

git pull --ff-only
composer install --no-dev --optimize-autoloader --no-interaction --no-progress
php artisan migrate --force

php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache

# Worker antrean memuat ulang kode baru
php artisan queue:restart

php artisan up
echo "Deploy selesai: $(git log -1 --format='%h %s')"
