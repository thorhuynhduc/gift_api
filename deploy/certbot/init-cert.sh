#!/bin/bash
# Cấp SSL lần đầu — chạy 1 lần duy nhất khi setup server
# Điều kiện: Nginx đang chạy với HTTP-only config (deploy/nginx/init-http.conf)

set -e

SCRIPT_DIR="$(cd "$(dirname "$0")" && pwd)"

echo "[certbot] Tạo webroot directory..."
mkdir -p /var/www/certbot

echo "[certbot] Cấp SSL cho tất cả domains..."
docker compose -f "$SCRIPT_DIR/docker-compose.yml" run --rm certbot certonly \
  --webroot \
  --webroot-path /var/www/certbot \
  -d shophoadanang.com \
  -d www.shophoadanang.com \
  -d api.shophoadanang.com \
  -d admin.shophoadanang.com \
  --email thorhuynhduc@gmail.com \
  --agree-tos \
  --non-interactive

echo "[certbot] SSL đã cấp thành công!"
echo ""
echo "Bước tiếp theo:"
echo "  1. Xoá HTTP-only nginx config:"
echo "       rm /etc/nginx/sites-enabled/init-http.conf"
echo "  2. Cài các SSL nginx configs:"
echo "       bash $(dirname "$SCRIPT_DIR")/nginx/install-configs.sh"
echo "  3. Reload nginx:"
echo "       systemctl reload nginx"
