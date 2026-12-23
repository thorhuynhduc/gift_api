#!/bin/bash
# Deploy toàn bộ (API + Frontend + Admin) trong 1 lệnh.
# Chạy trên VPS: bash /var/www/florist/api/deploy/scripts/deploy-all.sh
# Hoặc từ local:  ssh root@shophoadanang.com "/var/www/florist/api/deploy/scripts/deploy-all.sh"

set -e

SCRIPT_DIR="$(cd "$(dirname "$0")" && pwd)"

echo "==================== DEPLOY API ===================="
bash "$SCRIPT_DIR/deploy-api.sh"

echo "==================== BUILD FRONTEND (Nuxt SSR) ===================="
bash "$SCRIPT_DIR/build-fe-nuxt.sh"

echo "==================== BUILD ADMIN ===================="
bash "$SCRIPT_DIR/build-admin.sh"

echo ""
echo "✅ Deploy hoàn tất — https://shophoadanang.com | https://admin.shophoadanang.com"
