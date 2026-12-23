# Docker — môi trường chạy API (Hoa Đà Nẵng)

Docker Compose dựng 2 container: **app** (Nginx + PHP-FPM 8.3 trên Alpine, quản lý bằng runit)
và **mysql** (MySQL 8.0). Dùng chung cho cả dev lẫn production — production chỉ khác giá trị `.env`.

Tài liệu liên quan: [`../README.md`](../README.md) · [`../docs/ARCHITECTURE.md`](../docs/ARCHITECTURE.md) ·
[`../deploy/deploy-production.md`](../deploy/deploy-production.md).

---

## Kiến trúc container

```
┌─ app (build từ ./app/Dockerfile, kiến trúc theo máy host) ───────────┐
│  Alpine 3.20                                                         │
│  runit quản lý 3 service (/etc/service/):                            │
│    nginx  → nginx -g 'daemon off;'      root: /var/www/html/api/public│
│    php    → php-fpm83 -F                 lắng nghe 127.0.0.1:9000     │
│    queue  → php artisan queue:work --sleep=3 --tries=2 --max-time=3600│
│  Volume: ${APP_PATH} → /var/www/html                                 │
│  Cổng:   ${APP_PORT}→80, ${APP_PORT_SSL}→443                         │
└──────────────────────────────────────────────────────────────────────┘
                              │ network: florist (alias api.florist.localhost)
┌─ mysql (container_name: florist_sql) ────────────────────────────────┐
│  MySQL 8.0 · DB florist · user default/florist · root/florist        │
│  Volume: ./mysql/db/data → /var/lib/mysql  (dữ liệu bền vững)        │
│          ./mysql/db/my.cnf → /etc/mysql/conf.d/my.cnf                │
│          ./mysql/db/sql → /docker-entrypoint-initdb.d (chạy lần đầu) │
│  Cổng:   ${MYSQL_PORT}→3306                                          │
└──────────────────────────────────────────────────────────────────────┘
```

> `APP_PATH` trỏ tới **thư mục cha chứa `api/`**, không phải chính `api/`.
> Nginx serve `/var/www/html/api/public`, nên mount sai một cấp là 404 toàn bộ.

---

## Biến môi trường (`docker/.env`)

```bash
cp .env.example .env
```

| Biến | Dev | Production | Ghi chú |
|---|---|---|---|
| `APP_PORT` | `1080` | `9070` | Cổng HTTP trên host |
| `APP_PORT_SSL` | `1081` | — | Ít dùng, SSL do Nginx host xử lý |
| `APP_PATH` | đường dẫn workspace | `/var/www/florist` | Mount vào `/var/www/html` |
| `MYSQL_PORT` | `13306` | `33306` | Cổng MySQL trên host |
| `COMPOSE_PROJECT_NAME` | `mer` | `florist` | Tiền tố tên container/network |
| `REDIS_PORT`, `LOCALSTACK_PORT` | — | — | Còn sót lại, hiện **không có service nào dùng** |

`.env` này khác hoàn toàn `api/.env` (cấu hình Laravel). Cả hai đều cần.

---

## Chạy lần đầu

```bash
cd api/docker
cp .env.example .env          # sửa APP_PATH cho khớp máy bạn

# my.cnf PHẢI tồn tại trước khi up — xem mục Lỗi thường gặp
mkdir -p mysql/db/data mysql/db/sql
touch mysql/db/my.cnf

docker compose up -d --build

# Cài package + khởi tạo (chạy trong container)
docker compose exec -T app sh -c "cd api && composer install"
docker compose exec -T app sh -c "cd api && php artisan migrate --seed"
docker compose exec -T app sh -c "cd api && php artisan storage:link"

# Passport — bỏ qua nếu api/.env đã có sẵn PASSPORT_PRIVATE_KEY
docker compose exec -T app sh -c "cd api && php artisan passport:keys"
docker compose exec -T app sh -c "cd api && php artisan passport:client --personal"
```

Kiểm tra: `curl http://localhost:1080/api/health` → `true`

---

## Lệnh thường dùng

```bash
docker compose up -d                  # chạy nền
docker compose down                   # dừng (dữ liệu MySQL vẫn còn)
docker compose logs -f app            # xem log
docker compose exec app bash          # vào container (user root)
docker compose exec -u www app bash   # vào với user www (uid 1000)

# Chạy artisan
docker compose exec -T app sh -c "cd api && php artisan route:list --path=api"

# Trạng thái 3 service runit bên trong app
docker compose exec app sv status nginx php queue
docker compose exec app sv restart queue      # restart queue worker
```

---

## Lỗi thường gặp

### 1. MySQL không khởi động được — `my.cnf`

Compose mount `./mysql/db/my.cnf` như một **file**. Nếu file chưa tồn tại, Docker tạo nó thành
**thư mục**, MySQL đọc không được và container chết.

**Khắc phục**: tạo file trước khi `up` lần đầu (`touch mysql/db/my.cnf`). Repo đã có sẵn một
`my.cnf` cấu hình charset utf8mb4 + timezone UTC — giữ nguyên là được.

### 2. Build lỗi ở bước `pecl channel-update pecl.php.net`

```
Cannot retrieve channel.xml ... getaddrinfo for pecl.php.net failed: Name has no usable address
```

`pecl.php.net` là CNAME trỏ tới CDN; DNS nội bộ của Docker đôi khi không phân giải được, dù máy host
vẫn phân giải bình thường. (Đây là lý do repo có sẵn `app/resolv.conf` trỏ 8.8.8.8.)

**Khắc phục** — build bằng builder có DNS chỉ định, không cần sửa Dockerfile:

```bash
cat > /tmp/buildkitd.toml <<'EOF'
[dns]
  nameservers = ["8.8.8.8", "1.1.1.1"]
EOF
docker buildx create --name florist-builder --driver docker-container \
  --config /tmp/buildkitd.toml --bootstrap

# --platform: linux/arm64 trên Mac Apple Silicon, linux/amd64 trên VPS
docker buildx build --builder florist-builder --platform linux/arm64 \
  --load -t ${COMPOSE_PROJECT_NAME}-app:latest app
docker compose up -d --no-build
```

Kiểm tra nhanh có phải lỗi DNS không:
```bash
docker run --rm alpine:3.20 getent ahosts pecl.php.net              # rỗng = lỗi DNS
docker run --rm --dns 8.8.8.8 alpine:3.20 getent ahosts pecl.php.net # ra IP = xác nhận
```

Extension `excimer` chỉ phục vụ profiling của Sentry — thiếu nó API vẫn chạy đầy đủ.

### 3. Kiến trúc CPU (amd64 / arm64)

`docker-compose.yml` **không ghim `platform`** — Docker build theo kiến trúc máy đang chạy:

| Máy | Kiến trúc image | Ghi chú |
|---|---|---|
| VPS production (x86_64) | `linux/amd64` | |
| Mac Apple Silicon (M1–M4) | `linux/arm64` | Native, không qua giả lập |

Alpine 3.20 có đủ package PHP 8.3 cho cả hai kiến trúc nên Dockerfile dùng chung được.

Muốn ép đúng image giống production khi đang ngồi máy Mac (để tái hiện bug chỉ xảy ra trên amd64):

```bash
DOCKER_DEFAULT_PLATFORM=linux/amd64 docker compose build app
```

Lưu ý: chạy amd64 trên máy ARM đi qua giả lập → build lâu hơn nhiều và runtime chậm hơn.

### 4. Lỗi quyền ghi `storage/`

```bash
docker compose exec app sh -c "cd api && chown -R www:www storage bootstrap/cache && chmod -R ug+rwX storage bootstrap/cache"
```

Dùng `ug+rwX` (không phải `775`): `X` chỉ gắn quyền execute cho thư mục, tránh làm file đã track
trong Git đổi mode 644→755 khiến `git status` báo modified.

### 5. Đổi `.env` mà không thấy tác dụng

```bash
docker compose exec -T app sh -c "cd api && php artisan optimize:clear"
```

---

## Khác biệt so với production

| | Dev | Production |
|---|---|---|
| `COMPOSE_PROJECT_NAME` | `mer` | `florist` |
| Cổng app | 1080 | 9070 (Nginx host proxy vào) |
| Cổng MySQL | 13306 | 33306, chỉ bind localhost |
| SSL | không | Nginx host + certbot |
| Queue | runit service `queue` trong container | Supervisor `worker-default` + scheduler |
| `composer install` | đầy đủ | `--no-dev --optimize-autoloader` |

Quy trình deploy production: [`../deploy/deploy-production.md`](../deploy/deploy-production.md),
script `../deploy_script.sh`.
