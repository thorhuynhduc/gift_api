# Size sản phẩm Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Mỗi sản phẩm có bảng size (tên, kích thước, ghi chú, phụ thu); khách chọn size, server tính giá theo size, đơn lưu size.

**Architecture:** Cột JSON `products.sizes` + `order_items.size`. Một service thuần `App\Services\ProductSizes` chuẩn hoá bảng size và tính giá một dòng (`PriceRaise::apply(price + extra_price)`), dùng chung cho Checkout, Promo/Check, Order/Update, `Product::toArray()`. FE giỏ hàng khoá theo (id, size).

**Tech Stack:** Laravel 11 / PHPUnit (docker `api/.superpowers/dt.sh`), Nuxt 3, Vue 3 admin.

**Spec:** `api/docs/superpowers/specs/2026-11-28-size-san-pham-design.md`

## Global Constraints
- Giá gửi từ client không bao giờ được tin; mọi giá từ sản phẩm qua `PriceRaise::apply()`.
- Phụ thu tên khoá `extra_price` (vai trò biên tập tự bị ẩn/bỏ theo `/price/i`).
- Thông báo lỗi khách thấy bọc `__()` + thêm vào 6 file `api/lang/{en,ko,zh,ru,ja,es}.json`.
- Khoá chữ FE mới thêm vào CẢ 7 file `fe/i18n/locales/*.json`.
- Sửa API → cập nhật `api/docs/API.md`, `DATABASE.md`.
- Commit: tiếng Việt không dấu; comment: tiếng Việt có dấu.

## Review Focus
- Sản phẩm KHÔNG có size: mọi luồng (giỏ, checkout, promo, sửa đơn) phải y như cũ.
- Size bị xoá ở admin trong khi khách còn giữ trong giỏ → checkout báo lỗi rõ, không lấy giá size khác.
- Biên tập sửa bảng size: phụ thu cũ phải giữ nguyên, không về 0.
- Admin sửa đơn (Order/Update) có dòng size: không mất size/giá.
- Giỏ localStorage cũ (không có `size`) vẫn nạp được.

---

### Task 1: API — dữ liệu + service + sản phẩm

**Files:** migration `2026_11_28_000001_add_sizes_to_products_and_order_items.php`; Create `app/Services/ProductSizes.php`; Modify `core/src/Models/Product.php`, `OrderItem.php`, `Product/Store/*`, `Product/Update/*`; Test `tests/Unit/ProductSizesTest.php`, `tests/Feature/ProductSizeTest.php`.

**Interfaces – Produces:**
- `ProductSizes::normalize(?array $rows, ?array $old = null, bool $keepExtraPrice = false): ?array` — bỏ dòng tên trống, cắt chuỗi, `extra_price` int ≥0, `key` giữ nếu có hoặc sinh `Str::random(6)` thường; `$keepExtraPrice` = lấy `extra_price` theo key từ `$old` (biên tập). Mảng rỗng → null.
- `ProductSizes::find(Product $p, ?string $key): ?array`
- `ProductSizes::line(Product $p, ?string $key): array{unit_price:int, size:?array, label:string}` — ném `BusinessException` 400 nếu sản phẩm có size mà key null/không có (`__('Vui lòng chọn size cho ":name".')` / `__('Size bạn chọn cho ":name" không còn, vui lòng chọn lại.')`); size snapshot `{key,name,dimension,extra_price}`; label = tên + " – Size X".
- `Product::toArray()` thêm `price` vào mỗi size (giá bán) khi `sizes` có.

- [ ] Test unit: normalize (sinh key, bỏ dòng trống, giữ extra_price khi keepExtraPrice), line (không size = PriceRaise như cũ; có size = apply(price+extra); thiếu/sai key ném lỗi). RED → viết service → GREEN.
- [ ] Test feature: admin PUT `sizes` lưu được, GET trả `sizes[].price`; biên tập PUT sizes với extra_price khác → giữ giá cũ; gửi `sizes: []` → null.
- [ ] Migration + casts (`sizes` array, `order_items.size` array, fillable) + Request rules (`sizes` nullable array max:10, `sizes.*.name` required_with string max:50, `dimension`/`note` nullable max:100/200, `extra_price` nullable integer min:0 max:100000000, `key` nullable string max:20) + Store/Update dùng `normalize`. Biên tập: `RolePermissions::DROP_INPUT` bỏ `sizes.*.extra_price`? Không — drop chỉ khoá cấp 1; dùng `keepExtraPrice = ! RolePermissions::isAdmin(role)`.
- [ ] Commit `Them bang size cho san pham (cot sizes, ProductSizes)`.

### Task 2: API — Checkout, Promo/Check, Order/Update, hiển thị size

**Files:** `Checkout/Store/{StoreRequest,StoreFeature}.php`, `Promo/Check/{CheckRequest,CheckFeature}.php`, `Order/Update/{UpdateRequest,UpdateFeature}.php`, `Order/Track/TrackFeature.php`, `FloristOrder/Detail/DetailFeature.php`, `Services/FloristDispatcher.php::soanTin`, `lang/*.json`, `docs/API.md`, `docs/DATABASE.md`, `api/CLAUDE.md` (gotcha 36). Test `tests/Feature/CheckoutSizeTest.php`.

**Consumes:** `ProductSizes::line()`.

- [ ] Test: checkout mẫu có size với `size` → `order_items.unit_price` = apply(price+extra), `order_items.size.name` đúng; thiếu size → 400; size không tồn tại → 400; mẫu không size vẫn như cũ; promo/check subtotal theo size; Order/Update giữ size khi gửi `items.*.size`. RED.
- [ ] Rule `items.*.size` nullable string max:20 ở 3 Request; ba Feature dùng `ProductSizes::line()`; ghi `size` vào order item; PayOS item name = label.
- [ ] Track/Florist detail thêm `'size' => $item->size`; Telegram: `• Tên – Size M (cao 90cm) × 1`.
- [ ] GREEN + docs + commit `Checkout tinh gia theo size, don luu size`.

### Task 3: Website

**Files:** `stores/cart.js`, `components/CartDrawer.vue`, `pages/san-pham/[id].vue`, `pages/thanh-toan/index.vue`, `pages/index.vue`, `pages/danh-muc/[slug].vue`, `pages/san-pham/index.vue`, `utils/adapt.js`, `pages/don-hang/[uuid].vue`, `pages/tho/[token].vue`, `i18n/locales/*.json`, `fe/CLAUDE.md`.

- [ ] adapt: `sizes: [{key,name,dimension,note,price}]`, `price` = min size price khi có size (`priceFrom: true`).
- [ ] cart: item `{id, qty, size?}`; `add(p, size)` gộp theo (id,size); `setQty(id, qty, size)`; `detailed` gắn `s` (size object) và giá dòng = `s?.price ?? p.price`; dòng có size mà size không còn → vẫn hiện, đánh dấu `sizeMissing`.
- [ ] Nút thêm nhanh ở 3 trang danh sách: mẫu có size → chuyển sang trang sản phẩm thay vì thêm.
- [ ] Trang sản phẩm: chọn size (nút), giá theo size, kích thước; ghi chú chỉ khi locale vi; chưa chọn → nút thêm báo `product.chooseSize`; JSON-LD dùng AggregateOffer low/high khi có size.
- [ ] Thanh toán: gửi `size` ở cả 3 payload; dòng hiện size. Đơn theo dõi + trang thợ hiện size.
- [ ] `npm run build` exit 0; chạy thật với API local: chọn size → giỏ → `/promos/check` đúng số. Commit.

### Task 4: Admin

**Files:** `admin/src/views/products/ProductForm.vue` (+ component `ProductSizesField.vue`), `views/orders/OrderDetailView.vue`, `OrderForm.vue`, `admin/CLAUDE.md`.

- [ ] Bảng size: thêm/xoá/sửa dòng (tên, kích thước, ghi chú, phụ thu; hiện "giá size = giá gốc + phụ thu"); gửi `sizes` khi lưu; nạp từ `p.sizes`.
- [ ] Chi tiết đơn hiện size; OrderForm giữ `size: item.size?.key` khi gửi cập nhật.
- [ ] `npm run build` exit 0. Commit.

### Task 5: Kiểm tra cuối
- [ ] Toàn bộ test API (trừ 8 test hỏng sẵn đã biết), review cả nhánh, báo user — KHÔNG push khi chưa được bảo.
