# Hoá đơn bán hàng — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Nút "Xuất hoá đơn" ở chi tiết đơn admin → trang hoá đơn bán hàng A4, 7 ngôn ngữ, số HD-000352 trở đi, in/lưu PDF.

**Architecture:** API cấp số (bảng `invoices`) và trả dữ liệu hoá đơn đã tính sẵn qua `POST /orders/{id}/invoice?lang=`; admin dựng trang in bằng Vue + CSS `@media print`, nhãn 7 ngôn ngữ ở một file từ điển.

**Tech Stack:** Laravel 11 (module use-case), PHPUnit (DatabaseTransactions trên DB dev, chạy trong container `mer-app-1`), Vue 3 + Vite, npm `qrcode`.

**Spec:** `docs/superpowers/specs/2026-12-05-hoa-don-ban-hang-design.md`

## Global Constraints

- Số hoá đơn: `sprintf('HD-%06d', $invoice->id + 351)` → đầu tiên **HD-000352**. Một đơn tối đa một hoá đơn; xuất lại giữ số + `issued_at`.
- Từ chối 422 khi `order_status` ∈ {`pending_payment`, `cancelled`, `refunded`}.
- `lang` ∈ `vi` + `Core\Enums\Language` (en, ko, zh, ru, ja, es); sai/thiếu → `vi`.
- Tiền luôn VNĐ; số liệu là số HIỆN TẠI của đơn.
- `amount_in_words` chỉ `vi`, `en`; ngôn ngữ khác `null`.
- Địa chỉ shop/giao giữ tiếng Việt. Chỉ vai trò admin (route 🔒 mặc định).
- Commit tiếng Việt không dấu, comment có dấu, kết thúc `Co-Authored-By: Claude Opus 5.5 <noreply@anthropic.com>`.

## Review Focus

- Đơn có giảm giá: `subtotal + shipping_fee − discount = total` phải khớp `orders.total_amount` (đơn cũ có thể lệch vì sàn 2.000₫) → `total` lấy `orders.total_amount`, không tự cộng lại. Test: `test_tong_lay_dung_total_amount_cua_don`.
- Món tự nhập (`product_id` null) → dùng `order_items.name`, không lỗi. Test: `test_mon_tu_nhap_giu_ten`.
- Hai lần xuất cùng đơn → một số duy nhất. Test: `test_xuat_lai_giu_so`.
- Sản phẩm thiếu bản dịch `name_<mã>` → rơi về tên tiếng Việt. Test: `test_ten_san_pham_theo_ngon_ngu`.
- Số tiền 0 / số lớn (hàng tỷ) đọc bằng chữ đúng. Test: `AmountInWordsTest`.

---

### Task 1: API — bảng `invoices`, đọc số bằng chữ, endpoint hoá đơn

**Files:**
- Create: `database/migrations/2026_12_05_000002_create_invoices_table.php`, `core/src/Models/Invoice.php`
- Create: `app/Services/AmountInWords.php`
- Create: `app/Modules/Order/Invoice/{InvoiceController,InvoiceFeature,InvoiceRequest}.php`
- Modify: `app/Modules/Order/routes.php` (🔒 group), `docs/API.md`, `CLAUDE.md` (gotcha mới)
- Test: `tests/Unit/AmountInWordsTest.php`, `tests/Feature/InvoiceTest.php`

**Interfaces:**
- Produces: `AmountInWords::vi(int $n): string`, `AmountInWords::en(int $n): string`
- Produces: `POST /api/v1/orders/{id}/invoice?lang=xx` → `data`:
  `{number, issued_at (ISO), lang, shop:{name,address,phone,email,website}, order:{id,code,created_at,customer_name,customer_phone,delivery_address,delivery_time,card_message,created_by}, items:[{name,size,quantity,unit_price,amount}], subtotal, shipping_fee, discount, promo_code, total, paid, remaining, payment:{method:'payos'|'paypal'|'manual'|'other', usd:?string, status}, amount_in_words:?string, track_url}`

- [ ] **Step 1: Unit test số bằng chữ**: `vi(0)='Không đồng'`, `vi(587500)='Năm trăm tám mươi bảy nghìn năm trăm đồng'`, `vi(1005000)='Một triệu không trăm linh năm nghìn đồng'`, `vi(2150000000)` bắt đầu `'Hai tỷ một trăm năm mươi triệu'`; `en(587500)='Five hundred eighty-seven thousand five hundred dong'`, `en(1000000)='One million dong'`.
- [ ] **Step 2: Feature test** (actingAsAdmin, tạo đơn qua `POST /orders`): số đầu ≥ HD-000352 khớp `id+351`; `test_xuat_lai_giu_so`; 422 với `cancelled`; editor → 403; `lang=en` có `amount_in_words`, `lang=ko` → null; `test_ten_san_pham_theo_ngon_ngu` (`name_en` có → dùng, `name_ko` rỗng → tên vi); `test_mon_tu_nhap_giu_ten`; `test_tong_lay_dung_total_amount_cua_don`; `track_url` với en có `/en/don-hang/{uuid}`.
- [ ] **Step 3: Chạy test → FAIL** (`php vendor/bin/phpunit tests/Unit/AmountInWordsTest.php tests/Feature/InvoiceTest.php`).
- [ ] **Step 4: Cài đặt.** Cấp số: `Invoice::firstOrCreate(['order_id'=>…], [...])` trong try, bắt `UniqueConstraintViolationException` → đọc lại; `number` gán ngay sau insert từ `id`. Payment method: dòng `payments` mới nhất của đơn (`method`), không có → `other`. `shop.name` = 'Hoa Đà Nẵng', website = `config('site.url')`, còn lại từ `settings` (`address`, `phone`, `email`).
- [ ] **Step 5: Chạy test → PASS**, chạy Pint cho file mới.
- [ ] **Step 6: Commit** (api).

### Task 2: Admin — trang hoá đơn + nút

**Files:**
- Create: `admin/src/views/orders/InvoiceView.vue`, `admin/src/views/orders/invoiceLabels.js`
- Modify: `admin/src/services/orders.js` (`exportInvoice(id, lang)`), `admin/src/router/index.js` (route `orders/:id/hoa-don` TRƯỚC `orders/:id`, layout không menu nếu có), `admin/src/views/orders/OrderDetailView.vue` (nút, ẩn với 3 trạng thái), `admin/CLAUDE.md`, `admin/package.json` (`qrcode`)

**Interfaces:**
- Consumes: endpoint Task 1.
- Produces: `invoiceLabels[lang][key]` với 7 mã, cùng bộ key.

- [ ] **Step 1:** `npm i qrcode`; thêm service + route + nút.
- [ ] **Step 2:** `InvoiceView`: chọn ngôn ngữ (localStorage `hdn_invoice_lang`, try/catch), gọi API, dựng mẫu đã duyệt, QR `track_url`, nút In (`window.print()`); `@page { size: A4; margin: 12mm }`, print ẩn mọi thứ trừ `.invoice`. Tiền `Intl.NumberFormat(locale)` + ' ₫', ngày `Intl.DateTimeFormat(locale, {timeZone:'Asia/Ho_Chi_Minh'})`.
- [ ] **Step 3:** `npm run build` thành công; chạy admin local trỏ API local, chụp trang hoá đơn vi + en + ja (Chrome headless) → kiểm mắt.
- [ ] **Step 4: Commit** (admin).
