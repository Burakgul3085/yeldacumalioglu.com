#!/usr/bin/env bash
# Canlı güncelleme: GitHub'daki main dalını sunucuya alır.
# Kullanım (sunucuda):  sudo -u deploy bash /var/www/yeldacumalioglu/deploy/deploy.sh
set -euo pipefail

APP_DIR="${APP_DIR:-/var/www/yeldacumalioglu}"
BRANCH="${BRANCH:-main}"
PHP="${PHP:-php8.4}"

cd "$APP_DIR"

echo "▸ Bakım modu"
$PHP artisan down --render="errors::503" --retry=30 || true
trap '$PHP artisan up' EXIT

echo "▸ Kod güncelleniyor ($BRANCH)"
git fetch --prune origin
git reset --hard "origin/$BRANCH"

echo "▸ Composer"
composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader

echo "▸ Ön yüz derlemesi"
npm ci --no-audit --no-fund
npm run build

echo "▸ Veritabanı"
$PHP artisan migrate --force

echo "▸ Önbellekler"
$PHP artisan storage:link 2>/dev/null || true
$PHP artisan optimize:clear
$PHP artisan optimize
$PHP artisan filament:optimize
$PHP artisan queue:restart

echo "▸ PHP-FPM yeniden yükleniyor"
sudo systemctl reload "${PHP}-fpm"

echo "✓ Yayında: $(git log -1 --format='%h %s')"
