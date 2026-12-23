#!/bin/bash
# Cài 3 SSL nginx configs vào host Nginx (chạy SAU khi đã có SSL cert).
# Chạy: bash /var/www/gift/api/deploy/nginx/install-configs.sh

set -e

NGINX_DIR="$(cd "$(dirname "$0")" && pwd)"
AVAILABLE="/etc/nginx/sites-available"
ENABLED="/etc/nginx/sites-enabled"

CONFIGS=(
  "gift.danang.vn.conf"
  "api.gift.danang.vn.conf"
  "admin.gift.danang.vn.conf"
)

echo "[nginx] Gỡ HTTP-only config tạm (nếu còn)..."
rm -f "$ENABLED/gift-init-http.conf" "$AVAILABLE/gift-init-http.conf"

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
