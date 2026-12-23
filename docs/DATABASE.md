# Mô hình dữ liệu — Hoa Đà Nẵng

MySQL 8. Model Eloquent nằm ở `core/src/Models/` (namespace `Core\Models`), **không** ở `app/Models`.
Migration ở `database/migrations/`.

---

## 1. Sơ đồ quan hệ

```
                                    ┌──────────────┐
                                    │  categories  │
                                    └──────┬───────┘
                                           │ category_product (pivot)
                                           │
┌───────────┐  product_tag   ┌─────────────▼─────────────┐  color_tone_product  ┌─────────────┐
│   tags    ├────────────────┤          products         ├──────────────────────┤ color_tones │
└───────────┘                └──┬────────┬────────────┬──┘                      └─────────────┘
                                │        │            │
             product_ingredients│        │            │ hasMany
              (pivot: quantity, │        │            │
                        price)  │        │            ▼
                          ┌─────▼─────┐  │     ┌──────────────┐
                          │ingredients│  │     │product_images│
                          └───────────┘  │     └──────────────┘
                                         │ hasMany
                                         ▼
                                  ┌─────────────┐
                                  │  evaluates  │  (đánh giá + rating 1–5)
                                  └─────────────┘

┌────────────┐   hasMany   ┌──────────────┐   hasMany   ┌───────────────────┐
│   orders   ├─────────────┤ order_items  ├─────────────┤ order_item_images │
│  (uuid)    │             │ (product_id  │             └───────────────────┘
└─────┬──────┘             │  nullable)   │
      │ hasMany            └──────┬───────┘
      ▼                           │ belongsTo (nullable)
┌──────────────┐                  ▼
│ order_images │           ┌─────────────┐
└──────────────┘           │  products   │
                           └─────────────┘

┌──────────┐  1–1  ┌────────────┐          ┌──────────────────┐  ┌──────────────┐
│  orders  ├───────┤  payments  │          │ payment_settings │  │ transactions │
└──────────┘       └────────────┘          │  (key → value)   │  │  (thu / chi) │
                                            └──────────────────┘  └──────────────┘

┌────────┐ hasMany ┌─────────────┐   ┌─────────┐ ┌────────┐ ┌───────────┐ ┌────────────┐
│ users  ├─────────┤ user_images │   │  blogs  │ │ promos │ │ feedbacks │ │ page_views │
└────────┘         └─────────────┘   └────┬────┘ └────────┘ └───────────┘ └────────────┘
                                          │ hasMany
                                     ┌────▼────────┐    ┌──────────┐  ┌────────────────┐
                                     │ blog_images │    │ contacts │  │ contact_images │
                                     └─────────────┘    └──────────┘  └────────────────┘
```

---

## 2. Nhóm bán hàng

### `orders`

Bảng trung tâm. Đơn đến từ **3 nguồn**: website (`/checkout`), lên đơn tại quầy (`/orders/custom`),
và admin tạo tay (`POST /orders`) — phân biệt qua cột `created_by`.

| Cột | Kiểu | Ghi chú |
|---|---|---|
| `id` | bigint PK | |
| `uuid` | string | UUID v4 — dùng cho link theo dõi công khai `/don-hang/{uuid}` |
| `customer_name` | string | |
| `customer_phone` | string | Số VN 9–15 chữ số, hoặc quốc tế `+` + 8–15 chữ số (`Core\Helpers\PhoneHelper`) |
| `delivery_address` | text | |
| `delivery_time` | datetime | Giờ giao. **Lưu UTC**, hiển thị theo `Asia/Ho_Chi_Minh` |
| `order_status` | string(30) | Đơn admin mặc định `new`, đơn website bắt đầu ở `pending_payment` — xem vòng đời bên dưới |
| `payment_status` | enum | `unpaid` \| `prepaid` \| `paid` |
| `total_amount` | decimal(15,2) | Tổng tiền |
| `deposit_amount` | decimal(15,2) | Tiền cọc đã nhận |
| `bouquet_quantity` | integer | Số bó (đơn custom) |
| `created_by` | string | `Website` \| `Admin` \| tên nhân viên |
| `note` | text | Ghi chú nội bộ |
| `card_message` | string(500) | Lời nhắn in lên thiệp |

**3 thuộc tính tính sẵn** (`$appends` trong model — không có trong DB):

| Field | Cách tính |
|---|---|
| `urgency` | `overdue` nếu quá `delivery_time`; `urgent` nếu ≤3h; `soon` nếu ≤12h; còn lại `none`. Chỉ tính cho đơn ở trạng thái đang xử lý |
| `next_action` | Chuỗi nhắc việc theo trạng thái, ví dụ `new` → "Cần xác nhận đơn" |
| `remaining_amount` | `payment_status = paid` → `0`; ngược lại `max(0, total_amount − deposit_amount)` |
| `paid_amount` | `payment_status = paid` → `total_amount`; ngược lại `min(deposit_amount, total_amount)`. Số tiền khách đã thực trả — `deposit_amount` chỉ là khoản ứng lúc đặt, không đổi khi khách trả nốt |

### Vòng đời `order_status`

```
pending_payment ──(PayOS báo đã trả)──▶ new ──▶ confirmed ──▶ assigned ──▶ preparing
                                                                             │
        delivering ──▶ delivered ──▶ completed ◀────────────────────────────┘
                                         │
   bất kỳ trạng thái nào từ `new` ────────▶ cancelled ──▶ refunded ◀─────────┘
```

| Giá trị | Nhãn | Việc cần làm tiếp |
|---|---|---|
| `pending_payment` | Chờ thanh toán | — (chưa phải đơn thật, xem bên dưới) |
| `new` | Mới | Cần xác nhận đơn |
| `confirmed` | Đã xác nhận | Cần gán florist |
| `assigned` | Đã gán florist | Báo florist bắt đầu làm hoa |
| `preparing` | Đang làm | Chụp ảnh duyệt & chuẩn bị giao |
| `delivering` | Đang giao | Theo dõi giao hàng |
| `delivered` | Đã giao | — |
| `completed` | Hoàn tất | — |
| `cancelled` | Huỷ | — |
| `refunded` | Hoàn tiền | — |

`ACTIVE_STATUSES` (dùng cho `urgency` và filter `urgent=1`) = `new`, `confirmed`, `assigned`,
`preparing`, `delivering`.

#### `pending_payment` — đơn website chưa trả tiền

Đặt hàng ở website tạo dòng `orders` NGAY (cần `order_id` để gắn với mã PayOS ở bảng
`payments`), nhưng ở trạng thái `pending_payment`. Đơn ở trạng thái này:

- **không hiện** ở `GET /orders` (trừ khi lọc thẳng `?order_status=pending_payment`);
- **không đếm** ở `GET /reports/counts`, không vào doanh số (`GetFinanceReport` vốn đã
  chỉ tính đơn `paid`/`prepaid`);
- **không mời thợ** — `InviteFloristsJob` chỉ chạy trong `PaymentReconciler::markPaid()`;
- **không tính là "đã từng đặt hàng"** khi xét ưu đãi `first_order_only`.

Đơn chuyển sang `new` đúng một chỗ: `PaymentReconciler::markPaid()`. Khách huỷ ở màn
PayOS thì đơn **ở nguyên `pending_payment`** (đổi sang `cancelled` là nó hiện lại ở danh
sách admin — đúng cái đống rác cần tránh), chỉ mã giảm giá được nhả lại. `pending_payment`
KHÔNG nằm trong `OrderStatus::ALL` nên admin không set tay được qua `PATCH /orders/{id}/status`.

> **Lịch sử**: bộ trạng thái ban đầu là `received/processed/delivering/delivered` (enum).
> Migration `2026_05_30_000003` đổi cột thành `string(30)` và chuyển sang bộ 9 trạng thái hiện tại.
> Cột **không còn ràng buộc enum ở DB** — validation nằm ở `App\Enums\OrderStatus::rule()`.

### `order_items`

| Cột | Ghi chú |
|---|---|
| `order_id` | FK → `orders`, `onDelete('cascade')` |
| `product_id` | FK → `products`, **nullable** — đơn custom không gắn sản phẩm có sẵn |
| `name` | Chỉ dùng khi `product_id` NULL (tên hoa nhập tay) |
| `quantity`, `unit_price`, `subtotal` | |
| `size` | JSON nullable — ảnh chụp size lúc đặt `{key, name, dimension, extra_price}` (migration `2026_11_28_000001`); `unit_price` đã gồm phụ thu |

### `order_images` / `order_item_images`

Ảnh mẫu bó hoa (khách gửi) và ảnh thành phẩm (florist chụp để duyệt).
Cấu trúc giống mọi bảng ảnh khác: `uuid`, `extension`, `path`, `path_medium`, `path_thumbnail`, `key`.

Quy trình upload: upload trước → nhận `uuid` → gửi `uuid` kèm khi tạo đơn → backend gán `order_id`.

### `payments`

| Cột | Ghi chú |
|---|---|
| `order_id` | unique — mỗi đơn tối đa 1 payment |
| `order_code` | Mã PayOS |
| `amount`, `status` | `status` mặc định `PENDING` |
| `checkout_url`, `qr_code` | Link/QR do PayOS trả về |
| `expired_at` | Unix timestamp |

### `payment_settings`

Key-value đơn giản (`key` unique → `value`) chứa cấu hình PayOS sửa được từ admin.

---

## 3. Nhóm sản phẩm

### `products`

| Cột | Ghi chú |
|---|---|
| `uuid` | |
| `name`, `short_description` (500), `description`, `additional_information` | |
| `price` | bigint — **VNĐ nguyên, không có phần thập phân** |
| `sizes` | JSON nullable — bảng size `[{key, name, dimension, note, extra_price}]`; giá gốc size = `price + extra_price`. Xem `App\Services\ProductSizes` |
| `is_sale`, `is_new`, `is_sold` | smallint 0/1 — nhãn hiển thị. `is_sold=1` → hết hàng (`OutOfStock` trong JSON-LD) |
| `status` | mặc định `active` |
| `featured_order` | smallint nullable — vị trí ghim ở hàng "nổi bật" trang chủ, số nhỏ đứng trước. NULL = không ghim (migration `2026_08_23_000001`) |
| `deleted_at` | Soft delete (migration `2025_07_31`) |

Quan hệ: `categories` (n-n), `tags` (n-n), `colorTones` (n-n), `ingredients` (n-n, pivot có
`quantity` + `price`), `images` (1-n), `evaluates` (1-n).

> Các bảng pivot (`category_product`, `product_tag`, `color_tone_product`) dùng `bigInteger` thường,
> **không có foreign key constraint** — dữ liệu mồ côi có thể tồn tại. Cân nhắc bổ sung FK.

### `categories` / `tags` / `color_tones`

Cùng dạng: `name`, `description`, `status` (mặc định `active`).
`categories.accessory_cost` (đồng, mặc định 0): phụ kiện giá đề xuất tự cộng cho mẫu thuộc danh mục (giấy gói / giỏ / kệ…), mẫu nhiều danh mục lấy số lớn nhất. `$hidden` — không trả ra GET /categories; sửa qua `PUT /price-suggestions/category-accessories`.
`categories` **chưa có cột `slug`** — FE tự sinh slug từ tên (`fe/utils/slug.js`), nên **đổi tên
danh mục sẽ đổi URL**. Thêm cột `slug` ở backend là cải thiện SEO đáng làm.

### `ingredients`

Nguyên liệu: loại hoa, lá, phụ kiện.

| Cột | Ghi chú |
|---|---|
| `uuid`, `name`, `status` | |
| `in_stock` | Còn hàng hay không (migration `2026_07_03_000002`) |
| `unit` | Đơn vị tính: cành, bó, cái… (migration `2026_07_16`) |
| `kind` | `hoa` \| `la` \| `phu_kien` — giá đề xuất: phụ kiện cộng thẳng, không nhân hao hụt. Migration `2026_10_25_000001` điền bằng cách đoán theo tên (`App\Services\IngredientClassifier`), admin sửa ở form Loài hoa |
| `is_fragile` | Hoa dễ dập → hao hụt mặc định `fragile_wastage_percent` (115%) thay vì `wastage_percent` (110%) ở `config/pricing.php` |
| `wastage_percent` | Hao hụt RIÊNG của loài (%, 15 = +15%), thắng mặc định ở trên. NULL = mặc định. Migration `2026_11_14_000001` điền ước tính theo tên, admin sửa ở form Loài hoa |
| `is_container` | Phụ kiện là vỏ đựng (giỏ/vali/hộp/kệ). Công thức có vỏ đựng → không tự cộng `categories.accessory_cost` (tránh tính giỏ 2 lần) |

### `products.florist_analysis`

JSON phân tích bó hoa từ ảnh: `chinh` (hoa chủ đạo), `phu`, `nhan`, `la`, `goi`, `tone`, `kieu`, `tt` ([[hoa thay thế, lý do, cách điều chỉnh]] — gợi ý giảm chi phí), `tong`, `msg`. **Nội bộ**: `$hidden` trong model, chỉ GET /products/{id} khi đã đăng nhập mới trả. Ghi hàng loạt bằng `php artisan products:apply-florist-analysis <file>` (kèm công thức + mô tả, có backup/--restore).

### `products.ai_recipe` · `products.ai_recipe_analyzed_at`

Đề xuất công thức do AI (DeepSeek vision) đọc ảnh, do lệnh `products:analyze-recipes` cũ sinh ra (lệnh đã xoá, dữ liệu cũ vẫn duyệt được). **Không phải công thức thật** — chờ admin duyệt qua `POST /products/{id}/ai-recipe`. JSON: `status` (`pending` chờ duyệt · `same` giống công thức hiện tại · `applied` · `dismissed`), `hash`, `model`, `image`, `recipe` (nguyên văn AI: name/quantity/unit), `matched` (đã khớp nguyên liệu có sẵn: id/name/quantity), `unmatched` (tên hoa chưa có trong `ingredients` — chặn áp dụng), `analyzed_at`. AI đề xuất lại đúng thứ đã `applied`/`dismissed` (cùng `hash`) thì giữ trạng thái cũ, không hiện lại. **Nội bộ**: `$hidden` trong model, chỉ `GET /products/{id}` khi đăng nhập mới trả. Ghi bằng query builder nên không đổi `updated_at`.

### `products.complex_wrap`

Bó/giỏ gói phức tạp (giấy công chúa, nhiều lớp…), mặc định 0. Bật thì giá đề xuất cộng `complex_wrap_cost` (settings `flag_pricing_formula`, mặc định `config/pricing.php` 50.000₫) vào khoản C. Biên tập viên không đổi được (làm đổi giá). Migration `2026_11_25_000001`.

### `products.price_auto` · `products.hidden_reason`

Cho tự cập nhật giá theo công thức (`App\Services\RecipePriceSync`): `price_auto = 1` → giá mẫu này luôn bằng giá đề xuất, tự đổi khi giá loài hoa/công thức/bậc công thợ/công tắc tăng giá đổi; mặc định 0 = giá tay, không bao giờ bị tự đổi. Client sửa ô Giá mà không gửi `price_auto` thì cờ tự về 0. Thay cho `price_manual` + công tắc chung `flag_price_auto_recipe` cũ (migration `2026_11_01_000001`). `hidden_reason = 'out_of_stock'` → mẫu bị TỰ tắt bán vì có loài hoa `ingredients.in_stock = 0` (luôn chạy, kể cả khi tắt tự cập nhật giá), còn hàng lại thì tự bật. `hidden_reason = 'missing_price'` → mẫu **giá tự động** bị TỰ tắt bán vì loài hoa thiếu giá, đủ giá thì tự bật lại. `null` = admin tự tắt, không bao giờ tự bật; admin bật/tắt bán ở form sản phẩm thì `hidden_reason` về `null`.

### `product_price_logs`

Mỗi lần admin bấm áp dụng giá đề xuất (`POST /price-suggestions/apply`): `product_id`, `old_price`/`new_price` (giá GỐC `products.price`), `old_sell_price`/`new_sell_price` (giá khách trả lúc đó), `suggested_price`, `source` (`suggested` = admin bấm áp dụng · `auto` = tự cập nhật), `user_id`, `created_at`.

Tên hoa lạ nhập khi lên đơn custom được `firstOrCreate` vào đây → lần sau tự gợi ý.

### `evaluates`

| Cột | Ghi chú |
|---|---|
| `name`, `email` (nullable), `product_id`, `evaluate` (500) | |
| `rating` | 1–5, nullable (migration `2026_06_03_000001`) |

`rating` là nguồn cho `aggregateRating` trong JSON-LD của FE. **Chỉ đánh giá đã chấm sao mới sinh
rich result sao trên Google** — cần chấm sao qua admin.

---

## 4. Nhóm nội dung & marketing

| Bảng | Nội dung |
|---|---|
| `blogs` | Bản tiếng Việt: `uuid`, `title`, `slug` (unique), `excerpt`, `meta_title` (70), `meta_description` (170), `keywords` (cách nhau dấu phẩy, từ khoá chính đầu tiên), `content` (longText), `faq` (JSON `[{q,a}]`), `category`, `status` (mặc định `published`), `published_at`, soft delete |
| `blog_translations` | Bản dịch: `blog_id` (FK, xoá theo bài), `locale` (`en/ko/zh/ru/ja/es`), `title`, `slug`, `excerpt`, `meta_title`, `meta_description`, `keywords`, `content`, `faq`. Unique `(blog_id, locale)` và `(locale, slug)` — slug chỉ duy nhất trong một ngôn ngữ. Trạng thái/ngày/ảnh/danh mục dùng của `blogs`. Không có dòng `vi` |
| `blog_images` | Ảnh bài viết |
| `promos` | Khối khuyến mãi hiển thị trên FE: `tag`, `stamp`, `value` + `value_prefix`/`value_unit`/`value_strike`, `title`, `description`, `cta_text`, `cta_link`, `code`, `fine`, `variant` (mặc định `sale`), `sort_order`, `status`. Nhóm cột tính tiền thật: `discount_type` (`percent`/`fixed`), `discount_value`, `max_discount`, `first_order_only`, `per_phone_limit`, `max_redemptions` (tổng số suất của cả chương trình, null = không giới hạn) — các cột `value*` chỉ để in ra banner |
| `products.featured_order` | Vị trí ghim ở hàng "nổi bật" trang chủ (1–999, số nhỏ trước), NULL = không ghim. **Không unique**: trùng số thì chốt tiếp bằng `id`, nên chủ shop đánh cách quãng (10, 20, 30…) để chèn thêm mà không phải đánh lại cả dãy. Chủ shop bấm ngôi sao ở danh sách sản phẩm bên admin; trang chủ lấy bằng `GET /products?featured=1&ordering=featured`, thiếu bao nhiêu thì bù bằng mẫu 500k–1tr tông hồng/đỏ. Sinh ra vì `ordering=popularity` thực chất là `updated_at DESC` — admin sửa một lô sản phẩm là mặt tiền tự xáo lại theo thứ tự sửa |
> **Nhiều ngôn ngữ:** mọi cột `*_en` dưới đây có cột anh em `*_ko`, `*_zh`, `*_ru`, `*_ja`, `*_es` (migration `2026_11_07_000001_add_more_language_columns`, cùng kiểu cột, cùng quy tắc NULL = hiện tiếng Việt). Model dùng trait `Core\Models\Concerns\Translatable` + hằng `TRANSLATABLE`; `$model->tr('name')` chọn theo locale của request. Nạp hàng loạt: `php artisan i18n:import <bảng> <file> --lang=<mã> [--field=…]`.

| `products.name_en` | Tên tiếng Anh cho website bản `/en`; NULL = website hiện tên tiếng Việt. Admin sửa ở form sản phẩm (`POST/PUT /products` nhận `name_en`, chuỗi rỗng = xoá). Nạp hàng loạt: `php artisan i18n:import-en products database/data/name_en/products.json` — khớp theo **tên tiếng Việt** (id dev/prod khác nhau, không phân biệt hoa thường), mặc định không ghi đè giá trị đã có (`--force` để ghi đè), giữ nguyên `updated_at`. File có sẵn 463 tên dịch từ production 23/10/2026 |
| `products.short_description_en` · `products.description_en` | Mô tả tiếng Anh cho website `/en`; NULL = hiện bản tiếng Việt. Admin sửa ở form sản phẩm. Nạp: `php artisan i18n:import-en products database/data/description_en/short_description.json --field=short_description` (và `description.json --field=description`) — file vẫn khoá theo **tên tiếng Việt**. `GET /products?light=1` không trả `description_en` (giống `description`) |
| `promos.{tag,stamp,title,description,cta_text,fine}_en` | Bản tiếng Anh của thẻ ưu đãi trang chủ (website `/en`), từng ô NULL = hiện ô tiếng Việt tương ứng. Các cột số/ký hiệu (`value*`) dùng chung. Admin sửa ở form ưu đãi (mục "Bản tiếng Anh"). Nạp: `php artisan i18n:import-en promos database/data/promos_en/<cột>.json --field=<cột>` — file khoá theo **`title` tiếng Việt** |
| `tags.name_en` | Tên tiếng Anh của tag (website `/en` chỉ dùng để hiển thị; link lọc `?tag=` vẫn dùng tên tiếng Việt). Không có màn admin — nạp bằng `i18n:import-en tags database/data/name_en/tags.json` |
| `categories.name_en` · `color_tones.name_en` · `materials.name_en` | Tên tiếng Anh cho chip lọc, tiêu đề trang danh mục, nhãn trên thẻ sản phẩm ở website `/en`; NULL = hiện tên tiếng Việt. **Slug `/danh-muc/...` vẫn sinh từ tên tiếng Việt ở cả hai bản** (URL không đổi). Admin sửa ở màn Danh mục / Tông màu / Chất liệu. Nạp: `php artisan i18n:import-en <categories\|color_tones\|materials> database/data/name_en/<bảng>.json` |
| `categories.description_en` | Mô tả tiếng Anh của danh mục — đoạn giới thiệu trên `/en/danh-muc/...`, kiêm meta description + JSON-LD CollectionPage; NULL = hiện mô tả tiếng Việt. Admin sửa ở màn Danh mục (`POST/PUT /categories` nhận `description_en`, chuỗi rỗng = xoá). Nạp: `php artisan i18n:import-en categories database/data/description_en/categories.json --field=description` |
| `products.price` | **Giá gốc** admin nhập (đồng). Khi bật công tắc tăng giá (`settings.type = price_raise_active` = `'1'`, admin → Cài đặt website), khách thấy và trả giá gốc + bậc (≤300k +50k · ≤600k +100k · ≤1tr +150k · >1tr +200k, giá < 1.000₫ không cộng); bật thêm `price_raise_percent_active` thì cộng dồn `price_raise_percent` % của giá gốc (làm tròn 1.000₫) — `App\Services\PriceRaise`. JSON sản phẩm: `price` = giá bán, `base_price` = giá gốc. Đợt tăng giá 23/10/2026 ban đầu sửa thẳng DB bằng `products:raise-prices`, migration `2026_10_23_000008` đã trả về giá gốc và bật công tắc; lệnh đó giờ chỉ còn `--rollback` |
| `products.is_sellable` | **0 = chưa thể bán** (mặc định cho cả sản phẩm mới lẫn toàn bộ sản phẩm cũ), 1 = đã bật bán. Khác `is_sold` (hết hàng — có bán nhưng tạm hết). Khách chỉ thấy sản phẩm `is_sellable = 1`, TRỪ khi cờ `settings.type = flag_show_unsellable` có `value = '1'` |
| `settings.type = season_theme` | Giao diện mùa lễ — MỘT dòng JSON (cấu trúc ở `App\Services\SeasonTheme`), migration `2026_12_06_000002` tạo sẵn ở `mode = off` và đổi `settings.value` sang TEXT (JSON vượt 255 ký tự). Không mang tiền tố `flag_` vì website đọc qua `GET /settings` công khai |
| `settings.type = usd_rate` | Số VNĐ cho 1 USD — website /en hiện giá quy đổi `≈ $x` (chỉ để xem, PayOS vẫn thu VNĐ). Hợp lệ 10.000–100.000, ngoài khoảng website dùng 26.000. Cờ `flag_usd_rate_auto` = `'1'` thì `rates:update-usd` ghi đè mỗi sáng (xem `App\Services\UsdRateService`) |
| `orders.shipping_fee` | Phí giao đã thu (đồng), **nằm trong** `total_amount`. Quy tắc ở `App\Services\ShippingService`: **tính theo km** (xem API.md), không đo được km thì phí dự phòng (mặc định 35.000₫). Đơn cũ: 35.000₫ cố định từ 23/10/2026, 25.000₫ từ 22/10/2026, trước đó tạm tính từ 500.000₫ được miễn phí nên có thể là 0; đơn trước 28/07/2026 đều là 0 vì website chưa thu ship |
| `orders.delivery_place_id` | `ref_id` Vietmap khách chọn từ gợi ý địa chỉ (tên cột giữ từ thời Google); null = khách gõ tay hoặc đơn admin |
| `orders.delivery_distance_km` | Quãng đường (km, 2 số lẻ) đã dùng tính `shipping_fee`. **null ở đơn website = không đo được, đang thu phí dự phòng** → admin kiểm tra lại |
| `payments.method` · `proof_path` · `proof_uploaded_at` | `method`: `payos` (mặc định) \| `manual` (chuyển khoản thủ công vào thẻ Visa — `App\Services\ManualPayment`). Với `manual`, `status`: `PENDING` (chờ khách chuyển, hết hạn sau 48h qua `expired_at` → `EXPIRED`) → `REVIEW` (khách đã gửi ảnh, **không** tự hết hạn) → `PAID` (admin xác nhận) \| `REJECTED` (admin huỷ). Ảnh ở `storage/app/private/payment-proofs`, chỉ admin xem qua API. Cấu hình thẻ ở `payment_settings` key `manual_*` |
| `promo_codes` | **Mã riêng phát cho từng khách, dùng đúng 1 lần** (chiến dịch follow MXH): `code` (unique), `discount_type`, `discount_value`, `max_discount`, `channel` (facebook/tiktok/instagram/other), `issued_to`, `note`, `status`. Dấu vết lúc tiêu: `used_at`, `used_by_phone`, `used_order_id` → `orders`, `used_discount_amount`. **`used_at IS NULL` là điều kiện chặn dùng lại** (UPDATE có điều kiện trong `PromoService::burnPromoCode`, không chỉ kiểm tra ở PHP) |
| `promo_redemptions` | Mỗi lần một mã được dùng: `promo_id` (nullable — null khi là mã riêng), `promo_code_id` (nullable — null khi là thẻ ưu đãi chung), `code` chép lại, `customer_phone` (chỉ chữ số), `order_id`, `discount_amount`. Unique `(promo_id, customer_phone)` chặn thẻ ưu đãi chung bị dùng lại theo số điện thoại; các dòng mã riêng có `promo_id = NULL` nên không bị index này ràng buộc |
| `feedbacks` | Ảnh feedback khách hàng theo `placement` + `sort_order` |
| `settings` | Cấu hình site dạng key-value có phân loại: `type`, `label`, `value`, `icon`, `sort_order`, `status` |
| `contacts` / `contact_images` | Form liên hệ. `email` đã đổi thành nullable (migration `2026_07_26_000002`) |

---

## 5. Nhóm người dùng & vận hành

### `users`

Ngoài các cột Laravel chuẩn:

| Cột | Ghi chú |
|---|---|
| `full_name`, `phone`, `address`, `age` | |
| `role` | `quan_tri_vien` \| `quan_ly` \| `nhan_vien` \| `khach_hang` — **hiện chưa dùng để phân quyền** |
| `status` | |
| `is_allow_notification` | |
| `init_password` | |
| `available_days` | JSON — ngày rảnh, cho module xếp ca |
| `shift_role`, `personality_type` | Vai trò ca trực / kiểu tính cách |
| `sensitivity_level` | tinyint, mặc định 3 |
| `attendance_score` | float(3,2), mặc định 1.0 |

Nhóm 5 cột cuối phục vụ **module xếp ca trực** (`ShiftScheduleController`) — tính năng tách rời
khỏi luồng bán hàng.

### `transactions` — sổ thu chi

`type` enum `income`/`expense`, `amount` (bigint), `category`, `note`, `occurred_at` (date),
`created_by`. Có index trên `occurred_at` và `type`.

### `page_views` — thống kê truy cập tự xây

`path` (512), `referrer`, `session_id`, `is_bot`, `created_at` — tất cả đều có index.
Migration `2026_07_03_000001` bổ sung thông tin thiết bị & khu vực địa lý.

### `notifications`

Thông báo trong ứng dụng. Enum liên quan: `NotificationType`, `NotificationActionType`,
`NotificationNavigate` (trong `app/Enums/`).

---

### `workshops` · `workshop_images` · `workshop_bookings` — workshop cắm hoa

`workshops`: buổi học (`starts_at` UTC, `price`/người, `capacity`, `status` draft/open/closed, cột `*_en` cho website /en, xoá mềm). `workshop_images`: như `category_images`, gắn qua `workshop_id`; `is_banner = 1` là ảnh nền (tối đa 1/buổi), còn lại là ảnh bó hoa. `workshop_bookings`: lượt đăng ký — `status` pending/paid/cancelled/expired, `source` website/admin, `order_code` (mã PayOS, **dùng chung không gian mã với `payments.order_code`** — `PayOSService::newOrderCode()` kiểm cả hai bảng), `hold_until` (hạn giữ chỗ), `paid_at`, `checked_in_at`, `locale`. Chỗ đã chiếm = `paid` + `pending` còn trong `hold_until`.

## 6. Bảng hệ thống

`cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `sessions`,
`password_reset_tokens`, `personal_access_tokens`, và 5 bảng `oauth_*` của Passport.

`CACHE_STORE`, `SESSION_DRIVER`, `QUEUE_CONNECTION` đều mặc định là `database` — chưa dùng Redis
dù `.env` có sẵn cấu hình Redis.

---

## 7. Ghi chú về múi giờ

- `APP_TIMEZONE=UTC` — server và DB chạy UTC.
- Input giờ giao từ client là giờ Việt Nam, được chuyển đổi bằng `Core\Helpers\DateHelper::parseVnInput()`.
- FE/Admin hiển thị lại theo `Asia/Ho_Chi_Minh`.

> Đây từng là nguồn bug lệch 7 tiếng (commit `df26fbf` bên API, `b3600dd` bên FE, `15fa7c8` bên admin).
> **Mọi chỗ đọc/ghi `delivery_time` phải đi qua helper này**, đừng parse thủ công.

---

## 8. Seeder

```bash
php artisan db:seed                                    # chạy DatabaseSeeder
php artisan db:seed --class=ProductSeeder              # chạy riêng một seeder
```

| Seeder | Dữ liệu |
|---|---|
| `AdminSeeder`, `UserSuperAdminSeeder` | Tài khoản quản trị |
| `UserSeeder` | Nhân viên & khách mẫu |
| `CategorySeeder`, `TagSeeder`, `ProductSeeder`, `FlowerDataSeeder`, `IngredientSeeder` | Catalog |
| `OrderSeeder` | Đơn mẫu |
| `BlogSeeder` (+ thư mục `blog_content/`), `SiteContentSeeder` | Nội dung site |
| `EvaluateSeeder`, `ContactSeeder`, `NotificationSeeder` | Tương tác |
| `ShiftScheduleSeeder` | Dữ liệu xếp ca |

---

## 9. Nợ kỹ thuật đã ghi nhận

| Vấn đề | Ảnh hưởng |
|---|---|
| Pivot không có FK constraint | Dữ liệu mồ côi khi xoá sản phẩm/danh mục |
| `categories` thiếu `slug` | Đổi tên danh mục làm hỏng URL đã index trên Google |
| `per_page` mặc định 100000 ở 6 endpoint | Trả toàn bộ bảng trong một response — sẽ chậm dần |
| `order_status` là string tự do ở DB | Chỉ validate ở tầng ứng dụng; ghi thẳng vào DB có thể tạo trạng thái rác |
| Cột `evaluates.email` không dùng nhất quán | |

---

## Thợ cắm hoa & Telegram

| Bảng | Cột chính | Ghi chú |
|---|---|---|
| `florists` | `name`, `phone`, `telegram_chat_id`, `telegram_link_code`, `telegram_linked_at`, `min_amount`, `max_amount`, `status`, `note` | Thợ cắm hoa. **Không phải `users`** — thợ không đăng nhập admin. `min/max_amount` null = không giới hạn phía đó. |
| `florist_category` | `florist_id`, `category_id` | Thế mạnh theo danh mục (khoá chính tổ hợp). |
| `florist_material` | `florist_id`, `material_id` | Thế mạnh theo chất liệu. |
| `order_florist_offers` | `order_id`, `florist_id`, `token`, `notified_at`, `claimed_at`, `declined_at` | Phiếu mời nhận đơn. Unique `(order_id, florist_id)`. `token` 40 ký tự random là bí mật duy nhất bảo vệ trang `/tho/<token>`. |
| `telegram_settings` | `key`, `value` | `bot_token`, `group_chat_id`, `webhook_secret`. Bảng RIÊNG vì `GET /settings` là endpoint công khai. |

`orders` thêm hai cột: **`florist_id`** (null = chưa ai nhận) và **`assigned_at`**.

Enum `OrderStatus` đã có `assigned` = "Đã gán florist" từ trước khi có bảng này — lúc đó
trạng thái tồn tại nhưng không có chỗ lưu **gán cho ai**. `orders.florist_id` là mảnh
còn thiếu đó.

Không đặt FK constraint cho các cột/pivot này, theo đúng cách các pivot khác trong DB
này đang làm (`category_product`, `product_tag`, `color_tone_product`).
