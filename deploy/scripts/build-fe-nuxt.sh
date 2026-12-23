#!/bin/bash
# Build Frontend Nuxt SSR (fe/) trên server + restart service.
# Chạy: bash /var/www/florist/api/deploy/scripts/build-fe-nuxt.sh

set -e

REPO_DIR="/var/www/florist"
FE_DIR="$REPO_DIR/fe"
SERVICE="florist-nuxt"

echo "[fe-nuxt] Pull code mới nhất..."
cd "$FE_DIR"
git pull origin main

echo "[fe-nuxt] Cài dependencies..."
cd "$FE_DIR"
npm ci

echo "[fe-nuxt] Build production (.output/)..."
npm run build

echo "[fe-nuxt] Restart service $SERVICE..."
systemctl restart "$SERVICE"
sleep 2
systemctl --no-pager --lines=0 status "$SERVICE" || true

# Smoke test: trang chủ phải trả 200
echo "[fe-nuxt] Kiểm tra http://127.0.0.1:3100/ ..."
code=$(curl -s -o /dev/null -w "%{http_code}" --max-time 10 http://127.0.0.1:3100/ || echo "000")
if [ "$code" = "200" ]; then
  echo "[fe-nuxt] OK (HTTP $code)."
else
  echo "[fe-nuxt] CẢNH BÁO: HTTP $code — xem log: journalctl -u $SERVICE -n 50"
  exit 1
fi

echo "[fe-nuxt] Xong! SSR chạy tại http://127.0.0.1:3100 (Nginx proxy → https://shophoadanang.com)"
