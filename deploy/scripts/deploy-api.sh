#!/bin/bash
# Deploy Laravel API trên server (chạy trong Docker container all-in-one)
# Chạy: bash /var/www/florist/api/deploy/scripts/deploy-api.sh

set -e

REPO_DIR="/var/www/florist"
DOCKER_DIR="$REPO_DIR/api/docker"
API_IN_CONTAINER="/var/www/html/api"

echo "[api] Pull code mới nhất..."
cd "$REPO_DIR"
git pull origin main

# Chạy lệnh trong service 'app' của docker compose (project=florist → container florist-app-1)
dc() { (cd "$DOCKER_DIR" && docker compose exec -T app bash -c "cd $API_IN_CONTAINER && $1"); }

echo "[api] Cài Composer dependencies..."
dc "composer install --no-dev --optimize-autoloader --no-interaction"

echo "[api] Chạy migration..."
dc "php artisan migrate --force"

echo "[api] Clear cache lại config/route/view (production)..."
dc "php artisan optimize:clear"

echo "[api] Cache lại config/route/view (production)..."
dc "php artisan optimize"

echo "[api] Restart queue workers (graceful — supervisor tự khởi động lại với code mới)..."
dc "php artisan queue:restart"

echo "[api] Xong!"
