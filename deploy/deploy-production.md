# Deploy Production — Quà Tết Đà Nẵng (gift.danang.vn)

**VPS**: Hostinger (Ubuntu 22.04), **dùng chung** với các dự án khác (florist, trang_suc, course, mer, food...). Truy cập: `ssh server`.

> Nguyên tắc: dự án này chỉ được thêm tài nguyên **riêng** (thư mục `/var/www/gift`, cổng riêng, service/nginx conf/cert riêng).
> Không sửa nginx conf, container, DB, cert của dự án khác. Chỉ `nginx -t` rồi `reload` (graceful), không `restart`.

Config & script nằm trong `api/deploy/`. Frontend là **Nuxt 3 SSR** (Node + systemd), Admin là **SPA tĩnh**, API là **Laravel trong Docker**.

```
deploy/
├── env/                       # mẫu .env production (api, docker, fe, admin)
├── nginx/                     # gift.danang.vn.conf, api.…, admin.…, gift-init-http.conf (tạm xin SSL), install-configs.sh
├── systemd/gift-nuxt.service  # Node SSR tại 127.0.0.1:3300
├── certbot/                   # init-cert.sh (xin SSL lần đầu), renew.sh
└── scripts/                   # deploy-all/api/build-fe-nuxt/build-admin (chạy trên VPS), push-data.sh (chạy trên máy local)
```

## Kiến trúc & cổng

```
Internet → Host Nginx :80/:443 (SSL)
   ├─ gift.danang.vn / www   → 127.0.0.1:3300  Nuxt SSR   (systemd: gift-nuxt)
   ├─ admin.gift.danang.vn   → /var/www/gift/admin/dist   (+ /api/ → api.gift.danang.vn/api/v1/)
   └─ api.gift.danang.vn     → 127.0.0.1:9100  Docker app (project `gif`, container gif-app-1)
                                                  └─ MySQL 8 (container gif_sql, host :53306)
```

| Thành phần | Cổng | Ghi chú |
|---|---|---|
| Nuxt SSR | 3300 | chỉ bind localhost |
| API (Docker) | 9100 (SSL 9101) | `api/docker/.env` |
| MySQL | 53306 | host, DB `gif`, user `gif` |

Cổng đã bị dự án khác dùng (đừng chọn): 1080, 1443, 3000, 3100, 3200, 8080, 9070, 9071, 9080, 9443, 13306, 23306, 33306, 43306.
Kiểm tra trước khi đổi: `ss -ltn | grep -E ':(3300|9100|9101|53306)\b'`.

## 0. DNS

4 bản ghi A (`@`, `www`, `api`, `admin`) → IP VPS. Kiểm tra: `dig +short gift.danang.vn api.gift.danang.vn admin.gift.danang.vn`.

## 1. Lần đầu (setup)

```bash
# 1. Code (server có deploy key truy cập 3 repo gift_*)
mkdir -p /var/www/gift && cd /var/www/gift
git clone git@github.com:thorhuynhduc/gift_api.git   api
git clone git@github.com:thorhuynhduc/gift_fe.git    fe
git clone git@github.com:thorhuynhduc/gift_admin.git admin

# 2. Env — mẫu ở deploy/env/
cp api/deploy/env/docker.env.production.example api/docker/.env     # điền MYSQL_PASSWORD / MYSQL_ROOT_PASSWORD
cp api/deploy/env/api.env.production.example    api/.env            # điền APP_KEY, DB_PASSWORD (= MYSQL_PASSWORD), API key
cp api/deploy/env/fe.env.production             fe/.env.production
cp api/deploy/env/admin.env.production          admin/.env.production

# 3. Docker: MySQL + app (build image gif-app, cài vendor)
cd /var/www/gift/api/docker && docker compose up -d --build
docker compose exec -T app bash -c "cd /var/www/html/api && composer install --no-dev --optimize-autoloader --no-interaction"
docker compose exec -T app bash -c "cd /var/www/html/api && php artisan storage:link"

# 4. Dữ liệu: chạy TỪ MÁY LOCAL (xem mục 3)  →  bash api/deploy/scripts/push-data.sh
#    (hoặc `php artisan migrate --force && php artisan db:seed --force` nếu muốn DB trống)

# 5. SSL + nginx
cp /var/www/gift/api/deploy/nginx/gift-init-http.conf /etc/nginx/sites-available/
ln -sf /etc/nginx/sites-available/gift-init-http.conf /etc/nginx/sites-enabled/
nginx -t && systemctl reload nginx
bash /var/www/gift/api/deploy/certbot/init-cert.sh
bash /var/www/gift/api/deploy/nginx/install-configs.sh      # gỡ conf tạm, cài 3 conf SSL, nginx -t, reload

# 6. Frontend + Admin
cp /var/www/gift/api/deploy/systemd/gift-nuxt.service /etc/systemd/system/
systemctl daemon-reload && systemctl enable gift-nuxt
bash /var/www/gift/api/deploy/scripts/build-fe-nuxt.sh
bash /var/www/gift/api/deploy/scripts/build-admin.sh

```

Queue worker + scheduler chạy sẵn trong container (runit), không cần cron riêng.
Gia hạn SSL: cron của các dự án khác trên server đã chạy `certbot renew` cho MỌI cert trong `/etc/letsencrypt`, gồm cả `gift.danang.vn`. Nếu server chỉ còn dự án này thì thêm cron gọi `certbot/renew.sh`.

## 2. Deploy các lần sau

Push code lên GitHub rồi trên VPS:

```bash
bash /var/www/gift/api/deploy/scripts/deploy-all.sh      # API + FE + Admin
# hoặc từng phần: deploy-api.sh | build-fe-nuxt.sh | build-admin.sh
```

Từ máy local: `ssh server "bash /var/www/gift/api/deploy/scripts/deploy-all.sh"`.

## 3. Đẩy dữ liệu local lên server

`bash api/deploy/scripts/push-data.sh` (chạy trên máy local, cần container `gif_sql` local đang chạy):
dump DB → đổi URL `localhost` thành domain production → import vào DB `gif` trên server → rsync `api/storage/app`.
**Ghi đè DB `gif` trên server** — chỉ dùng cho lần đầu hoặc khi cố ý đồng bộ lại; sau khi shop có đơn thật thì KHÔNG chạy lại.

## 4. Vận hành

```bash
journalctl -u gift-nuxt -f                                     # log Nuxt
cd /var/www/gift/api/docker && docker compose logs -f app      # log API
tail -f /var/www/gift/api/storage/logs/laravel.log
# Sửa api/.env xong:
docker compose exec -T app bash -c "cd /var/www/html/api && php artisan optimize:clear && php artisan optimize"
# Backup DB:
docker exec gif_sql sh -c 'exec mysqldump -uroot -p"$MYSQL_ROOT_PASSWORD" gif' | gzip > /var/backups/gift-$(date +%F).sql.gz
```

Admin: bản build lưu ở `admin/releases/`, `admin/dist` là symlink; quay lại bản cũ: `ln -sfn releases/<bản cũ> dist.tmp && mv -Tf dist.tmp dist`.

Chi tiết Nuxt SSR: [`deploy-nuxt-ssr.md`](deploy-nuxt-ssr.md).
