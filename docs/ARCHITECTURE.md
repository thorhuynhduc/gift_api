# Kiến trúc hệ thống — Hoa Đà Nẵng

Tài liệu mô tả cách 3 ứng dụng ghép với nhau, quy ước tổ chức mã nguồn trong API, và các luồng
nghiệp vụ chính. Đọc trước khi thêm tính năng mới.

---

## 1. Tổng thể

```
                     Khách hàng                            Nhân viên / chủ shop
                         │                                          │
        ┌────────────────▼─────────────────┐        ┌───────────────▼──────────────┐
        │  shophoadanang.com               │        │ admin.shophoadanang.com      │
        │  Nuxt 3 — SSR (Node :3100)       │        │ Vue 3 SPA (Nginx serve tĩnh) │
        │  repo: shop_hoa_nuxt (fe/)       │        │ repo: shop_hoa_admin (admin/)│
        └────────────────┬─────────────────┘        └───────────────┬──────────────┘
                         │  $fetch                    axios          │
                         │  Bearer (nếu có)           Bearer token   │
                         └──────────────┬─────────────────────────────┘
                                        ▼
                    ┌───────────────────────────────────────────┐
                    │  api.shophoadanang.com/api/v1             │
                    │  Laravel 11 — PHP 8.2 (Docker :9070)      │
                    │  repo: shop_hoa_api (api/)                │
                    └───────────────────┬───────────────────────┘
                                        │
         ┌──────────────┬───────────────┼──────────────┬──────────────┐
         ▼              ▼               ▼              ▼              ▼
      MySQL 8    S3 / Flysystem     PayOS API     SMTP Gmail      Sentry
     (dữ liệu)   (ảnh, Intervention) (QR banking)  (mail)      (giám sát lỗi)
                                        │
                                   Queue worker + Scheduler
                                   (Supervisor trong container)
```

**Điểm cần nhớ**

- 3 repo **độc lập**, không có monorepo/workspace chung. Đổi API là breaking change cho 2 client — phải deploy phối hợp.
- Chỉ nhân viên đăng nhập. **Khách mua hàng không có tài khoản** — mọi thứ nhận diện qua đơn hàng.
- Admin gọi API qua `/api` same-origin (Nginx proxy) để né CORS và tận dụng cấu hình upload file lớn. FE gọi thẳng `api.shophoadanang.com`.

---

## 2. Kiến trúc mã nguồn API

Backend **không dùng** cấu trúc Laravel mặc định (`app/Http/Controllers` + `app/Models`). Nó dùng
kiến trúc **module theo use-case**, mỗi thao tác là một thư mục riêng.

```
api/
├── app/
│   ├── Modules/                 ← Toàn bộ nghiệp vụ nằm ở đây
│   │   └── Order/
│   │       ├── routes.php       ← Route của riêng module Order
│   │       ├── Store/           ← 1 use-case = 1 thư mục
│   │       │   ├── StoreController.php   (__invoke, mỏng — chỉ gọi Feature)
│   │       │   ├── StoreFeature.php      (toàn bộ logic nghiệp vụ)
│   │       │   └── StoreRequest.php      (validate input)
│   │       ├── Update/  UpdateStatus/  Delete/  Get/  Track/  StoreCustom/
│   ├── Enums/                   ← Enum nghiệp vụ (OrderStatus, NotificationType…)
│   ├── Services/                ← Service dùng chung (PayOSService, Firebase, Notification)
│   ├── Jobs/  Mail/  Notifications/  Exceptions/  Libs/
│   └── Http/Controllers/        ← Ngoại lệ: Sitemap, ShiftSchedule (chưa module hoá)
│
├── core/src/                    ← Namespace `Core\` — hạ tầng dùng lại giữa các dự án
│   ├── Models/                  ← TẤT CẢ Eloquent model ở đây (không phải app/Models)
│   ├── Http/
│   │   ├── Controllers/Controller.php   (dùng ResponseTrait)
│   │   ├── ResponseTrait.php            ← Chuẩn hoá format JSON response
│   │   ├── Middleware/  Requests/
│   ├── Transformers/  Criteria/  Helpers/  Services/  Enums/
│
├── routes/api.php               ← Chỉ vài route hạ tầng (health, shift-schedule)
└── deploy/                      ← Nginx, systemd, certbot, script deploy
```

### Route được nạp thế nào

`app/Providers/RouteServiceProvider.php` quét `app/Modules/*/routes.php` và nạp tất cả với
prefix `api/v1` + middleware group `api`:

```php
foreach (glob(app_path('Modules') . '/*/routes.php') as $filename) {
    Route::middleware('api')->prefix('api/v1')->group($filename);
}
```

→ Tạo module mới chỉ cần thêm thư mục kèm `routes.php`, **không phải đăng ký ở đâu khác**.

### Quy ước đặt tên use-case

| Thư mục        | Ý nghĩa                              | HTTP                      |
|----------------|--------------------------------------|---------------------------|
| `Get/`         | Danh sách, có phân trang + filter    | `GET /resource`           |
| `Detail/`      | Chi tiết một bản ghi                 | `GET /resource/{id}`      |
| `Store/`       | Tạo mới                              | `POST /resource`          |
| `Update/`      | Cập nhật toàn phần                   | `PUT /resource/{id}`      |
| `UpdateStatus/`| Cập nhật một trường trạng thái        | `PATCH /resource/{id}/status` |
| `Delete/`      | Xoá                                  | `DELETE /resource/{id}`   |
| `Export/`      | Xuất Excel (phpspreadsheet)          | `POST /resource/export`   |

### Luồng một request

```
HTTP → routes.php → XxxController::__invoke(XxxRequest $request)
                          │
                          ├─ XxxRequest  : validate, authorize
                          ├─ XxxFeature  : nghiệp vụ, DB::transaction, gọi Service
                          └─ $this->success($result)  → ResponseTrait chuẩn hoá JSON
```

Controller **luôn mỏng** — chỉ khởi tạo Feature và trả `success()`. Không đặt logic trong Controller.

### Format response (bắt buộc theo `ResponseTrait`)

Thành công — dữ liệu đơn lẻ:
```json
{ "data": { "id": 1, "name": "Bó hồng đỏ" } }
```

Thành công — có phân trang (khi Feature trả `LengthAwarePaginator`):
```json
{
  "data": [ /* … */ ],
  "meta": { "current_page": 1, "from": 1, "last_page": 5, "per_page": 20, "to": 20, "total": 97 }
}
```

Lỗi:
```json
{ "errors": [ { "code": 1001, "message": "Email hoặc mật khẩu không đúng" } ] }
```

> Key trong response được `ksort()` trước khi trả về — thứ tự field luôn theo alphabet.

---

## 3. Xác thực & phân quyền

- **Guard mặc định**: `api` → driver **Passport** (`config/auth.php`, `AUTH_GUARD=api`).
- Client gửi `Authorization: Bearer <access_token>`.
- Token lấy từ `POST /api/v1/auth/login` (`$user->createToken('authToken')->accessToken`).
- Middleware bảo vệ: `['auth', 'verified']` — vừa cần token hợp lệ, vừa cần email đã xác thực.

**Chưa có phân quyền theo role.** Cột `users.role` (`quan_tri_vien` / `quan_ly` / `nhan_vien` /
`khach_hang`) tồn tại nhưng không middleware nào đọc — mọi user đăng nhập có quyền như nhau.
Xem [`SECURITY.md`](SECURITY.md) mục 8.

Nơi lưu token phía client:

| App     | Key trong `localStorage` |
|---------|--------------------------|
| Admin   | `hdn_admin_token`, `hdn_admin_user` |
| FE      | `hoadn_token`            |

---

## 4. Các luồng nghiệp vụ chính

### 4.1 Khách đặt hàng online

```
FE /san-pham → thêm vào giỏ (Pinia `cart`, lưu localStorage `hoadn_cart`)
             → /thanh-toan, nhập tên/SĐT/địa chỉ/giờ giao/lời nhắn thiệp
             → POST /api/v1/checkout
                    │
                    ├─ Tính subtotal từ giá sản phẩm trong DB (KHÔNG tin giá client gửi)
                    ├─ Giảm giá: mã khách gõ, hoặc thẻ auto_apply theo SĐT; sàn 2.000đ
                    ├─ Tạo `orders` (order_status=pending_payment ← CHƯA phải đơn thật,
                    │                 payment_status=unpaid, created_by=Website)
                    ├─ Tạo `order_items` + giữ chỗ lượt dùng mã giảm giá
                    └─ Gọi PayOSService → trả link/QR thanh toán
             → khách quét QR trả tiền
                    ├─ PayOS gọi POST /api/v1/payments/webhook ──┐
                    └─ FE /thanh-toan/ket-qua gọi                ├─▶ PaymentReconciler
                       GET /payments/{orderCode}/status ─────────┘   ::markPaid()
                                                                       │
                              pending_payment ──▶ new + payment_status ─┤
                              InviteFloristsJob (mời thợ) ──────────────┘
             → FE /thanh-toan/ket-qua hiển thị kết quả
```

**Đơn chỉ "lên" khi tiền về.** Dòng `orders` phải tạo trước vì bảng `payments` cần
`order_id` để gắn với mã PayOS, nhưng `pending_payment` bị ẩn khỏi `GET /orders` và
`GET /reports/counts` — khách bỏ giữa chừng thì nhân viên không thấy đơn ma nào.
Khách bấm "Huỷ" ở màn PayOS → `PaymentReconciler::markCancelled()` nhả lại mã giảm giá,
đơn ở nguyên `pending_payment`. Khách đóng tab (không ai gọi về) → lệnh
`orders:expire-pending` chạy hàng giờ dọn nốt khi link PayOS hết hạn.

Giá **luôn được tính lại phía server** từ `products.price` — client chỉ gửi `product_id` + `quantity`.

### 4.2 Vòng đời đơn hàng

```
pending_payment ──(tiền về)──▶ new ──▶ confirmed ──▶ assigned ──▶ preparing ──▶ delivering
(chỉ đơn website,                │           │            │            │            │
 ẩn khỏi admin)                  │           │            │            │            ▼
                                 │           │            │            │      delivered ──▶ completed
                                 └───────────┴────────────┴────────────┴──▶ cancelled ──▶ refunded
```

Model `Order` tự sinh 4 thuộc tính hỗ trợ vận hành (`$appends`):

| Field              | Ý nghĩa                                                                       |
|--------------------|-------------------------------------------------------------------------------|
| `urgency`          | `overdue` (quá giờ giao) / `urgent` (≤3h) / `soon` (≤12h) / `none`             |
| `next_action`      | Gợi ý việc cần làm, ví dụ `new` → "Cần xác nhận đơn"                          |
| `remaining_amount` | Số tiền còn phải thu — `paid` thì bằng 0, còn lại `total_amount - deposit_amount` |
| `paid_amount`      | Số tiền khách đã thực trả — `paid` thì bằng cả đơn, còn lại bằng tiền ứng trước |

`urgency` chỉ tính cho đơn đang xử lý (`ACTIVE_STATUSES`). Chi tiết: [`DATABASE.md`](DATABASE.md).

### 4.3 Khách theo dõi đơn không cần đăng nhập

Mỗi `order` có cột `uuid` (v4, không đoán được). Shop gửi khách link
`https://shophoadanang.com/don-hang/{uuid}` → trang gọi `GET /api/v1/orders/track/{uuid}`.
Bảo mật ở đây dựa hoàn toàn vào tính khó đoán của UUID (capability URL).

### 4.4 Hai trang nội bộ trên FE

Không nằm trong admin mà nằm trong FE, dùng layout `blank`, gắn `noindex, nofollow`:

| Trang           | Dùng cho                        | Gọi API                  |
|-----------------|----------------------------------|--------------------------|
| `/hoa`          | Thợ tạo nhanh sản phẩm mới       | `POST /products/public`  |
| `/len-don`      | Admin lên đơn custom tại quầy    | `POST /orders/custom`    |

Cả hai **không yêu cầu đăng nhập** — đánh đổi tiện lợi lấy bảo mật, xem [`SECURITY.md`](SECURITY.md) mục 5.

### 4.5 Sản phẩm & công thức bó hoa

```
Product ─┬─ belongsToMany Category   (category_product)
         ├─ belongsToMany Tag        (product_tag)
         ├─ belongsToMany ColorTone  (color_tone_product)
         ├─ belongsToMany Ingredient (product_ingredients, pivot: quantity, price)
         ├─ hasMany ProductImage     (có thumbnail + medium)
         └─ hasMany Evaluate         (đánh giá, có rating 1–5)
```

`Ingredient` = nguyên liệu (loại hoa, lá, phụ kiện) + tồn kho (`in_stock`) + đơn vị (`unit`).
Khi lên đơn custom, tên hoa mới nhập tay sẽ được `firstOrCreate` vào `ingredients` để lần sau gợi ý.

---

## 5. Frontend (Nuxt 3 SSR)

```
fe/
├── pages/              ← File-based routing (URL tiếng Việt)
├── layouts/            ← default.vue (có nav/footer) | blank.vue (trang nội bộ)
├── components/         ← AppNav, CartDrawer, DateTimePicker…
├── stores/             ← Pinia: cart.js (giỏ hàng), catalog.js (sản phẩm/danh mục)
├── services/           ← Gọi API, dùng chung interface `api` từ http.js
├── composables/        ← useSeo (meta + JSON-LD), useSiteSettings, useReveal
├── server/routes/      ← sitemap.xml.ts, robots.txt.ts (sinh động từ API)
├── plugins/            ← analytics.client, reveal, scroll-perf.client
└── utils/              ← adapt.js (map dữ liệu API → view model), slug, format, ga
```

| URL                    | Trang                                    |
|------------------------|------------------------------------------|
| `/`                    | Trang chủ                                |
| `/san-pham`            | Danh sách sản phẩm                       |
| `/san-pham/[id]`       | Chi tiết sản phẩm (SSR + JSON-LD Product)|
| `/danh-muc/[slug]`     | Landing SEO theo danh mục                |
| `/blogs`, `/blogs/[slug]` | Blog (SSR + JSON-LD Article)          |
| `/thanh-toan`, `/thanh-toan/ket-qua` | Thanh toán              |
| `/don-hang/[uuid]`     | Khách theo dõi đơn                       |
| `/cuoi-va-su-kien`, `/lien-he`, `/chinh-sach-va-luu-y` | Trang tĩnh |
| `/hoa`, `/len-don`     | Nội bộ (noindex)                         |

**SSR & cache**: `routeRules` trong `nuxt.config.ts` bật SWR cho từng nhóm trang (trang chủ 60s,
blog detail 3600s, `/lien-he` 24h). Trang thanh toán không cache.

**Tầng HTTP** (`services/http.js`) dùng `$fetch`, SSR-safe, kèm cache GET phía client 5 phút +
gộp request trùng (in-flight coalescing).

---

## 6. Admin (Vue 3 SPA)

```
admin/src/
├── views/          ← Mỗi màn hình 1 file; form phức tạp tách thư mục (orders/, products/…)
├── components/
│   ├── layout/     ← AppLayout, AppHeader, AppSidebar
│   └── ui/         ← Ui* — bộ component dùng chung (Button, Input, Modal, Table…)
├── services/       ← 1 file/domain, đều import http.js (axios)
├── stores/         ← auth.js (token + user), toast.js
├── composables/    ← useTable.js (phân trang/filter dùng chung)
└── router/         ← Route guard: meta.auth → cần token, meta.guest → chỉ khi chưa login
```

Màn hình: Dashboard, Sản phẩm, Nguyên liệu, Danh mục, Tông màu, Đơn hàng, Thu chi, Blog,
Liên hệ, Người dùng, Khuyến mãi, Feedback, Cài đặt, Cấu hình thanh toán.

`http.js` tự gắn Bearer token và **tự đăng xuất khi gặp 401** (trừ request login).

---

## 7. Hạ tầng & deploy

| Thành phần   | Chạy bằng                    | Cổng               |
|--------------|------------------------------|--------------------|
| Nginx host   | systemd                      | 80 / 443 (SSL)     |
| Nuxt SSR     | systemd `florist-nuxt`       | 127.0.0.1:3100     |
| Laravel API  | Docker Compose (`florist`)   | 127.0.0.1:9070     |
| MySQL 8      | Docker (`florist_sql`)       | 127.0.0.1:33306    |
| Admin SPA    | file tĩnh `admin/dist`       | —                  |
| Queue worker + Scheduler | Supervisor trong container app | —      |

Chi tiết dựng máy: [`../deploy/deploy-production.md`](../deploy/deploy-production.md).

---

## 8. Thêm một module mới — checklist

1. Tạo `app/Modules/<Tên>/routes.php` + thư mục use-case (`Get/`, `Store/`…).
2. Mỗi use-case: `XxxController.php` (`__invoke`, mỏng) + `XxxFeature.php` + `XxxRequest.php`.
3. Model Eloquent đặt ở `core/src/Models/` (namespace `Core\Models`), **không** ở `app/Models`.
4. Route ghi dữ liệu đặt trong `Route::middleware(['auth','verified'])`; nếu để public phải ghi rõ lý do bằng comment.
5. Feature trả `LengthAwarePaginator` nếu là danh sách → `ResponseTrait` tự sinh `meta`.
6. Viết migration ở `database/migrations/`, seeder nếu cần dữ liệu mẫu.
7. Cập nhật [`API.md`](API.md) — bảng endpoint phải khớp với route thật.
8. Thêm service tương ứng ở `fe/services/` và/hoặc `admin/src/services/`.
