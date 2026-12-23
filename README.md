# Hoa Đà Nẵng — API (Laravel 11)

Backend REST API cho hệ thống bán hoa **shophoadanang.com**: sản phẩm, đơn hàng, thanh toán PayOS,
người dùng, nội dung site và thống kê. Repo này cũng chứa **toàn bộ cấu hình hạ tầng & script deploy**
cho cả 3 ứng dụng (`deploy/`).

- Production: `https://api.shophoadanang.com/api/v1`
- Client: `shop_hoa_nuxt` (website Nuxt) và `shop_hoa_admin` (trang quản trị Vue)

---

## Tài liệu

| Tài liệu | Nội dung |
|---|---|
| [`docs/ARCHITECTURE.md`](docs/ARCHITECTURE.md) | Kiến trúc hệ thống, quy ước module, luồng nghiệp vụ |
| [`docs/API.md`](docs/API.md) | Tham chiếu đầy đủ mọi endpoint |
| [`docs/DATABASE.md`](docs/DATABASE.md) | Bảng, quan hệ, vòng đời trạng thái đơn hàng |
| [`docs/SECURITY.md`](docs/SECURITY.md) | ⚠ Vấn đề bảo mật đang tồn tại — **đọc trước** |
| [`deploy/deploy-production.md`](deploy/deploy-production.md) | Dựng VPS từ đầu |
| [`deploy/deploy-nuxt-ssr.md`](deploy/deploy-nuxt-ssr.md) | Vận hành Nuxt SSR |
| [`docker/README.md`](docker/README.md) | Môi trường Docker cho dev |

> 🚨 Repo hiện có **RCE không cần xác thực** tại `POST /api/artisan` và **secret thật bị commit**
> trong `.env.example`. Xử lý theo [`docs/SECURITY.md`](docs/SECURITY.md) trước khi làm việc khác.

---

## Stack

| Thành phần | Phiên bản / thư viện |
|---|---|
| PHP | 8.2+ |
| Framework | Laravel 11 |
| Database | MySQL 8 |
| Xác thực | Laravel Passport 12 (OAuth2) — Sanctum có cài nhưng luồng chính dùng Passport |
| Ảnh | `intervention/image` 3, `maestroerror/php-heic-to-jpg` |
| Lưu trữ | `league/flysystem-aws-s3-v3` (S3 / CloudFront) |
| Thanh toán | `payos/payos` 2 |
| Excel | `phpoffice/phpspreadsheet` |
| Giám sát | `sentry/sentry-laravel` |
| Queue / Cache / Session | Driver `database` (chưa dùng Redis) |

---

## Cài đặt local

### Cách 1 — chạy trực tiếp

```bash
git clone git@github.com:thorhuynhduc/shop_hoa_api.git
cd shop_hoa_api

cp .env.example .env
# ⚠ SỬA .env: đặt lại DB_*, APP_KEY, MAIL_*, và XOÁ các khoá Passport có sẵn trong file mẫu

composer install
php artisan key:generate

# Database
php artisan migrate
php artisan db:seed

# Passport — sinh khoá RIÊNG cho máy này, không dùng khoá trong .env.example
php artisan passport:keys --force
php artisan passport:client --personal
# → chép client id/secret vừa in ra vào PASSPORT_PERSONAL_ACCESS_CLIENT_ID / _SECRET

php artisan storage:link
php artisan serve            # http://localhost:8000
```

Kiểm tra: `curl http://localhost:8000/api/health` → `true`

### Cách 2 — Docker Compose

```bash
cd docker
cp .env.example .env         # chỉnh APP_PORT, MYSQL_PORT, APP_PATH, COMPOSE_PROJECT_NAME
docker compose up -d --build

docker compose exec -u www app bash
# trong container:
composer install && php artisan migrate --seed && php artisan passport:keys
```

Chi tiết: [`docker/README.md`](docker/README.md).

### Chạy full stack (API + queue + log + vite) trong 1 lệnh

```bash
composer run dev
```

---

## Cấu trúc thư mục

```
api/
├── app/
│   ├── Modules/            ← Nghiệp vụ: 1 module/domain, 1 thư mục/use-case
│   │   └── Order/
│   │       ├── routes.php
│   │       └── Store/{StoreController,StoreFeature,StoreRequest}.php
│   ├── Enums/              ← OrderStatus, NotificationType, ExceptionCode…
│   ├── Services/           ← PayOSService, Notification, Firebase
│   ├── Jobs/ Mail/ Notifications/ Exceptions/ Libs/
│   ├── Console/Commands/   ← Lệnh artisan tự viết
│   └── Http/Controllers/   ← Ngoại lệ chưa module hoá: Sitemap, ShiftSchedule
│
├── core/src/               ← Namespace `Core\` — hạ tầng dùng lại
│   ├── Models/             ← TẤT CẢ model Eloquent ở đây
│   ├── Http/               ← Controller cơ sở, ResponseTrait, Middleware, Requests
│   └── Transformers/ Criteria/ Helpers/ Services/ Enums/
│
├── routes/                 ← Chỉ route hạ tầng; route nghiệp vụ nằm trong Modules/
├── database/               ← migrations, seeders, factories
├── deploy/                 ← nginx, systemd, certbot, scripts (dùng cho CẢ 3 repo)
├── docker/                 ← Docker Compose cho dev & prod
└── docs/                   ← Tài liệu hệ thống
```

**Hai điều dễ nhầm:**
1. Model **không** ở `app/Models` mà ở `core/src/Models/` (namespace `Core\Models`).
2. Route **không** khai báo ở `routes/api.php` mà ở `app/Modules/*/routes.php`; `RouteServiceProvider`
   tự quét và nạp với prefix `api/v1`.

---

## Thêm một use-case mới

Có sẵn generator:

```bash
php artisan make:use-case --module=Order --cases=Cancel
# sinh app/Modules/Order/Cancel/{CancelController,CancelFeature,CancelRequest}.php
```

Sau đó khai báo route trong `app/Modules/Order/routes.php` và cập nhật [`docs/API.md`](docs/API.md).

Quy ước: Controller chỉ `__invoke` gọi Feature rồi `return $this->success($result)`.
**Toàn bộ logic nằm trong Feature.** Xem [`docs/ARCHITECTURE.md`](docs/ARCHITECTURE.md) mục 2.

---

## Lệnh artisan tự viết

| Lệnh | Công dụng |
|---|---|
| `make:use-case --module= --cases=` | Sinh khung Controller/Feature/Request cho use-case mới |
| `products:from-images` | Tạo hàng loạt sản phẩm từ thư mục ảnh (mô phỏng luồng thêm sản phẩm ở admin) |
| `products:export-seed` | Xuất sản phẩm + ảnh + loài hoa + danh mục ra JSON |
| `products:import-seed` | Nạp lại từ JSON (upsert theo uuid/tên, chạy lại nhiều lần an toàn) |
| `products:apply-analysis` | Cập nhật tên/mô tả/danh mục/thành phần từ file JSON phân tích ảnh |
| `images:regenerate-medium` | Tạo lại ảnh bản `medium` (bản cũ 300px q50 quá mờ) |
| `data:purge` | ⚠ Xoá toàn bộ sản phẩm / đơn hàng / liên hệ. Không cờ = xoá cả ba |

---

## Lệnh thường dùng

```bash
php artisan route:list --path=api      # Xem toàn bộ route thật
php artisan migrate:status
php artisan queue:work                 # Chạy queue worker
php artisan pail                       # Xem log realtime
php artisan optimize:clear             # Xoá mọi cache (config, route, view)
./vendor/bin/pint                      # Format code theo chuẩn Laravel
php artisan test                       # PHPUnit
```

---

## Biến môi trường quan trọng

| Nhóm | Biến |
|---|---|
| Ứng dụng | `APP_KEY`, `APP_ENV`, `APP_DEBUG`, `APP_URL`, `APP_TIMEZONE` (UTC) |
| Database | `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` |
| Passport | `PASSPORT_PRIVATE_KEY`, `PASSPORT_PUBLIC_KEY`, `PASSPORT_PERSONAL_ACCESS_CLIENT_ID`, `..._SECRET` |
| S3 | `AWS_ACCESS_KEY_ID`, `AWS_SECRET_ACCESS_KEY`, `AWS_BUCKET`, `AWS_URL`, `AWS_ENDPOINT`, `CLOUDFRONT_URL` |
| PayOS | `PAYOS_CLIENT_ID`, `PAYOS_API_KEY`, `PAYOS_CHECKSUM_KEY`, `PAYOS_RETURN_URL`, `PAYOS_CANCEL_URL` |
| Mail | `MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS` |
| Giám sát | `SENTRY_LARAVEL_DSN`, `SENTRY_TRACES_SAMPLE_RATE` |

> Trên production `APP_DEBUG` **phải** là `false`.

---

## Deploy

Push lên `main` → GitHub Actions (`.github/workflows/build-dev.yml`) SSH vào VPS và chạy:

1. `deploy_script.sh` — pull code, `docker compose up -d --build app`, `composer install --no-dev`,
   `migrate --force`, `optimize`, `storage:link`, phân quyền `storage/`.
2. `deploy_supervisor_script.sh` — restart queue worker.

Secret cần có trong repo: `HOST`, `USERNAME`, `SSH_KEY`.

Deploy thủ công từ VPS:
```bash
/var/www/florist/api/deploy/scripts/deploy-api.sh     # chỉ API
/var/www/florist/api/deploy/scripts/deploy-all.sh     # cả API + FE + Admin
```

Dựng máy mới từ đầu: [`deploy/deploy-production.md`](deploy/deploy-production.md).

---

## Giám sát

- Lỗi runtime: Sentry — https://tho-huynh-duc.sentry.io
- Log ứng dụng: `storage/logs/` (channel `daily`, mặc định `LOG_LEVEL=error`)
- Health check: `GET /api/health` và `GET /up`
- Kiểm tra queue worker: `./check_supervisor.sh`
