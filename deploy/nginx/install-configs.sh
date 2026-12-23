#!/bin/bash
# Cài 3 SSL nginx configs vào host Nginx (chạy SAU khi đã có SSL cert).
# Chạy: bash /var/www/florist/api/deploy/nginx/install-configs.sh

set -e

NGINX_DIR="$(cd "$(dirname "$0")" && pwd)"
AVAILABLE="/etc/nginx/sites-available"
ENABLED="/etc/nginx/sites-enabled"

CONFIGS=(
  "shophoadanang.com.conf"
  "api.shophoadanang.com.conf"
  "admin.shophoadanang.com.conf"
)

echo "[nginx] Gỡ HTTP-only config tạm (nếu còn)..."
rm -f "$ENABLED/init-http.conf" "$AVAILABLE/init-http.conf"

for conf in "${CONFIGS[@]}"; do
  echo "[nginx] Cài $conf..."
  cp "$NGINX_DIR/$conf" "$AVAILABLE/$conf"
  ln -sf "$AVAILABLE/$conf" "$ENABLED/$conf"
done

echo "[nginx] Test cấu hình..."
nginx -t

echo "[nginx] Reload..."
systemctl reload nginx

echo "[nginx] Xong! Đã cài: ${CONFIGS[*]}"
