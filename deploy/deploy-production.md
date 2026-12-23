# Deploy Production — Hoa Đà Nẵng (shophoadanang.com)

**VPS**: Hostinger VPS KVM 4 (4 vCPU / 8 GB RAM / 200 GB NVMe / Ubuntu 22.04 LTS)

> Tất cả config & script triển khai nằm trong thư mục **`deploy/`** của repo — doc này chỉ hướng dẫn thứ tự chạy. Sửa hạ tầng thì sửa file trong `deploy/`, không sửa rải rác.

> **Kiến trúc hiện tại**: Frontend là **Nuxt 3 SSR** (`fe/`) chạy bằng Node + systemd, host Nginx reverse proxy vào. Admin là **SPA tĩnh** (`admin/dist`). API là **Laravel trong Docker**. Chi tiết vận hành riêng phần FE SSR xem **[`deploy-nuxt-ssr.md`](deploy-nuxt-ssr.md)**.

```
deploy/
├── nginx/
│   ├── init-http.conf                  # config HTTP tạm (chỉ để xin SSL lần đầu)
│   ├── shophoadanang.com.conf          # FE Nuxt SSR — reverse proxy → Node :3100 (+ www redirect)
│   ├── api.shophoadanang.com.conf      # reverse proxy → Docker :9070
│   ├── admin.shophoadanang.com.conf    # Admin SPA + proxy /api → api
│   └── install-configs.sh              # cài 3 config SSL vào host nginx
├── systemd/
│   └── florist-nuxt.service            # unit chạy Node SSR (fe/.output) tại :3100
├── certbot/
│   ├── docker-compose.yml
│   ├── init-cert.sh                    # xin SSL lần đầu
│   └── renew.sh                        # gia hạn (cron)
└── scripts/
    ├── build-fe-nuxt.sh                # pull + npm ci + build .output + restart florist-nuxt
    ├── build-admin.sh                  # pull + npm ci + build vào admin/releases/<bản>, rồi đổi symlink admin/dist (không gián đoạn, giữ 3 bản)
    ├── deploy-api.sh                   # pull + composer + migrate + cache + queue:restart
    └── deploy-all.sh                   # chạy cả 3 ở trên
```

> Biến môi trường production: dùng các file `*.env.example` / `.env.production` có sẵn trong repo:
> `api/.env.example` (Laravel), `api/docker/.env.example` (Docker), `fe/.env.production` (Nuxt), `admin/.env.production` (Admin).

---

## Kiến trúc triển khai

```
Internet
   │
   ▼
Host Nginx :80/:443  (SSL termination + reverse proxy)
   ├─ shophoadanang.com / www      → proxy_pass http://127.0.0.1:3100   (Nuxt SSR — systemd: florist-nuxt)
   ├─ admin.shophoadanang.com      → static  /var/www/florist/admin/dist/   (Vue SPA)
   │                                 + location /api/ → proxy api.shophoadanang.com
   └─ api.shophoadanang.com        → proxy_pass http://127.0.0.1:9070       (Laravel)
                                          │
        ┌─────────────────────────────────┴──────────────────────────────┐
        ▼                                                                  ▼
   Node SSR (fe/)                                       Docker Compose (api/docker/, project=florist)
     node .output/server/index.mjs                        ├─ app   (Alpine + Nginx + PHP-FPM + Supervisor qua runit)
     bind 127.0.0.1:3100, env NUXT_PUBLIC_*               │     volume: /var/www/florist → /var/www/html
     gọi API tại NUXT_PUBLIC_API_BASE                     │     port:   HOST 9070 → CONTAINER 80
     (https://api.shophoadanang.com/api/v1)               │     Supervisor: worker-default (queue), scheduler (mỗi 60s)
                                                          └─ mysql (MySQL 8.0, container florist_sql)
                                                                volume: api/docker/mysql/db/data  (persist)
                                                                port:   HOST 33306 → 3306  (chỉ localhost)
```

> **Volume**: `APP_PATH=/var/www/florist` mount vào `/var/www/html`. Nginx trong container serve `/var/www/html/api/public`.
> **Port 9070** là số chuẩn cho prod (dev dùng 1080). Đảm bảo `APP_PORT` trong `api/docker/.env` khớp `proxy_pass` trong `deploy/nginx/api.shophoadanang.com.conf`.
> **Port 3100** là Node SSR (chỉ bind localhost). Đổi cổng thì sửa cả `systemd/florist-nuxt.service` lẫn `upstream` trong `nginx/shophoadanang.com.conf`.

---

## 0. DNS (làm TRƯỚC khi xin SSL)

Trỏ các bản ghi A về IP VPS (Hostinger Dashboard → DNS):

| Type | Name  | Value     |
|------|-------|-----------|
| A    | @     | `<VPS_IP>` |
| A    | www   | `<VPS_IP>` |
| A    | api   | `<VPS_IP>` |
| A    | admin | `<VPS_IP>` |

Kiểm tra đã trỏ đúng: `dig +short shophoadanang.com api.shophoadanang.com admin.shophoadanang.com`

---

## 1. Kết nối VPS & cập nhật hệ thống

```bash
ssh root@<VPS_IP>
hostnamectl set-hostname shophoadanang
apt update && apt upgrade -y
apt install -y curl wget git unzip ufw fail2ban htop
```

## 2. Firewall

```bash
ufw default deny incoming
ufw default allow outgoing
ufw allow ssh
ufw allow http
ufw allow https
ufw enable
```

## 3. Cài Docker, Nginx, Node.js

```bash
# Docker
curl -fsSL https://get.docker.com | sh
systemctl enable --now docker
docker --version && docker compose version

# Nginx (host)
apt install -y nginx
systemctl enable nginx

# Node 20 LTS (build + chạy Nuxt SSR, build Admin)
curl -fsSL https://deb.nodesource.com/setup_20.x | bash -
apt install -y nodejs
node -v && npm -v
```

> Nuxt SSR cần Node ≥ 18 (khuyến nghị 20 LTS) chạy thường trực trên host (không trong Docker). Nếu cài Node bằng nvm → path `node` khác `/usr/bin/node`, nhớ sửa `ExecStart` trong `systemd/florist-nuxt.service`.

---

## 4. Đưa code lên VPS

```bash
mkdir -p /var/www/florist
cd /var/www/florist
git clone <YOUR_REPO_URL> .

# Hoặc rsync từ máy local (không đẩy vendor/node_modules/dist/.output):
# rsync -avz --exclude='.git' --exclude='api/vendor' \
#   --exclude='*/node_modules' --exclude='admin/dist' --exclude='fe/.output' \
#   --exclude='api/docker/mysql/db/data' \
#   /home/tho/Projects/Florist/ root@<VPS_IP>:/var/www/florist/
```

---

## 5. Cấu hình biến môi trường (production)

### 5.1 Laravel — `api/.env`

```bash
cd /var/www/florist/api
cp .env.example .env   # nếu chưa có
nano .env
```

Đối chiếu & sửa theo **`api/.env.example`**. Tối thiểu:

```ini
APP_NAME="Hoa Đà Nẵng"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://api.shophoadanang.com

DB_HOST=mysql            # tên service trong docker network (KHÔNG phải 127.0.0.1)
DB_PORT=3306
DB_DATABASE=florist
DB_USERNAME=florist
DB_PASSWORD=<MẬT_KHẨU_MẠNH>   # phải khớp docker-compose.yml ở 5.3

QUEUE_CONNECTION=database
FILESYSTEM_DISK=s3       # 'local' nếu chưa dùng S3

# Gợi ý địa chỉ + phí ship theo km (App\Services\VietmapService) — xem docs/VIETMAP.md.
# Key chỉ nằm ở đây, website không cần key. Để trống = ô địa chỉ thường + mọi đơn thu phí dự phòng.
VIETMAP_API_KEY=
VIETMAP_ORIGIN="K325/54/77 Hùng Vương, Thanh Khê, Đà Nẵng"
VIETMAP_ORIGIN_LATLNG=          # "lat,lng" của tiệm — điền thì chính xác hơn
VIETMAP_VEHICLE=motorcycle      # motorcycle | car
VIETMAP_DAILY_LIMIT=2000        # trần transaction/ngày chống bị spam đốt tiền
```

> `APP_KEY` sẽ tạo ở bước 6 (trong container). Mail/PayOS/AWS điền giá trị thật.

### 5.2 Docker — `api/docker/.env`

Theo **`api/docker/.env.example`** (khác bản dev ở `APP_PATH` và `APP_PORT`):

```ini
APP_PORT=9070            # khớp proxy_pass nginx
APP_PORT_SSL=9071        # KHÔNG để 443 (host nginx giữ 443)
APP_PATH=/var/www/florist
MYSQL_PORT=43306
COMPOSE_PROJECT_NAME=florist
```

### 5.3 MySQL credentials trong `api/docker/docker-compose.yml`

Đổi `MYSQL_PASSWORD` / `MYSQL_USER` / `MYSQL_DATABASE` cho khớp `api/.env` ở 5.1, và bỏ `MYSQL_ALLOW_EMPTY_PASSWORD`. **Không** để mật khẩu mặc định `florist` ở production.

### 5.4 Frontend Nuxt — `fe/.env.production`

Đã có sẵn trong repo, kiểm tra đúng URL prod (không cần đổi nếu domain giữ nguyên):

```ini
NUXT_PUBLIC_API_BASE=https://api.shophoadanang.com/api/v1
NUXT_PUBLIC_SITE_URL=https://shophoadanang.com
NUXT_PUBLIC_GA_ID=          # dán Measurement ID GA4 (G-XXXX) để bật Analytics; trống = tắt
```

---

## 6. Build & khởi động Docker + setup Laravel lần đầu

```bash
cd /var/www/florist/api/docker

# Build image & chạy nền
docker compose build
docker compose up -d
docker compose ps            # app (florist-app-1) + florist_sql phải Up

# Lệnh tắt chạy trong container app
dc() { docker compose exec -T app bash -c "cd /var/www/html/api && $*"; }

dc "composer install --no-dev --optimize-autoloader --no-interaction"
dc "php artisan key:generate"
dc "php artisan migrate --force"
dc "php artisan db:seed --force"          # tài khoản admin, dữ liệu mẫu, blog
dc "php artisan passport:keys --force"    # OAuth keys (nếu chưa có)
dc "php artisan passport:client --personal --no-interaction"   # nếu cần
dc "php artisan storage:link"
dc "php artisan config:cache && php artisan route:cache && php artisan view:cache"

# Phân quyền storage (user 'www' trong container)
dc "chown -R www:www storage bootstrap/cache && chmod -R 775 storage bootstrap/cache"
```

Kiểm tra API sống trong container:

```bash
curl -i http://127.0.0.1:9070/api/v1   # hoặc một endpoint health/public bất kỳ
```

---

## 7. Frontend (Nuxt SSR) & Admin

`.env.production` đã có sẵn trong repo (`fe/.env.production`, `admin/.env.production`) → build tự nhúng/nạp đúng URL prod. **Không cần sửa gì** nếu domain giữ nguyên.

### 7.1 Frontend Nuxt SSR (`fe/`) — build + systemd

```bash
# Build .output/
cd /var/www/florist/fe
npm ci
npm run build          # tạo fe/.output/

# Cài & bật systemd service (chạy Node SSR tại 127.0.0.1:3100)
cp /var/www/florist/api/deploy/systemd/florist-nuxt.service /etc/systemd/system/florist-nuxt.service
systemctl daemon-reload
systemctl enable --now florist-nuxt
systemctl status florist-nuxt --no-pager

# Smoke test (mong đợi HTTP 200)
curl -I http://127.0.0.1:3100/
```

> Service chạy dưới user `www-data`, nạp env theo thứ tự: `Environment=` trong unit → `EnvironmentFile=fe/.env.production` (ghi đè). `HOST=127.0.0.1`, `PORT=3100` đặt trong unit.

### 7.2 Admin (SPA tĩnh)

```bash
bash /var/www/florist/api/deploy/scripts/build-admin.sh   # → admin/dist
```

- FE Nuxt gọi API: `https://api.shophoadanang.com/api/v1` (SSR fetch cả phía server lẫn client → phải là URL công khai).
- Admin gọi API qua proxy same-origin: `/api` → host nginx → `api.shophoadanang.com/api/v1`.

---

## 8. Nginx + SSL

### 8.1 Bật HTTP tạm để xin cert

```bash
cp /var/www/florist/api/deploy/nginx/init-http.conf /etc/nginx/sites-available/
ln -sf /etc/nginx/sites-available/init-http.conf /etc/nginx/sites-enabled/
rm -f /etc/nginx/sites-enabled/default
nginx -t && systemctl reload nginx
```

### 8.2 Xin SSL (Let's Encrypt qua certbot Docker)

```bash
bash /var/www/florist/api/deploy/certbot/init-cert.sh
```

Script cấp cert cho `shophoadanang.com`, `www`, `api`, `admin` (1 cert chung) vào `/etc/letsencrypt`.

### 8.3 Cài 3 config SSL thật

```bash
bash /var/www/florist/api/deploy/nginx/install-configs.sh
```

Script gỡ `init-http.conf`, copy + symlink 3 config, `nginx -t`, rồi `systemctl reload nginx`.
`shophoadanang.com.conf` là bản **Nuxt SSR** (reverse proxy → :3100) → đảm bảo service `florist-nuxt` ở bước 7.1 đang chạy.

### 8.3b Cron chạy scheduler Laravel (BẮT BUỘC)

Laravel `schedule` chỉ chạy khi có cron gọi `schedule:run` mỗi phút. Không có dòng này
thì `orders:expire-pending` **không bao giờ chạy**: đơn website khách bấm thanh toán rồi
đóng tab sẽ giữ chỗ mã giảm giá của họ vĩnh viễn (lần sau gõ lại báo "đã dùng rồi").

```bash
crontab -e
# Mỗi phút, chạy trong container app:
* * * * * cd /var/www/florist/api/docker && docker compose exec -T app bash -c "cd /var/www/html/api && php artisan schedule:run" >> /var/log/florist-schedule.log 2>&1
```

Kiểm tra đã nhận lịch chưa:

```bash
cd /var/www/florist/api/docker
docker compose exec -T app bash -c "cd /var/www/html/api && php artisan schedule:list"
# Chạy tay một lần cho chắc:
docker compose exec -T app bash -c "cd /var/www/html/api && php artisan orders:expire-pending"
```

### 8.4 Tự gia hạn SSL (cron)

```bash
crontab -e
# Thêm dòng (3h sáng, mỗi 2 tháng):
0 3 1 */2 * /var/www/florist/api/deploy/certbot/renew.sh >> /var/log/certbot-renew.log 2>&1
```

---

## 9. Fail2ban (chống brute-force SSH)

```bash
cp /etc/fail2ban/jail.conf /etc/fail2ban/jail.local
systemctl enable --now fail2ban
fail2ban-client status sshd
```

---

## 10. Kiểm tra sau deploy

```bash
docker compose -f /var/www/florist/api/docker/docker-compose.yml ps   # containers Up
systemctl status florist-nuxt --no-pager     # Nuxt SSR active (running)
curl -I https://shophoadanang.com           # FE 200 (HTML render sẵn)
curl -I https://admin.shophoadanang.com      # Admin 200
curl -i https://api.shophoadanang.com/api/v1  # API phản hồi JSON

# SEO/SSR thật sự render server-side
curl -s https://shophoadanang.com/ | grep -o '<title>[^<]*</title>'
curl -I https://shophoadanang.com/sitemap.xml   # 200, application/xml
curl -s https://shophoadanang.com/robots.txt    # có dòng Sitemap:

# Supervisor (queue + scheduler) trong container
cd /var/www/florist/api/docker
docker compose exec app supervisorctl status      # worker-default, scheduler = RUNNING
docker compose exec app sh -c "tail -f /var/www/html/api/storage/logs/laravel.log"
```

Mở trình duyệt kiểm tra: trang chủ, đăng nhập admin, đặt 1 đơn test (PayOS sandbox), upload ảnh sản phẩm.
Thử share 1 link sản phẩm/blog qua [Facebook Debugger](https://developers.facebook.com/tools/debug/) để chắc og:image/title hiện đúng.

---

## 11. Redeploy (sau lần setup đầu)

Khi có code mới trên `main`:

```bash
# Tất cả trong 1 lệnh (từ local):
ssh root@shophoadanang.com "/var/www/florist/api/deploy/scripts/deploy-all.sh"

# Hoặc từng phần trên VPS:
bash /var/www/florist/api/deploy/scripts/deploy-api.sh        # backend
bash /var/www/florist/api/deploy/scripts/build-fe-nuxt.sh     # frontend Nuxt SSR (build + restart florist-nuxt)
bash /var/www/florist/api/deploy/scripts/build-admin.sh       # admin
```

- `deploy-api.sh` tự: `git pull` → `composer install` → `migrate --force` → cache config/route/view → `queue:restart` (supervisor khởi động lại worker với code mới).
- `build-fe-nuxt.sh` tự: `git pull` → `npm ci` → `npm run build` → `systemctl restart florist-nuxt` → smoke test `:3100`.

---

## 12. Backup tự động (MySQL + storage)

```bash
nano /var/www/florist/api/deploy/scripts/backup.sh
```

```bash
#!/bin/bash
set -e
BACKUP_DIR=/var/backups/florist
mkdir -p "$BACKUP_DIR"
STAMP=$(date +%Y%m%d-%H%M%S)

# Dump MySQL từ container
docker exec florist_sql sh -c 'exec mysqldump -uroot -p"$MYSQL_ROOT_PASSWORD" florist' \
  | gzip > "$BACKUP_DIR/db-$STAMP.sql.gz"

# Storage Laravel (nếu FILESYSTEM_DISK=local)
tar czf "$BACKUP_DIR/storage-$STAMP.tar.gz" -C /var/www/florist/api storage/app

# Giữ 7 ngày
find "$BACKUP_DIR" -type f -mtime +7 -delete
```

```bash
chmod +x /var/www/florist/api/deploy/scripts/backup.sh
crontab -e
# 2h sáng mỗi ngày:
0 2 * * * /var/www/florist/api/deploy/scripts/backup.sh >> /var/log/florist-backup.log 2>&1
```

---

## Checklist cuối cùng

- [ ] Cron `schedule:run` mỗi phút đã thêm (mục 8.3b) — thiếu nó là `orders:expire-pending` không chạy
- [ ] DNS A records (@, www, api, admin) đã trỏ về VPS
- [ ] Node 20 LTS đã cài trên host (`node -v`)
- [ ] `api/.env`: `APP_ENV=production`, `APP_DEBUG=false`, `APP_KEY` đã gen, `DB_HOST=mysql`
- [ ] `api/docker/.env`: `APP_PORT=9070`, `APP_PATH=/var/www/florist`
- [ ] MySQL password đã đổi (cả docker-compose.yml lẫn api/.env)
- [ ] `docker compose ps` → app + mysql Up; `supervisorctl status` → RUNNING
- [ ] `fe/.env.production` đúng URL; `npm run build` tạo `fe/.output`
- [ ] `systemctl status florist-nuxt` → active (running); `curl -I :3100` → 200
- [ ] `admin/dist` đã build (dùng `.env.production`)
- [ ] SSL cấp thành công, 3 nginx config đã cài, `nginx -t` OK
- [ ] Cron: renew SSL + backup
- [ ] Truy cập HTTPS 3 domain OK; `view-source` trang chủ thấy HTML/meta render sẵn; đăng nhập admin; đặt đơn test; upload ảnh
- [ ] Fail2ban đang chạy
```


## PayPal (thanh toán quốc tế)

Thêm vào `.env` của API (lấy ở developer.paypal.com → Apps & Credentials, tài khoản Business):

```
PAYPAL_CLIENT_ID=...
PAYPAL_SECRET=...          # bí mật — chỉ để trên server
PAYPAL_MODE=sandbox        # thử với tiền giả; chạy thật đổi thành live (và đổi cặp khoá Live)
# Phí PayPal khách trả thêm để shop hoà vốn (bỏ trống = mặc định bên dưới).
# PayPal đổi biểu phí (paypal.com/vn/webapps/mpp/merchant-fees) thì sửa ở đây.
# PAYPAL_FEE_PERCENT=0.044  # phí giao dịch quốc tế 4,4%
# PAYPAL_FEE_FIXED=0.30     # phí cố định mỗi giao dịch (USD)
# PAYPAL_FX_FEE=0.045       # phí đổi USD→VNĐ khi rút (~4%) + chênh tỷ giá Vietcombank (~0,5%)
```

Script `deploy-api.sh` tự chạy `migrate` (thêm cột PayPal ở `payments`) và `optimize`. Chỉ sửa `.env` mà không deploy lại thì chạy `php artisan optimize` để nạp khoá mới.
