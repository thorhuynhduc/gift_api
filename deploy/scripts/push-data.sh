#!/bin/bash
# Đẩy dữ liệu từ máy LOCAL lên VPS: DB (container gif_sql) + ảnh upload (api/storage/app).
# Chạy trên máy local:  bash api/deploy/scripts/push-data.sh
#
# GHI ĐÈ toàn bộ DB `gif` trên server bằng DB local — chỉ dùng cho lần đưa dữ liệu đầu tiên
# hoặc khi cố ý đồng bộ lại. Chỉ đụng DB `gif` + thư mục /var/www/gift, không đụng dự án khác.
# Cần: container gif_sql local đang chạy, `ssh server` vào được, container gif-mysql trên server (gif_sql) đã Up.

set -euo pipefail

SSH_HOST="${SSH_HOST:-server}"
REMOTE_DIR="/var/www/gift"
LOCAL_API="$(cd "$(dirname "$0")/../.." && pwd)"
TMP="$(mktemp -d)"
trap 'rm -rf "$TMP"' EXIT

# Mật khẩu DB local lấy từ api/.env
LOCAL_PWD="$(grep '^DB_PASSWORD=' "$LOCAL_API/.env" | cut -d= -f2-)"

echo "[data] Dump DB local..."
docker exec -e MYSQL_PWD="$LOCAL_PWD" gif_sql mysqldump -ugif --single-transaction --routines --triggers \
  --default-character-set=utf8mb4 --no-tablespaces gif > "$TMP/gif.sql"

echo "[data] Đổi URL localhost lưu trong dữ liệu (ảnh bài viết, redirect...) sang domain production..."
sed -i.bak -e 's#http://127\.0\.0\.1:8199#https://api.gift.danang.vn#g' \
           -e 's#http://localhost:8199#https://api.gift.danang.vn#g' \
           -e 's#http://localhost:3998#https://gift.danang.vn#g' "$TMP/gif.sql"
rm -f "$TMP/gif.sql.bak"

echo "[data] Import vào DB gif trên server..."
scp -q "$TMP/gif.sql" "$SSH_HOST:/tmp/gif-import.sql"
ssh "$SSH_HOST" 'docker exec -i gif_sql sh -c "exec mysql -uroot -p\"\$MYSQL_ROOT_PASSWORD\" --default-character-set=utf8mb4 gif" < /tmp/gif-import.sql && rm -f /tmp/gif-import.sql'

echo "[data] Đồng bộ ảnh/file upload (storage/app)..."
rsync -az --exclude='.gitignore' "$LOCAL_API/storage/app/" "$SSH_HOST:$REMOTE_DIR/api/storage/app/"
ssh "$SSH_HOST" "chmod -R a+rwX $REMOTE_DIR/api/storage"

echo "[data] Xong."
