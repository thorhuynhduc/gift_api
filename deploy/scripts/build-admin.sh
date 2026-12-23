#!/bin/bash
# Build Admin Panel trên server — KHÔNG gián đoạn khi deploy
# Chạy: bash /var/www/florist/api/deploy/scripts/build-admin.sh
#
# Nginx serve /var/www/florist/admin/dist. Trước đây `vite build` xoá dist rồi
# mới ghi lại → admin trắng/lỗi khoảng 1 phút mỗi lần deploy. Giờ:
#   1. Build ra admin/releases/<thời điểm>/ — trong lúc đó dist vẫn là bản cũ.
#   2. Build lỗi / thiếu index.html → dừng, dist giữ nguyên bản cũ.
#   3. Chép file JS/CSS của bản trước (chỉ file < 7 ngày) sang bản mới: tab admin
#      đang mở dở vẫn tải được các trang lazy-load của bản cũ (không 404).
#   4. dist là SYMLINK → đổi sang bản mới bằng `mv -T` (rename nguyên tử).
#   5. Giữ KEEP_RELEASES bản gần nhất để quay lại nhanh nếu cần:
#        ln -sfn releases/<bản cũ> dist.tmp && mv -Tf dist.tmp dist

set -euo pipefail

REPO_DIR="/var/www/florist"
ADMIN_DIR="$REPO_DIR/admin"
RELEASES="$ADMIN_DIR/releases"
KEEP_RELEASES=3
KEEP_OLD_ASSET_DAYS=7

echo "[admin] Pull code mới nhất..."
cd "$ADMIN_DIR"
git pull origin main

echo "[admin] Cài dependencies..."
npm ci

NEW="$RELEASES/$(date +%Y%m%d-%H%M%S)"
mkdir -p "$RELEASES"

echo "[admin] Build production vào $NEW (bản đang chạy chưa bị đụng)..."
npm run build -- --outDir "$NEW" --emptyOutDir

if [ ! -s "$NEW/index.html" ]; then
    echo "[admin] LỖI: build không có index.html — giữ nguyên bản đang chạy" >&2
    rm -rf "$NEW"
    exit 1
fi

# Bản đang chạy (dist có thể là thư mục thật ở lần đầu, hoặc symlink)
if [ -d "$ADMIN_DIR/dist/assets" ]; then
    echo "[admin] Giữ lại JS/CSS của bản trước cho tab đang mở dở..."
    # -n: không ghi đè file của bản mới · -p: giữ mtime để file cũ tự hết hạn sau N ngày
    find -L "$ADMIN_DIR/dist/assets" -maxdepth 1 -type f -mtime "-$KEEP_OLD_ASSET_DAYS" \
        -exec cp -np {} "$NEW/assets/" \;
fi

# Lần đầu: dist là thư mục thật → chuyển vào releases rồi mới đổi sang symlink.
# Chỉ lần này có một khoảnh khắc (vài mili giây) giữa hai lệnh mv.
if [ -d "$ADMIN_DIR/dist" ] && [ ! -L "$ADMIN_DIR/dist" ]; then
    echo "[admin] Lần đầu: chuyển dist (thư mục thật) vào releases/"
    mv "$ADMIN_DIR/dist" "$RELEASES/initial-$(date +%Y%m%d-%H%M%S)"
fi

echo "[admin] Chuyển dist sang bản mới (đổi symlink nguyên tử)..."
ln -sfn "$NEW" "$ADMIN_DIR/dist.tmp"
mv -Tf "$ADMIN_DIR/dist.tmp" "$ADMIN_DIR/dist"

# Dọn bản cũ, giữ KEEP_RELEASES bản mới nhất (bản đang chạy luôn là mới nhất)
CURRENT="$(readlink -f "$ADMIN_DIR/dist")"
ls -1dt "$RELEASES"/*/ 2>/dev/null | tail -n "+$((KEEP_RELEASES + 1))" | while read -r cu; do
    [ "$(readlink -f "$cu")" = "$CURRENT" ] && continue
    rm -rf "$cu"
done

echo "[admin] Xong! dist → $(readlink "$ADMIN_DIR/dist")"
