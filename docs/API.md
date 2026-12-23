# Tham chiếu API — Hoa Đà Nẵng

**Base URL**: `https://api.shophoadanang.com/api/v1`
(local: `http://localhost:8000/api/v1`)

Tài liệu này được viết bằng cách đọc trực tiếp `app/Modules/*/routes.php` — là nguồn sự thật.
Khi sửa route, **cập nhật lại file này**.

---


## 1. Quy ước chung

### Ngôn ngữ thông báo lỗi

Gửi header `Accept-Language: <mã>` với `<mã>` đúng 1 trong `en`, `ko`, `zh`, `ru`, `ja`, `es` (đúng chuỗi 2 chữ, không nhận `en-US,en;q=0.9`) → thông báo lỗi nghiệp vụ/validate dành cho khách trả bằng ngôn ngữ đó (`lang/<mã>.json`), và `title` trả về từ `POST /promos/check` dùng `title_<mã>` nếu có. Không gửi hoặc giá trị khác → tiếng Việt như cũ.

**Cột dịch `<field>_<mã>`** (mã = `en|ko|zh|ru|ja|es`): mọi chỗ trước đây có `*_en` nay có thêm `*_ko`, `*_zh`, `*_ru`, `*_ja`, `*_es` — response trả đủ, `POST/PUT` nhận đủ (chuỗi rỗng = xoá bản dịch, NULL = website hiện tiếng Việt). Gồm: products (`name`, `short_description`, `description`), categories (`name`, `description`), color-tones/materials/tags (`name`), promos (`tag`, `stamp`, `title`, `description`, `cta_text`, `fine`), workshops (`title`, `summary`, `description`, `takeaway`), payment-settings/manual (`note_<mã>`). Bên dưới chỗ nào ghi `*_en` đọc là "và các mã còn lại".

### Xác thực

Endpoint có dấu 🔒 yêu cầu header:

```
Authorization: Bearer <access_token>
Accept: application/json
```

Token lấy từ `POST /auth/login`. Guard là **Passport**; middleware là `['auth', 'verified']`
— token phải hợp lệ **và** email của user phải đã xác thực.

> **Phân quyền theo `role`** (`RoleGuard`): `admin` gọi được mọi endpoint 🔒; `bien_tap` chỉ
> `POST/PUT /products`, `POST /products/{id}/ai-recipe`, `POST/PUT /ingredients` (+ `/user/info`,
> `/my-notifications`, `/user/change-password`), các endpoint 🔒 khác trả **403**. Với vai trò không phải
> admin, response bị xoá mọi khoá chứa `price` + khoá tiền, field giá/bán gửi lên bị bỏ. Khách chưa đăng nhập:
> `GET /ingredients` không trả `price`, `wastage_percent`.

### Format response

| Trường hợp | Body |
|---|---|
| Dữ liệu đơn | `{ "data": { … } }` |
| Danh sách | `{ "data": [ … ], "meta": { "current_page", "from", "last_page", "per_page", "to", "total" } }` |
| Lỗi nghiệp vụ | `{ "errors": [ { "code": 1001, "message": "…" } ] }` |
| Lỗi validate (422) | `{ "message": "…", "errors": { "field": ["…"] } }` (chuẩn Laravel) |

Key trong response được `ksort()` → luôn theo thứ tự alphabet.

### Phân trang

Mọi endpoint danh sách nhận `?page=` và `?per_page=`. Giá trị mặc định khác nhau theo module:

| Endpoint | `per_page` mặc định |
|---|---|
| `/orders` | 10 |
| `/blogs` | 12 |
| `/contacts` | 15 |
| `/transactions` | 20 |
| `/products`, `/categories`, `/ingredients`, `/color-tones`, `/evaluates`, `/users` | 100000 (thực tế = trả hết) |

> `per_page` mặc định 100000 nghĩa là các endpoint đó **trả toàn bộ bản ghi trong một response**.
> Với catalog lớn dần đây sẽ thành vấn đề hiệu năng — nên truyền `per_page` cụ thể từ client.

---

## 2. Auth — `/auth`

| Method | Endpoint | Auth | Mô tả |
|---|---|---|---|
| POST | `/auth/register` | — | Đăng ký tài khoản |
| POST | `/auth/login` | — | Đăng nhập, trả access token |
| POST | `/auth/forgot-password` | — | Gửi mail đặt lại mật khẩu |
| POST | `/auth/reset-password` | — | Đặt lại mật khẩu bằng token trong mail |

**`POST /auth/login`**

```json
{ "email": "admin@shophoadanang.com", "password": "matkhau123" }
```
Rule: `email` required|email · `password` required|min:8

Response:
```json
{ "data": { "user": { "id": 1, "name": "…", "email": "…", "role": "quan_tri_vien" },
            "token": "eyJ0eXAiOiJKV1QiLCJhbGc…" } }
```
Sai thông tin → `401` kèm `errors[].code = LOGIN_FAIL`.

---

## 3. Sản phẩm — `/products`

| Method | Endpoint | Auth | Mô tả |
|---|---|---|---|
| GET | `/products` | — | Danh sách + filter. **`price` là giá BÁN** (đã cộng bậc và/hoặc % nếu bật tăng giá — `PriceRaise`), `base_price` là giá gốc trong DB (admin sửa giá phải gửi lại theo `base_price`); `priceMin`/`priceMax`/`ordering=price` so theo giá bán. Mỗi sản phẩm (và `categories`/`color_tones`/`material` lồng bên trong) có `name_en` (tên tiếng Anh, null = chưa dịch); `search` khớp cả `name_en` của sản phẩm. `POST/PUT` của products, categories, color-tones, materials nhận `name_en` (chuỗi rỗng = xoá); categories nhận thêm `description_en` |
| GET | `/products/{id}` | — | Chi tiết sản phẩm. Người đã đăng nhập (admin) nhận thêm `florist_analysis` (phân tích bó hoa nội bộ, khách không thấy) |
| GET | `/products-tags` | — | Danh sách tag |
| POST | `/products/public` | — | **Public** — tạo sản phẩm từ trang `/hoa` |
| POST | `/products` | 🔒 | Tạo sản phẩm |
| PUT | `/products/{id}` | 🔒 | Cập nhật |
| DELETE | `/products/{id}` | 🔒 | Xoá (soft delete) |
| POST | `/products/{id}/ai-recipe` | 🔒 | Duyệt đề xuất công thức do AI đọc ảnh (`GET /products/{id}` trả `ai_recipe` cho admin). Body `{action: "apply" \| "dismiss"}`. `apply` thay TOÀN BỘ nguyên liệu của mẫu bằng danh sách đã khớp (lưu bản cũ ở `storage/app/private/ai-recipe/`) rồi tính lại giá/ẩn-hiện (`RecipePriceSync`); từ chối (400) khi đề xuất không còn ở trạng thái `pending` hoặc còn tên hoa chưa có trong `/ingredients`. `dismiss` đánh dấu bỏ qua |
| POST | `/products/export` | 🔒 | Xuất Excel |

**Query filter cho `GET /products`**

| Tham số | Ý nghĩa |
|---|---|
| `search` | Tìm theo tên sản phẩm, tên tag, tên danh mục, hoặc ID |
| `category` | Lọc theo `category_id` |
| `tag` | Lọc theo `tag_id` |
| `color_tone` | Lọc theo `color_tone_id`. Một id, hoặc nhiều id ngăn bởi dấu phẩy (`color_tone=9,1` = tông Hồng **hoặc** Đỏ) |
| `priceMin`, `priceMax` | Khoảng giá |
| `is_sellable` | `1` đang bán · `0` chưa bán. Gửi `0` vẫn lọc được (chỉ `null` bị loại) |
| `price_auto` | `1` giá tự động theo giá đề xuất · `0` giá tay (admin lọc ở danh sách sản phẩm) |
| `complex_wrap` | `1` bó/giỏ gói phức tạp (giá đề xuất cộng `complex_wrap_cost`) · `0` gói thường |
| `is_sold` | `1` hết hàng · `0` còn hàng |
| `is_new`, `is_sale` | `1`/`0` — cờ "Mới" và "Giảm giá" |
| `status` | `active` / `inactive` (khớp `LIKE`) |
| `material_id` | Một id, hoặc nhiều id ngăn bởi dấu phẩy (`material_id=2,3`) |
| `featured` | `1` = chỉ lấy mẫu đã ghim ra trang chủ (`featured_order` khác NULL). Đọc bằng `boolean()` nên `0`/rỗng đều là "không lọc" — không có cách xin riêng nhóm CHƯA ghim |
| `ordering` | `price` · `price-desc` · `popularity` · `menu_order` · `featured`. Bỏ trống = mới nhất. ⚠ `popularity` là `updated_at DESC` (**vừa sửa gần nhất**), KHÔNG phải bán chạy |
| `ingredient_id` | Chỉ lấy mẫu có loài hoa này trong công thức (`product_ingredients`) — trang chi tiết loài hoa bên admin |
| `detail_id` | Trả sản phẩm liên quan (cùng tag/danh mục với sản phẩm này) |
| `light` | `1` = bản rút gọn, chỉ đủ dựng thẻ sản phẩm (xem dưới) |
| `page`, `per_page` | Phân trang |

**Ghim mẫu ra trang chủ.** `products.featured_order` (nullable, 1–999) là vị trí ở hàng
"nổi bật" trang chủ, số nhỏ đứng trước; NULL = không ghim. Đặt qua `PUT /products/{id}`
với `featured_order` — gửi **chuỗi rỗng** để bỏ ghim (server dùng `has()` nên bỏ hẳn field
là "giữ nguyên", còn `null` bị axios cắt khỏi body). `ordering=featured` xếp mẫu ghim lên
đầu theo số, phần chưa ghim rơi xuống dưới theo `updated_at DESC`.

**Bảng size** (`products.sizes`, cây thông/tùng Noel…, `App\Services\ProductSizes`). POST/PUT
`/products` nhận `sizes: [{key?, name, dimension?, note?, extra_price}]` (tối đa 10 dòng; dòng
không tên bị bỏ; `[]` = bỏ bảng size; không gửi = giữ nguyên; `key` tự sinh nếu thiếu — gửi lại
key cũ để giỏ hàng/đơn đang trỏ vào size đó không hỏng). Response mỗi size có thêm `price` = giá
BÁN của size = `PriceRaise::apply(price + extra_price)`. Vai trò không phải admin: `extra_price`
và `price` bị ẩn, sửa bảng size thì phụ thu giữ theo key cũ (size mới = 0).

> Cột này sinh ra vì `ordering=popularity` thực chất sắp theo `updated_at`: admin sửa một
> lô sản phẩm là mặt tiền tự xáo lại theo thứ tự sửa. Trang chủ gọi `featured=1` **không kèm**
> `priceMin`/`priceMax`/`color_tone` — ghim là ý muốn rõ ràng của chủ shop, để bộ lọc "mẫu
> đẹp" loại mẫu đã ghim thì bấm ghim xong không thấy gì đổi.

> `is_sellable` KHÔNG thay thế cơ chế ẩn hàng chưa bán khỏi website — chỗ đó là
> `available=1` + cờ `settings.flag_show_unsellable` (xem `ProductVisibilityService`).
> Hai điều kiện AND với nhau, nên khách gửi `available=1&is_sellable=0` chỉ nhận về rỗng.

Mỗi sản phẩm trả kèm quan hệ: `categories`, `images`, `tags`, `ingredients`, `colorTones`.

**`light=1` — bản rút gọn cho danh sách.** Bản đầy đủ nặng ~1,4 MB với hơn 300 mẫu, phần
lớn là thứ chỉ trang chi tiết mới dùng. Gửi `light=1` thì response bỏ:

| Cấp | Bỏ đi |
|---|---|
| Sản phẩm | `description`, `additional_information`, `uuid`, `status`, `is_sellable`, `created_at`, `updated_at`, `deleted_at`, **`ingredients`** và **`bouquets`** |
| `images[]` | mọi thứ trừ `is_video`, `url`, `url_medium`, `url_thumbnail` |
| `categories[]`, `colorTones[]`, `tags[]` | `description`, `status`, `pivot`, mốc thời gian — còn `id` + `name` |
| `material` | `description`, `status`, mốc thời gian |

Giữ nguyên: `id`, `name`, `short_description`, `price`, `is_sale`, `is_new`, `is_sold`,
`lead_days`, `material_id`, `featured_order`. Bộ lọc và phân trang không đổi.

`featured_order` cố ý KHÔNG bị cắt: website dựa vào nó để tự kiểm rằng API đã hiểu
`featured=1`. Bản API chưa có tính năng ghim vẫn nhận request đó, chỉ là bỏ qua cả
`featured` lẫn `ordering=featured` rồi trả về mẫu id lớn nhất — không lỗi, không cảnh báo.
Đã đo thật trong lúc làm: trang chủ nhận nguyên 12 mẫu vừa nhập, có cả vòng hoa tang lễ.

Không gửi tham số = như cũ, nên admin không bị ảnh hưởng. Website gửi `light=1` cho **mọi**
lời gọi danh sách (`fe/services/products.js`) và chỉ dùng `GET /products/{id}` khi cần mô tả,
nguyên liệu, đánh giá — sửa danh sách trường ở trên thì phải soát lại `fe/utils/adapt.js`.

**Danh mục & tông màu là NHIỀU-NHIỀU.** `POST`/`PUT /products` nhận `categories: [id]`
và `color_tones: [id]`; server `sync()` đúng danh sách gửi lên. **Mảng rỗng = bỏ hết**,
không gửi field = giữ nguyên.

**`images` có thể chứa video.** Mỗi phần tử có cờ `is_video`; video **luôn xếp cuối
mảng** để `images[0]` luôn là ảnh — rất nhiều chỗ lấy phần tử đầu làm ảnh đại diện
(thẻ sản phẩm, og:image, JSON-LD, ảnh trong giỏ, danh sách admin). Video không có
`url_thumbnail`/`url_medium` (server không có ffmpeg để cắt khung hình).

`POST /file/upload` với `for=product` tự nhận diện video theo mime hoặc đuôi
(`mp4`, `webm`, `mov`, `m4v`) — lưu nguyên file, không đưa qua Intervention Image.
Trần dung lượng mỗi file 100MB, đúng bằng `upload_max_filesize` của PHP.
`GET /media/{path}` trả video kèm hỗ trợ HTTP Range (206) để khách tua được.

---

## 4. Đơn hàng — `/orders`

| Method | Endpoint | Auth | Mô tả |
|---|---|---|---|
| GET | `/orders/track/{uuid}` | — | **Public** — khách theo dõi đơn qua link riêng |
| POST | `/orders/custom` | — | **Public** — lên đơn custom từ trang `/len-don` |
| GET | `/orders` | 🔒 | Danh sách đơn + filter |
| GET | `/orders/{id}` | 🔒 | Chi tiết một đơn (trang chi tiết ở admin) |
| POST | `/orders` | 🔒 | Tạo đơn (admin lên tay) |
| PUT | `/orders/{id}` | 🔒 | Cập nhật đơn |
| PATCH | `/orders/{id}/status` | 🔒 | Đổi trạng thái đơn / thanh toán |
| PATCH | `/orders/{id}/info` | 🔒 | Sửa thông tin nhận hàng (tiền chỉ đổi theo `shipping_fee` nếu gửi) |
| DELETE | `/orders/{id}` | 🔒 | Xoá đơn |
| POST | `/orders/{id}/invoice?lang=` | 🔒 admin | Hoá đơn bán hàng (cấp số lần đầu, xem dưới) |
| POST | `/orders/{id}/florist-link` | 🔒 admin | Link xem đơn cho thợ `{site}/don-tho/<token>` → `{token, url}`. Lần đầu tạo, sau trả lại link cũ; body `rotate: true` = đổi link mới (link cũ 404) |

**Query filter cho `GET /orders`** (định nghĩa trong `Order/Get/GetCriteria.php`)

| Tham số | Ý nghĩa |
|---|---|
| `customer_name`, `customer_phone` | Tìm gần đúng (LIKE) |
| `product_name` | Đơn có chứa sản phẩm tên gần đúng |
| `order_status` | Lọc theo trạng thái đơn. Xem ghi chú `pending_payment` bên dưới |
| `payment_status` | `unpaid` / `prepaid` / `paid` |
| `start_date`, `end_date` | Khoảng `created_at` |
| `delivery_date` | Lọc theo ngày giao (một ngày) |
| `delivery_from`, `delivery_to` | Khoảng ngày giao — lịch đặt hoa ở admin lấy trọn kỳ đang xem một lần |
| `urgent=1` | Chỉ đơn đang xử lý và giao trong ≤12h |

Ba tham số ngày giao nhận **ngày theo lịch Việt Nam** (`YYYY-MM-DD`); server tự đổi
ranh giới ngày sang UTC trước khi lọc, nên đơn giao 7h sáng không rơi sang ngày hôm trước.

⚠️ **Đơn `order_status=pending_payment` bị LOẠI khỏi kết quả mặc định** — đó là đơn
website khách bấm thanh toán rồi bỏ ngang, chưa phải đơn thật. Muốn xem (đối soát khi
khách gọi báo "tôi chuyển khoản rồi mà không thấy đơn") thì lọc thẳng
`?order_status=pending_payment`. `GET /reports/counts` cũng không đếm loại đơn này.

Response kèm `orderItems.product.images`, `orderItems.image`, `images`, và 4 field tính sẵn:
`urgency`, `next_action`, `remaining_amount`, `paid_amount` (xem [`DATABASE.md`](DATABASE.md)).

**`POST /orders`** — mã giảm giá

Nhận `promo_code` (tuỳ chọn). **Chỉ giảm khi có mã gõ vào**: đơn admin KHÔNG tự áp
thẻ `promos.auto_apply` theo số điện thoại như `POST /checkout`, vì nhân viên lên đơn
đã chốt giá với khách rồi — hệ thống tự trừ thêm sẽ làm `total_amount` lệch số thực thu.
Mã sai/hết hiệu lực → `BusinessException`, transaction rollback, không tạo đơn.
Mã hợp lệ → trừ tiền, ghi `promo_redemptions` cùng transaction, trả kèm `promo_redemption`.

Nhận thêm (tuỳ chọn) `shipping_fee` (số nguyên ₫, cộng vào `total_amount` **sau** khi trừ mã —
mã không giảm phí ship) và `card_message` (lời chúc in thiệp, tối đa 1000 ký tự).

**`PATCH /orders/{id}/status`**
```json
{ "order_status": "delivering", "payment_status": "paid" }
```
`order_status` phải thuộc: `new`, `confirmed`, `assigned`, `preparing`, `delivering`,
`delivered`, `completed`, `cancelled`, `refunded`. `pending_payment` **không** nằm trong
danh sách này — chỉ `Checkout` đặt vào và `PaymentReconciler` gỡ ra, admin không set tay.
`payment_status` (tuỳ chọn): `unpaid`, `prepaid`, `paid`.

**`POST /orders/{id}/invoice?lang=vi|en|ko|zh|ru|ja|es`** — hoá đơn bán hàng cho khách lẻ (không phải hoá đơn VAT)

Lần đầu cấp số `HD-` + 6 chữ số (`invoices.id + 351`, hoá đơn đầu tiên HD-000352), lần sau trả lại đúng số + `issued_at`.
`lang` lạ/thiếu → `vi`. 422 nếu đơn `pending_payment`/`cancelled`/`refunded`. Tiền là số HIỆN TẠI của đơn; `total` = `orders.total_amount`.

```json
{ "number": "HD-000352", "issued_at": "…", "lang": "en",
  "shop": { "name": "Hoa Đà Nẵng", "legal_name": "HỘ KINH DOANH HOA ĐÀ NẴNG", "reg_no": "<mã số HKD>",
            "address": "…", "phone": "…", "email": "…", "website": "shophoadanang.com" },
  "order": { "id": 123, "created_at": "…", "customer_name": "…", "customer_phone": "…",
             "delivery_address": "…", "delivery_time": "…", "card_message": "…" },
  "items": [{ "name": "Red rose bouquet", "size": "M", "quantity": 1, "unit_price": 650000, "amount": 650000 }],
  "subtotal": 650000, "shipping_fee": 35000, "discount": 97500, "promo_code": "MA15",
  "total": 587500, "paid": 587500, "remaining": 0,
  "payment": { "method": "payos|paypal|manual|other", "usd": "21.16|null", "status": "paid" },
  "amount_in_words": "Five hundred eighty-seven thousand five hundred dong",
  "track_url": "https://shophoadanang.com/en/don-hang/<uuid>" }
```

`items[].name` theo `name_<mã>` của sản phẩm, thiếu bản dịch / món tự nhập thì giữ tên gốc. `amount_in_words` chỉ `vi`, `en` (khác → `null`).

**`PATCH /orders/{id}/info`** — sửa thông tin nhận hàng của đơn đã tạo

```json
{ "customer_name": "Chị Lan", "customer_phone": "0905123456",
  "delivery_address": "12 Bạch Đằng, Hải Châu, Đà Nẵng",
  "delivery_time": "2026-08-10 15:30",
  "note": "Giao trước 9h", "card_message": "Chúc mừng sinh nhật!",
  "bouquet_quantity": 2, "shipping_fee": 13000 }
```

Chỉ ghi đúng các field trên. **Không** đụng `deposit_amount`, `order_items`, hay lượt
dùng mã giảm giá. `shipping_fee` tuỳ chọn: có gửi và khác số cũ thì ghi phí mới và
`total_amount` cộng/trừ **đúng phần chênh lệch** (giảm giá, giá hoa đã chốt giữ nguyên).
Không gửi → tiền không đổi.

> ⚠️ Đừng dùng `PUT /orders/{id}` cho việc này. Nó dựng lại toàn bộ `order_items`
> và tính lại `total_amount` từ giá sản phẩm hiện tại — sửa mỗi địa chỉ giao là
> tổng đơn nhảy về giá gốc, mất sạch giảm giá / phí ship / tiền cọc đã chốt. Nó
> cũng bắt buộc `items.*.product_id` nên đơn custom không sửa được. Admin không
> gọi endpoint này.

`delivery_time` là **giờ Việt Nam** dạng `YYYY-MM-DD HH:mm`, server đổi sang UTC
qua `DateHelper::parseVnInput`.

**`POST /orders/custom`** — lên đơn tại quầy

```json
{
  "customer_name": "Chị Lan",
  "customer_phone": "0905123456",
  "delivery_address": "12 Bạch Đằng, Hải Châu, Đà Nẵng",
  "delivery_time": "2026-08-01 09:00",
  "total_amount": 850000,
  "deposit_amount": 200000,
  "bouquet_quantity": 1,
  "payment_status": "prepaid",
  "note": "Giao trước 9h sáng",
  "card_message": "Chúc mừng sinh nhật!",
  "images": ["<uuid-anh-da-upload>"],
  "items": [
    { "name": "Hoa hồng đỏ", "quantity": 20,
      "bouquet": [{ "name": "Hoa baby", "quantity": 5 }] }
  ]
}
```

Ràng buộc: `customer_phone` khớp `Core\Helpers\PhoneHelper::REGEX` — số VN 9–15 chữ số hoặc số quốc tế `+` + 8–15 chữ số (khoảng trắng/chấm/gạch tự bỏ, `00` → `+`; lưu dạng gọn, vd `+85298159195`) · `items` ít nhất 1 phần tử ·
`images` tối đa 6, mỗi phần tử là `uuid` đã tồn tại trong `order_images`.

> Tên hoa mới trong `bouquet` được `firstOrCreate` vào bảng `ingredients` để lần sau gợi ý sẵn.

**`GET /orders/track/{uuid}`** — không cần auth, `uuid` là UUID v4 của đơn.

Shop gửi chính link `/don-hang/{uuid}` cho **thợ làm hoa** (luồng `/tho/{token}` chưa dùng),
nên ngoài phần cho khách còn trả: `customer_phone`, `delivery_time_vn` (`Y-m-d H:i` giờ VN),
`note` (ghi chú của shop — **khách cũng thấy**, đừng ghi chuyện nội bộ vào đây),
`images[].url_medium`, và mỗi `items[]` có `images[]` (`{medium, full}`, mọi ảnh mẫu, bỏ
video). `items[].image` (thumbnail ảnh đầu) giữ nguyên cho client cũ. **Cố ý không trả
công thức hoa** (`ingredients`) — chủ shop không muốn khách thấy; thợ xem ở `/tho/{token}`.

Trả `total_amount`, `deposit_amount`, `paid_amount`, `remaining_amount`. Trang khách xem
phải hiển thị theo **`paid_amount`**, không phải `deposit_amount`: đơn cọc 400k rồi trả nốt
vẫn giữ `deposit_amount = 400.000` mãi mãi, khoe con số đó cạnh trạng thái "Đã thanh toán đủ"
làm khách tưởng shop chưa ghi nhận phần còn lại.

---

## 5. Đặt hàng & thanh toán

| Method | Endpoint | Auth | Mô tả |
|---|---|---|---|
| POST | `/checkout` | — | Khách đặt hàng từ website. Nhận thêm `delivery_place_id` (tuỳ chọn) để tính phí ship theo km |
| GET | `/shipping/suggest?text=` | — | Gợi ý địa chỉ (Vietmap Autocomplete v4, `text` ≥ 3 ký tự, throttle 60/phút/IP) → `[{ref_id, name, address, display}]`; `[]` khi chưa có key / lỗi / chạm trần ngày |
| POST | `/shipping/quote` | — | Báo phí ship theo km cho `place_id` (= `ref_id` Vietmap) hoặc `address`, kèm `items` để chọn xe máy/ô tô theo tạm tính (throttle 20/phút/IP) |
| GET | `/payments/methods` | — | `{payos, manual, paypal, paypal_fee: {percent, fixed, fx}}` — `paypal` = đã cấu hình `PAYPAL_CLIENT_ID`/`PAYPAL_SECRET`; `POST /checkout` nhận `payment_method: paypal` → chốt số USD hoà vốn sau phí PayPal (`PayPalService::quote`: `(VNĐ ÷ usd_rate ÷ (1 − fx) + fixed) ÷ (1 − percent)`), trả `payment_method: 'paypal'`, `amount_usd` (tổng), `base_usd` (giá đơn quy USD), `fee_usd` (phí PayPal), website chuyển sang `/don-hang/{order_uuid}` (có nút PayPal; `GET /orders/track/{uuid}` thêm `payment.paypal {client_id, currency, amount, base, fee}` khi còn chờ). **Chuyển khoản thủ công đã gỡ (05/12/2026)**: `manual` luôn `false`, `POST /checkout` chỉ nhận `payment_method: payos|paypal` (gửi `manual` → 422). Đơn thủ công cũ vẫn xử lý được qua các endpoint `manual-payments` của admin |
| POST | `/orders/track/{uuid}/payment-proof` | — | Khách tải ảnh xác nhận chuyển khoản (multipart `file`, ảnh/PDF ≤ 10MB, throttle 10/phút). Payment PENDING/REVIEW → REVIEW, báo nhóm Telegram. `GET /orders/track/{uuid}` có thêm `payment {method, status, order_code, amount, proof_uploaded_at, expires_at, instructions}` — `instructions` (số thẻ…) chỉ có khi đơn còn chờ chuyển khoản |
| POST | `/orders/track/{uuid}/paypal/order` | — | **PayPal** (throttle 20/phút): tạo đơn PayPal với số USD server đã chốt lúc `POST /checkout` (`payments.charged_amount`), trả `{id, status: 'CREATED'}` cho PayPal JS SDK. Chỉ khi payment `method=paypal`, `PENDING`, đơn `pending_payment`. Đã có đơn PayPal trước đó thì **hỏi PayPal đơn cũ trước**: đã thu → ghi nhận, trả `{status: 'PAID'}` (không có `id`); đã duyệt chưa thu → capture đơn cũ; không hỏi được → 400 (không tạo đơn mới để khỏi trừ tiền hai lần) |
| POST | `/orders/track/{uuid}/paypal/capture` | — | **PayPal**: body `{paypal_order_id}` (phải trùng `payments.provider_order_id`). Server capture, kiểm `custom_id` = order_code, USD và số tiền khớp → `PaymentReconciler::markPaid`. Trả `{status: 'PAID'}` hoặc `{status: 'FAILED', issue}` (`INSTRUMENT_DECLINED` = thẻ bị từ chối, SDK cho chọn lại; `NETWORK` = capture không có phản hồi và hỏi lại cũng không được — lần bấm sau `paypal/order` sẽ đối soát). Capture mất kết nối thì server hỏi lại đơn PayPal, đã thu → `PAID`. Gọi lại khi đã PAID → `PAID` |
| GET/PUT | `/payment-settings/manual` | 🔒 | Cấu hình chuyển khoản thủ công `{enabled, card_number, card_holder, bank_name, note, note_en}` — `note` ghi chú cho khách bản tiếng Việt, `note_en` bản /en (trống thì website dùng `note`) (bảng `payment_settings`, không công khai) |
| GET | `/payments/manual?status=` | 🔒 | Danh sách chuyển khoản thủ công (`REVIEW` mặc định · `PENDING` · `PAID` · `REJECTED` · `EXPIRED` · `all`) + `counts` |
| GET | `/payments/manual/{orderCode}/proof` | 🔒 | Ảnh xác nhận (file, không qua `/media` công khai) |
| POST | `/payments/manual/{orderCode}/confirm` · `/reject` | 🔒 | Xác nhận → `PaymentReconciler::markPaid` (đơn lên `new`, mời thợ). Huỷ → `markCancelled('REJECTED')`, nhả mã giảm giá |
| POST | `/payments/create` | — | Tạo link/QR thanh toán PayOS |
| GET | `/payments/{orderCode}/status` | — | Hỏi PayOS trạng thái **và ghi luôn vào DB** (payment `method=paypal` thì trả thẳng trạng thái trong DB, không hỏi PayOS) |
| POST | `/payments/webhook` | — | PayOS callback (không auth theo thiết kế) |
| GET | `/payment-settings` | 🔒 | Đọc cấu hình PayOS |
| PUT | `/payment-settings` | 🔒 | Cập nhật cấu hình PayOS |
| POST | `/payment-settings/webhook` | 🔒 | Đăng ký URL webhook với PayOS |

**Ghi nhận đã thanh toán — hai đường, cùng một logic**

`App\Services\PaymentReconciler` là nơi duy nhất đổi `orders.payment_status` và
`payments.status`. Hai đường gọi vào nó:

1. `POST /payments/webhook` — đường chính, nhưng **PayOS chỉ gọi về URL đã đăng ký**.
2. `GET /payments/{orderCode}/status` — lưới an toàn, luôn chạy vì PayOS chuyển khách
   về `return_url` (trang `/thanh-toan/ket-qua`) và trang đó gọi endpoint này.

Đơn có `deposit_amount` nhỏ hơn `total_amount` → `prepaid`, còn lại → `paid`.
Reconciler **không hạ cấp** trạng thái đã có (đơn admin đã đánh `paid` bằng tiền
mặt thì webhook cọc về sau không kéo ngược lại thành `prepaid`).

**`POST /payment-settings/webhook`** — body `{"webhook_url": "https://..."}` (bỏ trống
thì lấy từ `payment_settings.webhook_url` / `config('payos.webhook_url')`). PayOS gọi
thử URL ngay lúc đăng ký nên URL phải là **https** và phải trả 200. Bấm lại mỗi khi
đổi tên miền hoặc đổi Client ID / API Key. Màn `/payment` bên admin có nút này.

**`POST /checkout`**

```json
{
  "customer_name": "Nguyễn Văn A",
  "customer_phone": "0905123456",
  "delivery_address": "12 Bạch Đằng, Hải Châu, Đà Nẵng",
  "delivery_time": "2026-08-01 09:00",
  "card_message": "Chúc mừng sinh nhật!",
  "items": [ { "product_id": 12, "quantity": 2, "size": "m1" } ]
}
```

`items[].size` = `key` của size, **bắt buộc khi mẫu có bảng size** (thiếu → 400 "Vui lòng chọn
size…", size đã bị xoá → 400 "Size bạn chọn… không còn"); mẫu không size thì bỏ qua. Giá dòng
tính theo size, `order_items.size` lưu ảnh chụp `{key, name, dimension, extra_price}`. Cùng quy
tắc ở `POST /promos/check` và `PUT /orders/{id}` (admin gửi lại `size` của dòng cũ, không gửi là
mất size). `GET /orders/track/{uuid}`, `GET /florist-orders/{token}`, `GET /orders/{id}` trả
`items[].size` / `order_items[].size`.

Server **tự tính tiền**, bỏ qua mọi giá client gửi:

```
subtotal = Σ (products.price × quantity)      ← giá lấy từ DB
discount = thẻ ưu đãi hợp lệ, xem mục Ưu đãi  ← gõ mã, hoặc tự áp theo SĐT
shipping = phí theo km (ShippingService, xem "Phí giao tính theo km" bên dưới)
total    = max(2000, subtotal − discount) + shipping
```

Response:

```json
{ "data": { "order_id": 123, "order_uuid": "…", "order_code": 1785428869060,
            "checkout_url": "https://pay.payos.vn/…", "qr_code": "…",
            "total": 640000, "shipping": 0, "deposit": 0,
            "amount_due": 640000, "remaining": 640000 } }
```

`order_uuid` là link theo dõi đơn (`/don-hang/{uuid}`) — FE lưu lại trên máy khách
trước khi chuyển sang PayOS. **Không có endpoint nào tra uuid từ `order_code`**:
`order_code` là mốc thời gian, đoán được, tra ra uuid là lộ thông tin khách.

Đơn được tạo với **`order_status=pending_payment`**, `payment_status=unpaid`,
`created_by=Website` — tức là ĐÃ có dòng trong `orders` nhưng **chưa phải đơn thật**:
nó bị ẩn khỏi `GET /orders` và `GET /reports/counts`, không mời thợ, không vào doanh số.

Đơn chỉ "lên" khi tiền về: `PaymentReconciler::markPaid()` đẩy `pending_payment → new`
rồi mới `InviteFloristsJob`. Khách bấm "Huỷ" ở màn PayOS → `markCancelled()` nhả lại mã
giảm giá, đơn **ở nguyên `pending_payment`** (không đổi sang `cancelled`, để nó không
hiện lại ở danh sách admin). Khách đóng tab không báo về thì lệnh `orders:expire-pending`
(chạy hàng giờ) dọn nốt khi link PayOS hết hạn.

**`POST /payments/create`**

```json
{ "order_id": 123, "amount": 680000, "description": "DH123",
  "items": [ { "name": "Bó hồng đỏ", "quantity": 1, "price": 680000 } ] }
```
Ràng buộc: `amount` ≥ 2000 · `description` **tối đa 25 ký tự** (giới hạn của PayOS).

---

## 5a. Workshop cắm hoa — `/workshops`

Thu **đủ** học phí qua PayOS mới giữ chỗ, không hoàn tiền. Logic: `App\Services\WorkshopBookingService`.

| Method | Path | Auth | Mô tả |
|---|---|---|---|
| GET | `/workshops` | — | Buổi `open` chưa diễn ra, sớm nhất trước. Mỗi buổi: `slug`, `title`/`title_en`, `summary(_en)`, `description(_en)` (chữ thường, mỗi dòng một đoạn), `takeaway(_en)`, `location`, `starts_at` (UTC), `duration_minutes`, `price` (/người), `capacity`, `seats_left`, `status`, `bookable`, `images[]` (ảnh bó hoa), `banner` (`{uuid,url,url_medium,url_thumbnail}` hoặc `null` — nền mờ phía sau tấm vé). Admin đăng nhập gửi `?all=1` → mọi buổi (cả nháp, đã qua) kèm `paid_seats`, `revenue` |
| GET | `/workshops/{slug}` | — | Chi tiết (bản nháp trả 404) |
| POST | `/workshops/{slug}/bookings` | — (throttle 10/phút) | `{name, phone, email?, quantity (1–10), note?}` → `{uuid, checkout_url, order_code, amount}`. Giữ chỗ 15 phút (link PayOS hết hạn cùng lúc). Hết chỗ / ngừng nhận → 422. returnUrl/cancelUrl của PayOS = `SITE_URL[/en]/workshop/dat-cho/{uuid}` |
| GET | `/workshop-bookings/{uuid}` | — | Trang xác nhận: `code` (WS00012), `name`, `quantity`, `amount`, `status` (`pending`/`paid`/`cancelled`/`expired`), `checkout_url` (còn giữ chỗ), `workshop`. Lượt `pending` → server tự hỏi PayOS và ghi nhận |
| POST | `/workshops` | 🔒 | Tạo buổi. `starts_at` giờ VN không kèm múi giờ (parseVnInput), `images` = uuid ảnh tải bằng `POST /file/upload` `for=workshop`, `banner` = uuid một ảnh (cùng cách tải) hoặc `null` để bỏ. Slug tự sinh `ten-buoi-ddmmyyyy` |
| PUT | `/workshops/{id}` | 🔒 | Sửa (gửi field nào sửa field đó). `status`: `draft`/`open`/`closed`. `slug?` đổi đường dẫn `/workshop/{slug}` (`a-z0-9-`, duy nhất; link cũ sẽ 404) |
| DELETE | `/workshops/{id}` | 🔒 | Xoá mềm |
| GET | `/workshops/{id}/bookings?all=` | 🔒 | Học viên (mặc định chỉ `paid`; `all=1` kèm lượt bỏ dở) |
| POST | `/workshops/{id}/bookings/manual` | 🔒 | Shop tự thêm học viên đã thu ngoài: `{name, phone, quantity, amount?, email?, note?}` → `paid`, `source=admin`, không chặn số chỗ |
| PUT | `/workshop-bookings/{bookingId}/check-in` | 🔒 | `{checked_in: bool}` |

Tiền về đi qua `PaymentReconciler` như đơn hoa (webhook + `GET /payments/{orderCode}/status`): mã thuộc `workshop_bookings` thì chuyển cho `WorkshopBookingService::markPaid()` → báo nhóm Telegram. `workshops:expire-holds` (15 phút/lần) chỉ đổi lượt quá hạn sang `expired` cho gọn — số chỗ đã tự bỏ qua lượt hết hạn.

## 5b. Thợ cắm hoa & Telegram

| Method | Endpoint | Auth | Mô tả |
|---|---|---|---|
| GET | `/florists` | 🔒 | Danh sách thợ (kèm `dang_lam_count`, `telegram_linked`, `telegram_link_code`) |
| GET | `/florists/{id}` | 🔒 | Chi tiết một thợ |
| POST/PUT/DELETE | `/florists[/{id}]` | 🔒 | CRUD. Body: `name`, `phone`, `min_amount`, `max_amount`, `status`, `note`, `categories[]`, `materials[]` |
| POST | `/orders/{id}/invite-florists` | 🔒 | Mời lại thợ cho đơn chưa ai nhận |
| GET | `/florist-orders/{token}` | — | **Trang của thợ** — chi tiết đơn + thành phần hoa |
| GET | `/florist-view/{token}` | — | **Link xem đơn chung cho thợ** (`orders.florist_view_token`, trang `/don-tho/<token>`): `{order: {id, giờ giao, địa chỉ, tên + SĐT người nhận, lời thiệp, ghi chú, ảnh khách gửi, items[ảnh, size, SL, thành phần]}, cancelled}` — KHÔNG có tiền, thanh toán, tình trạng, uuid. Throttle 60/phút |
| POST | `/florist-orders/{token}/claim` | — | Thợ bấm nhận đơn |
| POST | `/florist-orders/{token}/decline` | — | Thợ báo không nhận |
| PATCH | `/florist-orders/{token}/status` | — | Thợ đổi tiến độ (`preparing`/`delivering`/`delivered`) |
| GET/PUT | `/telegram-settings` | 🔒 | Cấu hình bot. GET **che** `bot_token`/`webhook_secret` thành `••••••••` |
| POST | `/telegram-settings/webhook` | 🔒 | Đăng ký webhook với Telegram |
| POST | `/telegram/webhook` | — | Telegram gọi về. Chặn bằng header `X-Telegram-Bot-Api-Secret-Token` |

**Ghép thợ với đơn** — `App\Services\FloristMatcher`, ba tiêu chí cùng lúc:

1. **Danh mục** — giao giữa `florist_category` và danh mục của các sản phẩm trong đơn.
2. **Chất liệu** — giao giữa `florist_material` và `products.material_id`.
3. **Giá trị đơn** — `orders.total_amount` nằm trong `[min_amount, max_amount]`.

**Tiêu chí để trống = không kén.** Thợ chưa tick danh mục nào thì nhận mọi kiểu hoa;
chưa đặt khoảng giá thì nhận mọi mức giá. Làm ngược lại thì thợ mới tạo sẽ không bao
giờ được mời và không ai hiểu vì sao.

**Luồng mời — ai nhận trước được**

`FloristDispatcher::moiNhanDon()` tạo một dòng `order_florist_offers` cho **mỗi** thợ
khớp, mỗi dòng một `token` 40 ký tự riêng, rồi bắn Telegram kèm link
`{site}/tho/{token}`. Token vừa xác định đơn vừa xác định người xem — nên bấm nhận là
biết ai nhận. Không thợ nào khớp (hoặc không gửi được cho ai) thì bắn vào nhóm dự phòng.

Kích hoạt ở hai chỗ:
- **Đơn website**: trong `PaymentReconciler::markPaid()` — chỉ mời **sau khi tiền về**,
  vì đơn website sinh ra `unpaid` và khách bỏ giữa đường thì thợ nhận toàn đơn ma.
- **Đơn admin lên tay**: `Order/Store/StoreFeature` mời ngay khi tạo (nhân viên đã chốt
  với khách qua điện thoại).

Cả hai đều qua `InviteFloristsJob` (queue `database`) để Telegram chậm/lỗi không kéo
theo lỗi thanh toán.

**Tranh chấp khi hai thợ bấm cùng lúc** — `FloristClaimService::nhan()` dùng
`UPDATE orders SET florist_id=? WHERE id=? AND florist_id IS NULL`; chỉ request làm đổi
đúng 1 dòng là người thắng. Đừng thay bằng `if ($order->florist_id === null)` rồi update
— giữa hai câu lệnh có khoảng trống để request kia chen vào và **cả hai** đều tưởng
mình thắng. Cùng nguyên tắc với `PromoService`.

**Kết nối Telegram cho thợ** — Telegram không cho tra `chat_id` từ số điện thoại, và bot
không được nhắn trước cho người chưa từng nhắn cho nó. Nên: tạo thợ → server sinh
`telegram_link_code` 6 số → thợ gửi mã đó cho bot → webhook khớp mã, lưu `chat_id`, xoá
mã. Không có đường nào ngắn hơn.

---

## 6. Danh mục, tông màu, nguyên liệu

| Method | Endpoint | Auth | Mô tả |
|---|---|---|---|
| GET | `/categories` · `/categories/{id}` | — | Danh mục |
| POST/PUT/DELETE | `/categories`, `/categories/{id}` | 🔒 | CRUD |
| PATCH | `/categories/{id}/status` | 🔒 | Bật/tắt hiển thị |
| POST | `/categories/export` | 🔒 | Xuất Excel |
| GET | `/color-tones` · `/color-tones/{id}` | — | Tông màu |
| POST/PUT/DELETE | `/color-tones`, `/color-tones/{id}` | 🔒 | CRUD |
| PATCH | `/color-tones/{id}/status` | 🔒 | Bật/tắt |
| GET | `/ingredients` · `/ingredients/{id}` | — | Nguyên liệu (loại hoa, lá, phụ kiện). Lọc (rỗng = không lọc): `name`, `kind` (`hoa`\|`la`\|`phu_kien`), `in_stock`, `has_price`, `is_fragile`, `is_container` (`1`/`0`), `wastage` (`custom`\|`default`), `has_image` (`1`/`0`), `used` (`1` có mẫu chưa xoá dùng / `0`). `sort`: `name`\|`price_asc`\|`price_desc`\|`newest`\|`most_used` (mặc định theo id). Mỗi dòng có `products_count` = số mẫu chưa xoá đang dùng |
| GET | `/flower-sources` | — | Mối sỉ hoa (nguồn nhập: Zalo/Facebook). Mặc định chỉ trả `status=active`; admin thêm `?all=1` để thấy cả `inactive`. Mỗi dòng: `name`, `platform` (`zalo`\|`facebook`), `address`, `note`, `status`, `ingredients_count` |
| POST/PUT/DELETE | `/flower-sources`, `/flower-sources/{id}` | 🔒 admin | CRUD. Body: `name` (duy nhất), `platform`, `address` (≤500, rỗng được), `note` (ghi chú tự do, rỗng được), `status`. Loài hoa gắn mối sỉ qua `flower_source_id` + `last_updated_at` (giờ VN) ở `POST/PUT /ingredients`, chỉ admin thấy/sửa |
| POST | `/quick-price` | ⚠public | Trang `/tinh-gia-nhanh` (không đăng nhập). Multipart `image` (jpg/png/webp ≤10MB). Throttle 30 lượt/giờ/IP + trần `QUICK_PRICE_DAILY_LIMIT` (300)/ngày toàn hệ thống (429). Ảnh thu nhỏ 1600px để tạm ở `tmp/quick-price/`, job xoá ngay khi xong. Trả `{token, status:"pending"}` |
| GET | `/quick-price/{token}` | ⚠public | `{status: pending\|done\|failed, result?, error?}`; `result`: `components[{name,quantity,unit,is_new}]`, `price` (giá bán đề xuất, null nếu chưa tính được), `partial` (có loài chưa có giá nên giá chưa đủ), `missing[]`. Cố ý KHÔNG trả giá nhập/chi phí từng loài. Hết hạn sau 30 phút |
| POST | `/quick-price/calculate` | ⚠public | Tính lại giá từ thành phần người dùng đã sửa tay — KHÔNG gọi AI, không tính vào trần ngày. Body `{components:[{name, quantity(1–1000), unit?}]}` (1–30 dòng). Tên khớp kho theo tên/tên gọi khác, tên lạ vào `missing`. Trả cùng dạng `result` ở trên. Throttle 120/phút |
| GET | `/quick-price/ingredients` | ⚠public | Gợi ý tên loài cho ô thêm thành phần: `[{name, unit}]`, bỏ phụ kiện, KHÔNG có giá. Throttle 60/phút |
| POST | `/product-ai-analyses` | 🔒 | Bắt đầu cho AI đọc ảnh ở form sản phẩm. Body `{image_uuid}` (uuid ảnh đã upload). Chạy nền, trả `{token, status:"pending"}`. Giới hạn 10 lượt/phút/người |
| GET | `/product-ai-analyses/{token}` | 🔒 | Kết quả: `{status: pending\|done\|failed, result?, error?}`. `result`: `recipe[{id\|null,name,quantity,unit,aliases}]` (id null = loài chưa có, tạo khi lưu sản phẩm), `name`, `short_description`, `description`, `translations{<field>_<mã>}`, `category_ids`, `color_tone_ids`, `material_id`. Không ghi DB. Hết hạn sau 1 giờ |
| POST/PUT/DELETE | `/ingredients`, `/ingredients/{id}` | 🔒 | CRUD. Sửa giá/loại/dễ dập hoặc xoá loài hoa sẽ đồng bộ ngay giá (mẫu bật `price_auto`) + ẩn/hiện các mẫu dùng loài đó. Nhận thêm `kind` (`hoa`\|`la`\|`phu_kien`) và `is_fragile` (hoa dễ dập) cho giá đề xuất, `aliases` (tên gọi khác, cách nhau dấu phẩy — AI/form sản phẩm khớp loài theo cả tên này); tạo mới không gửi `kind` thì model tự đoán theo tên |
| GET | `/price-suggestions` | 🔒 | Giá bán đề xuất của MỌI sản phẩm (`App\Services\SuggestedPrice`, tham số ở `config/pricing.php`), tính ngay lúc gọi: `{items, counts, config, categories, price_raise}`. `config` = `config/pricing.php` với `labor_tiers` + công thức A–F (`multipliers {a,b,c,d}`, `bag_card_cost`, `platform_percent`, `markup_percent`, `complex_wrap_cost`) + `markup_tiers` [[chi phí từ, %], ...] admin đã sửa (`App\Services\PricingConfig`). `categories` = `[{id, name, accessory_cost}]`. `counts`: `ok`, `below`, `above` (bán cao hơn đề xuất, bỏ giá tạm), `missing_price`, `no_recipe`, `out_of_stock` (mẫu có loài hoa hết hàng), `auto` (mẫu bật giá tự động). Mỗi item: `price_auto`; `out_of_stock` = tên loài hoa đang hết hàng trong công thức; `hidden_reason`; `status` `ok`\|`missing_price` (kèm `missing`: tên nguyên liệu giá 0/đã xoá)\|`no_recipe`; `current_price` = giá khách trả (sau tăng giá), `base_price` = `products.price`; khi `ok` có `flower_cost`, `flower_cost_wastage` (A), `labor` (B), `accessory_cost` (C = `recipe_accessory` + `category_accessory` + `complex_wrap_cost`; mỗi item có `complex_wrap`), `material` (D túi + thiệp), `cost_total` (A–D sau hệ số nhân), `platform_fee` (E = cost_total × E%), `markup` (F = cost_total × F%), `suggested_price`, `diff`, `diff_percent`, `below_suggested`, `apply_base_price`/`apply_sell_price` (giá gốc sẽ ghi và giá khách sẽ trả nếu áp) |
| POST | `/price-suggestions/apply` | 🔒 | `{product_ids: [..]}` — ghi `apply_base_price` vào `products.price` (tính lại ở server, không chạm `updated_at`), mỗi mẫu một dòng `product_price_logs`. Trả `{applied, skipped}` (`skipped.reason`: `missing_price`\|`no_recipe`\|`unchanged`\|`not_found`) |
| PUT | `/price-suggestions/labor-tiers` | 🔒 | `{tiers: [{from, labor}, ..]}` — bậc công thợ theo tiền hoa sau hao hụt (1–8 bậc, số nguyên ≥ 0, mức `from` không trùng, bắt buộc có bậc `from = 0`). Lưu settings `flag_pricing_labor_tiers`; sai → 422. Đang bật tự cập nhật thì đồng bộ cả bảng. Trả `{labor_tiers, sync}` |
| PUT | `/price-suggestions/markup-tiers` | 🔒 | `{tiers: [{from, percent}, ..]}` — markup F (% CỘNG THÊM trên chi phí) theo bậc TỔNG CHI PHÍ A–D sau hệ số nhân (1–8 bậc, bắt buộc bậc `from = 0`, `percent` nguyên 0–300). Lưu settings `flag_pricing_markup_tiers`; chưa lưu thì coi như `[[0, markup_percent]]`. Sai → 422. Đồng bộ ngay mẫu giá tự động. Trả `{markup_tiers, sync}`. Mỗi item giá đề xuất có thêm `markup_percent` (bậc đã áp) |
| PUT | `/price-suggestions/formula` | 🔒 | Công thức A–F, gửi khoá nào sửa khoá đó: `{multipliers?: {a,b,c,d} (% 0–500), bag_card_cost? (₫), platform_percent? (E, % cộng trên chi phí, 0–100), markup_percent? (F khi chưa có bậc, 0–300), complex_wrap_cost? (₫ phí gói phức tạp, cộng vào C của mẫu bật `complex_wrap`)}`. Giá = (A+B+C+D sau hệ số) × (100% + E + F). Lưu settings `flag_pricing_formula`; sai → 422. Đồng bộ ngay các mẫu giá tự động. Trả `{config, sync}` |
| PUT | `/price-suggestions/category-accessories` | 🔒 | `{items: [{category_id, accessory_cost}]}` — phụ kiện tự cộng (C) cho mẫu thuộc danh mục (giấy gói / giỏ / kệ…), lưu `categories.accessory_cost`. Đồng bộ ngay các mẫu giá tự động. Trả `{sync}` |
| PUT | `/price-suggestions/auto` | 🔒 | `{product_ids[], enabled}` — bật/tắt **giá tự động theo giá đề xuất** cho từng mẫu (`products.price_auto`, `App\Services\RecipePriceSync`). Bật thì đổi giá ngay; trả `{price_auto, sync {updated, hidden[], shown[]}}`. Form sản phẩm cũng gửi được `price_auto` qua POST/PUT `/products` |
| GET | `/price-suggestions/logs?product_id=&per_page=` | 🔒 | Lịch sử áp dụng (phân trang), kèm `product_name`, `user_name` |

---

## 7. Nội dung & tương tác khách hàng

| Method | Endpoint | Auth | Mô tả |
|---|---|---|---|
| GET | `/blogs` | — | Danh sách bài viết (`search`, `status`, `category`) — theo ngôn ngữ, xem ghi chú dưới |
| GET | `/blogs/{slug}` | — | Chi tiết bài viết theo slug (tiếng Việt: slug hoặc id) |
| GET | `/blog-image/{uuid}` | — | Lấy ảnh bài viết |
| POST/PUT/DELETE | `/blogs`, `/blogs/{id}` | 🔒 | CRUD bài viết |
| POST | `/contacts` | — | **Public** — khách gửi liên hệ. Gửi mail + báo nhóm Telegram (`telegram_settings.group_chat_id`, qua queue; ảnh đính kèm gửi thẳng vào nhóm, lỗi thì gửi link); `topic` chỉ hiện trong tin Telegram, không lưu. Bắt buộc `name` (≤255), `phone` (≤50); tuỳ chọn `message` (≤5000), `topic`, `images` (≤4 uuid). Giới hạn theo IP: 5 lượt/phút, 20 lượt/giờ (429) |

> **Blog đa ngôn ngữ** (`App\Services\BlogLocalizer`, bảng `blog_translations`). Ngôn ngữ theo header
> `Accept-Language: en|ko|zh|ru|ja|es` (thiếu/khác → tiếng Việt). Mỗi bài trả thêm:
> `locale` (`vi` hoặc mã), `alternates` (`{vi: slug, en: slug, …}` — chỉ ngôn ngữ đã có bản), `alternates_updated`
> (cùng khoá, ngày cập nhật ISO của từng bản — sitemap dùng làm `lastmod`),
> `meta_title`, `meta_description`, `keywords` (**mảng**, từ khoá chính đầu tiên), `faq` (`[{q,a}]` hoặc null).
> - Bài **nháp** chỉ admin thấy: khách nhận 404 ở chi tiết, danh sách luôn chỉ có bài đã xuất bản (tham số `status` chỉ có tác dụng với admin).
> - Tiếng Việt: mọi bài đã xuất bản, dữ liệu như cũ.
> - Ngôn ngữ khác: `GET /blogs` chỉ trả bài **có bản** ngôn ngữ đó, `title/slug/excerpt/content/meta_*/keywords/faq`
>   lấy từ bản dịch; `search` tìm trong tiêu đề bản dịch. `GET /blogs/{slug}` tra slug bản dịch; gọi bằng slug
>   tiếng Việt hoặc slug ngôn ngữ khác của bài có bản này → 200 kèm `redirect_slug` (website 301 sang đó; slug thuộc nhiều bài ở các ngôn ngữ khác nhau → 404);
>   bài không có bản ngôn ngữ này → 404.
> - `POST/PUT /blogs` (🔒 admin) nhận thêm `meta_title` (≤70), `meta_description` (≤170), `keywords` (chuỗi, cách nhau dấu phẩy),
>   `faq` (`[{q,a}]`, ≤10), và `translations: {en: {title, slug?, excerpt, content, meta_title, meta_description, keywords, faq} | null, …}`
>   (chỉ mã `en/ko/zh/ru/ja/es`, mã lạ → 422). `null` = xoá bản đó; slug rỗng ở bản đã có = giữ slug cũ; mã không gửi = giữ nguyên (PUT không gửi
>   `translations` thì không đụng bản dịch). Slug trống → sinh từ tiêu đề; trùng trong cùng ngôn ngữ → thêm `-2`, `-3`…
>   Response (và `GET /blogs/{id}` khi người gọi là admin) có thêm `translations` dạng trên (`keywords` là chuỗi).

| Method | Endpoint | Auth | Mô tả |
|---|---|---|---|
| GET | `/contacts` · `/contacts/{id}` | 🔒 | Xem liên hệ |
| PUT/DELETE | `/contacts/{id}` | 🔒 | Sửa / xoá |
| POST | `/contacts/export` | 🔒 | Xuất Excel |
| GET | `/evaluates` | — | Đánh giá sản phẩm |
| POST | `/evaluates` | — | **Public** — khách gửi đánh giá |
| GET | `/evaluates/{id}` | 🔒 | Chi tiết |
| PUT/DELETE | `/evaluates/{id}` | 🔒 | Sửa (gồm chấm `rating` 1–5) / xoá |
| POST | `/evaluates/export` | 🔒 | Xuất Excel |
| GET | `/feedbacks` | — | Feedback hiển thị trên trang chủ. Mỗi dòng có `url`, `url_medium`, `url_thumbnail` và `medium_width`/`medium_height` (px của bản medium, `null` nếu không đọc được file) để web đặt width/height cho `<img>` |
| POST/DELETE | `/feedbacks`, `/feedbacks/{id}` | 🔒 | CRUD |
| GET | `/promos` | — | Khuyến mãi đang chạy Mỗi ưu đãi có thêm `tag_en`, `stamp_en`, `title_en`, `description_en`, `cta_text_en`, `fine_en` (null = chưa dịch); POST/PUT nhận các trường này |
| POST/PUT/DELETE | `/promos`, `/promos/{id}` | 🔒 | CRUD |
| POST | `/promos/check` | — | **Public** — khách xem trước số tiền được giảm khi nhập mã |
| GET | `/promo-codes` | 🔒 | Kho mã riêng dùng 1 lần (lọc `code`, `channel`, `used`, `status`) |
| POST/PUT/DELETE | `/promo-codes`, `/promo-codes/{id}` | 🔒 | CRUD mã riêng |
| GET | `/reports/finance` | 🔒 | Doanh số / thu / chi / lời lỗ theo tháng (`months` 3–24, mặc định 12) |
| GET | `/settings` | — | Cấu hình hiển thị của site (banner, thông tin shop…). Lọc `type`, `active_only=1`. Mặc định ẩn mọi dòng `flag_*` |
| POST/PUT/DELETE | `/settings`, `/settings/{id}` | 🔒 | CRUD |
| — | dòng `season_theme` | — | Giao diện mùa lễ (Giáng sinh/Tết), value là JSON `{mode: off\|auto\|noel\|tet, noel: {from, to, category_id, notice_vi, notice_en}, tet: {…}}` — ngày `YYYY-MM-DD` (giờ VN), `auto` bật theme có hôm nay trong [from, to]. POST/PUT dòng này bị kiểm cấu trúc (`App\Services\SeasonTheme::loi()`), sai → 422; không tạo được dòng thứ hai. Website tự tính theme đang bật (`fe/composables/useSeasonTheme.js`) |
| POST | `/settings/usd-rate/refresh` | 🔒 | Lấy tỷ giá USD mới ngay (Vietcombank giá bán, dự phòng open.er-api.com), ghi vào dòng `usd_rate` và trả lại dòng đó. Cả hai nguồn lỗi → 400, giữ số cũ. Lệnh `rates:update-usd` làm việc này mỗi sáng 8:00 giờ VN nếu cờ `flag_usd_rate_auto` = `'1'` (thiếu dòng = bật) |

| GET | `/materials` | — | Chất liệu: hoa tươi / hoa lụa / hoa sáp (lọc `status`) |
| GET | `/materials/{id}` | — | Chi tiết |
| POST/PUT/PATCH/DELETE | `/materials`, `/materials/{id}`, `/materials/{id}/status` | 🔒 | CRUD |

> **Chất liệu** — bảng `materials`, gắn vào sản phẩm qua **`products.material_id`** (nullable).
> Mỗi mẫu chỉ MỘT chất liệu (một bó không thể vừa hoa tươi vừa hoa lụa) nên là quan hệ một-nhiều,
> KHÔNG có bảng trung gian như `categories`/`color_tones`. Gửi kèm `material_id` khi `POST`/`PUT /products`;
> lọc danh sách bằng `GET /products?material_id=2` (nhiều id ngăn bởi dấu phẩy: `material_id=2,3`).
> Xoá một chất liệu sẽ gỡ nó khỏi các sản phẩm đang dùng (`material_id` về null).

> **Đặt trước riêng theo sản phẩm** — `products.lead_days` (nullable, 0–30), gửi kèm khi
> `POST`/`PUT /products`. `null` = mẫu bình thường, theo mức chung; `0` = mẫu này nhận giao
> trong ngày dù mức chung bắt đặt trước. Dùng cho hoa phải order từ nước ngoài về.
> `POST /checkout` lấy **mức lớn nhất** giữa mức chung và `lead_days` của các mẫu trong giỏ
> (`LeadTimeHelper::daysForProducts`), và nêu tên mẫu trong thông báo lỗi. Website đọc field
> này để hiện "Mẫu này phải đặt trước N ngày" ở trang sản phẩm và khoá lịch ở trang thanh toán.

> **Thời gian đặt trước tối thiểu** — hai dòng trong `settings`, admin sửa ở màn `/settings`:
> `order_lead_days` (mặc định `1`, tối đa 30) và `order_lead_hours` (mặc định `2`, tối đa 72).
> `POST /checkout` đọc qua `Core\Helpers\LeadTimeHelper` để chặn đơn giao quá sát giờ; website
> đọc cùng hai dòng đó qua `GET /settings` để khoá lịch chọn giờ giao cho khớp.
> `value` của hai dòng này bắt buộc là **số nguyên ≥ 0** (validate ở `Setting/Store` và `Setting/Update`),
> và không đổi được `type` sang loại khác. Đặt `order_lead_days = 0` là cho phép giao trong ngày,
> khi đó chỉ còn ràng buộc số tiếng. Đơn lên tay (`POST /orders`, `POST /orders/custom`) KHÔNG bị chặn.

> **Phí giao tính theo km** (`App\Services\ShippingService` + `VietmapService`):
> km tính tiền = làm tròn LÊN quãng đường đường đi (Vietmap Route v4, xe máy — `VIETMAP_VEHICLE`, xuất phát
> `VIETMAP_ORIGIN` = K325/54/77 Hùng Vương); phí = làm tròn LÊN tới 1.000₫ của
> `(shipping_base_fee + max(0, km − shipping_base_km) × shipping_per_km) × (100 + shipping_markup_percent)%`.
> Mặc định 14.000₫ / 2 km đầu, 5.000₫ mỗi km, +20% (giá Xanh SM Express cộng 20%) — 5 dòng
> `settings` (`shipping_*`, admin sửa ở `/settings`, bắt buộc số nguyên). Không giới hạn km.
> Không đo được km (chưa có key, Vietmap lỗi / hết quota / chạm `VIETMAP_DAILY_LIMIT`, địa chỉ gõ tay tra không ra / ra quá 60 km)
> → thu `shipping_fallback_fee` (mặc định 35.000₫ — bằng phí cố định trước đây) và `orders.delivery_distance_km = null`.
> Khách chọn gợi ý (`/shipping/suggest`) thì gửi `delivery_place_id` = `ref_id`; không thì server tra theo chữ `delivery_address`.
> Kết quả đo cache 30 ngày theo ref_id/địa chỉ + loại xe. Chi tiết: `docs/VIETMAP.md`.
>
> **Giao bằng ô tô (đơn lớn)**: tạm tính (giá bán từ DB, TRƯỚC mã giảm giá) ≥ `shipping_car_threshold`
> (mặc định 0 = tắt) → dùng bảng giá `shipping_car_base_fee` / `_base_km` / `_per_km` / `_markup_percent` /
> `_fallback_fee` (mặc định 25.000₫ / 2 km / 8.000₫ / +20% / 60.000₫, cùng công thức) và đo km theo đường ô tô.
> Áp ở `POST /checkout`, `POST /promos/check`, `POST /shipping/quote`. Đơn admin lên tay không đổi.
>
> **`POST /shipping/quote`** body `{place_id?, address?, items?}` (cần place_id hoặc address; `items` như `/checkout`,
> không gửi = tạm tính 0 → xe máy) → `{distance_km, fee, estimated, vehicle: 'motorcycle'|'car', car_threshold}`
> (`estimated = true` = đang thu phí dự phòng; `car_threshold` 0 = tắt). Chỉ để hiển thị — `POST /checkout` tự đo lại.
> `POST /promos/check` cũng nhận `delivery_place_id`/`delivery_address` tuỳ chọn để `shipping`/`total` tính theo km.
> `POST /checkout` trả thêm `shipping`, và lưu vào `orders.shipping_fee` (phí này **đã nằm trong** `total_amount`).

> `rating` trong `evaluates` là nguồn dữ liệu cho `aggregateRating` trong JSON-LD của FE —
> chỉ đánh giá đã được chấm sao mới sinh rich result trên Google.

### Mã giảm giá — hai loại, một ô nhập

Khách nhập mã ở trang thanh toán, backend (`App\Services\PromoService`) tra **mã riêng trước**, không thấy mới tra thẻ ưu đãi chung:

| | `promo_codes` (mã riêng) | `promos` (thẻ ưu đãi) |
|---|---|---|
| Ai dùng được | đúng một người, admin gửi riêng | mọi khách |
| Số lần dùng | **1 lần duy nhất**, dùng xong tự khoá | `per_phone_limit` lần / mỗi số điện thoại |
| Hiển thị trên web | không | có, khối "Ưu đãi" trang chủ |
| Dùng cho | khách follow Facebook/TikTok/Instagram xin mã | khuyến mãi công khai |

```jsonc
// POST /promos/check  — xem trước, KHÔNG ghi lượt dùng
//   Bỏ trống `code` → trả về ưu đãi TỰ ĐỘNG hợp lệ với số điện thoại (nếu có)
{ "code": "LAN15", "customer_phone": "0905...", "items": [{ "product_id": 12, "quantity": 1 }] }
// → { "data": { "code", "title", "subtotal", "discount", "shipping", "total" } }
//    total = max(2000, subtotal − discount) + shipping

// POST /promo-codes  🔒 — admin tạo mã riêng gửi khách
{ "code": "LAN15", "discount_type": "percent", "discount_value": 15,
  "max_discount": null, "channel": "facebook", "issued_to": "Chị Lan · fb.com/lan",
  "note": "đã follow FB + TikTok", "status": 1 }
```

Lượt dùng ghi ở `promo_redemptions` khi **đơn tạo thành công**, cùng transaction với đơn.
`GET /orders` trả kèm `promo_redemption.promo_code` để admin biết đơn dùng mã nào, phát cho ai.

Mã đã dùng thì **không sửa mức giảm và không xoá được** (lỗi `5003`) — số tiền của nó đã nằm trong một đơn có thật. Muốn ẩn thì đặt `status = 0`.

Mã lỗi: `5000` mã không tồn tại/đã tắt · `5001` mã đã dùng rồi · `5002` chỉ dành cho khách mua lần đầu · `5003` mã riêng đã dùng nên bị khoá.

---

## 8. File & ảnh

| Method | Endpoint | Auth | Mô tả |
|---|---|---|---|
| GET | `/media/{path}` | — | Serve file (path cho phép nhiều cấp) |
| POST | `/file/upload` | — | ⚠ Upload file — **không auth** |
| POST | `/file/generate-presigned-url` | — | ⚠ Sinh presigned URL S3 — **không auth** |

Ảnh sản phẩm được xử lý bằng `intervention/image`, tự sinh bản `thumbnail` (200px, giữ đuôi gốc) và `medium` (**luôn là `.webp`** — sản phẩm 720px q65, loại khác 800px q75 — ảnh tải trước 22/10/2026 đã chuyển bằng `images:regenerate-medium --only=product --width=720 --quality=65 --format=webp --keep-old`, feedback `--only=feedback --format=webp --keep-old`). Ảnh gốc (`url`) giữ định dạng cũ vì dùng cho og:image/JSON-LD.
Ảnh HEIC được chuyển sang JPG (`maestroerror/php-heic-to-jpg`).

> ⚠ Hai endpoint upload đang mở cho mọi người — xem [`SECURITY.md`](SECURITY.md) mục 4.

---

## 9. Người dùng — `/user`, `/users`

| Method | Endpoint | Auth | Mô tả |
|---|---|---|---|
| GET | `/users` | 🔒 | Danh sách người dùng |
| GET | `/user/info` | 🔒 | Thông tin user đang đăng nhập |
| GET | `/user/{id}` | 🔒 | Chi tiết |
| POST | `/user` | 🔒 | Tạo user |
| PUT | `/user/{id}` | 🔒 | Cập nhật |
| PATCH | `/user/{id}` | 🔒 | Bật/tắt nhận thông báo |
| DELETE | `/user/{id}` | 🔒 | Xoá |
| POST | `/user/change-password` | 🔒 | Đổi mật khẩu |
| POST | `/user/{id}/set-password` | 🔒 | **Admin đặt mật khẩu hộ user**, không cần mật khẩu cũ |
| POST | `/user/verify` | 🔒 | Gửi lại mail xác thực |
| POST | `/user/export` | 🔒 | Xuất Excel |
| GET | `/user/verify/{id}/{hash}` | — | Link xác thực email (mở từ mail) |

Giá trị `role` (POST/PUT `/user` chỉ nhận 2 giá trị này, sai → 422): `admin` (toàn quyền) · `bien_tap`
(biên tập sản phẩm). Vai trò cũ/rỗng (vd tài khoản tự đăng ký) bị 403 mọi endpoint 🔒 — xem đầu file.

---

## 10. Thu chi, báo cáo, thống kê

| Method | Endpoint | Auth | Mô tả |
|---|---|---|---|
| GET | `/transactions` | 🔒 | Danh sách giao dịch thu/chi |
| GET | `/transactions/summary` | 🔒 | Tổng hợp theo kỳ |
| GET | `/transactions/export` | 🔒 | Xuất Excel |
| POST/PUT/DELETE | `/transactions`, `/transactions/{id}` | 🔒 | CRUD |
| GET | `/reports/counts` | 🔒 | Số liệu tổng quan cho Dashboard |
| POST | `/dashboard/quantity-calculation` | 🔒 | Tính lượng nguyên liệu cần cho các đơn |
| POST | `/tracking/visit` | — | **Public** — FE ghi nhận lượt xem trang |
| GET | `/tracking/stats` | 🔒 | Thống kê truy cập (thiết bị, khu vực) |
| GET | `/my-notifications` | 🔒 | Thông báo của user đang đăng nhập |

---

## 11. Endpoint hạ tầng (ngoài `/api/v1`)

| Method | Endpoint | Auth | Mô tả |
|---|---|---|---|
| GET | `/api/` | — | Trả version Laravel |
| GET | `/api/health` | — | Health check, trả `true` |
| GET | `/up` | — | Health check chuẩn Laravel 11 |
| GET | `/api/shift-schedule` | — | Dữ liệu xếp ca trực (JSON) |
| GET | `/shift-schedule` | — | Trang xếp ca trực (HTML) |
| GET | `/sitemap.xml` | — | Sitemap phía API |
| POST | `/api/artisan` | — | 🚨 **RCE — phải xoá.** Xem [`SECURITY.md`](SECURITY.md) mục 1 |

---

## 12. Mã lỗi nghiệp vụ

Định nghĩa tại `app/Enums/ExceptionCode.php`, trả trong `errors[].code`.
Thông điệp lấy từ `lang/` (`__('business.…')`), hỗ trợ đa ngôn ngữ qua middleware `LanguageCode`.

---

## 13. Nguồn tham khảo khác

- Postman collection (có thể đã cũ hơn code): https://documenter.getpostman.com/view/8476698/2sAY545dex
- Theo dõi lỗi runtime: https://tho-huynh-duc.sentry.io
- Xem toàn bộ route thực tế: `php artisan route:list --path=api`

**`POST /user/{id}/set-password`** — admin đặt mật khẩu hộ user

```json
{ "password": "MatKhauMoi123", "password_confirmation": "MatKhauMoi123" }
```

Khác `POST /user/change-password`: cái đó là user **tự** đổi và phải nhập đúng
`current_password`. Endpoint này không cần mật khẩu cũ — dùng khi nhân viên quên
mật khẩu và không nhận được mail đặt lại.

Sau khi đổi, server **thu hồi toàn bộ token Passport của user đó** (trừ token đang
gọi request, để admin tự đặt lại mật khẩu của mình không bị đăng xuất giữa việc) và
xoá `users.init_password`. Trả về `revoked_tokens` = số thiết bị bị đăng xuất.
Không gửi email — admin phải tự đưa mật khẩu cho nhân viên.

> Chỉ vai trò `admin` gọi được (vai trò khác → 403, `RoleGuard`).

> `users.init_password` lưu mật khẩu khởi tạo dạng **chữ thường** khi tạo user
> (`User/Store`). Nó đã được thêm vào `$hidden` của model nên không còn lộ qua
> `GET /users`; trước đó bất kỳ tài khoản đăng nhập nào cũng đọc được.
