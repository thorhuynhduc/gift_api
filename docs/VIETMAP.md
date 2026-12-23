# Vietmap — gợi ý địa chỉ + phí ship theo km

Hướng dẫn tạo key, cấu hình, kiểm tra và theo dõi chi phí cho chức năng **phí giao
hàng theo km** (nhánh `feat/ship-theo-km` ở cả 3 repo). Thay cho Google Maps.

Giá và cách tính transaction lấy từ tài liệu Vietmap, kiểm lại ngày 01/11/2026:
<https://maps.vietmap.vn/docs/map-api/console/request-to-transaction/> và
<https://vietmap.vn/maps-api>. Vietmap đổi giá thì sửa lại mục 5.

---

## 1. Tổng quan

```
Khách gõ địa chỉ ở /thanh-toan
   │  GET /shipping/suggest?text=…            (API Laravel, throttle 60/phút/IP)
   │     └─ Autocomplete v4                   ← 1 transaction / lần gõ (cache 7 ngày)
   ▼
Chọn 1 gợi ý → website có ref_id
   │  POST /shipping/quote {place_id: ref_id, address}
   ▼
API Laravel — App\Services\VietmapService
   │  Place v4: ref_id → lat,lng               ← 1 transaction (cache 30 ngày)
   │  Route v4: tiệm → khách, xe máy, ra mét   ← 1 transaction (cache 30 ngày)
   ▼
ShippingService: km → phí (bảng giá trong /settings của admin)
```

- **Chỉ một key, chỉ nằm ở server** (`VIETMAP_API_KEY` trong `api/.env`). Website
  không gọi thẳng Vietmap nên không có key nào lộ trong HTML.
- Khách **gõ tay không chọn gợi ý**: server gọi Search v4 lấy kết quả khớp nhất
  rồi Place + Route như trên (thêm 1 transaction). Ra quá 60 km thì coi như tra
  nhầm tỉnh → thu phí dự phòng.
- Tên trường vẫn là `place_id` / `delivery_place_id` (từ thời dùng Google) nhưng giá
  trị là `ref_id` của Vietmap (dạng `auto:…` / `geocode:…`).

**Thiếu key hoặc Vietmap lỗi thì website vẫn chạy:**
- Ô địa chỉ thành ô nhập thường (`/shipping/suggest` trả `[]`).
- Mọi đơn thu **phí dự phòng** (`shipping_fallback_fee`, mặc định 35.000₫), đơn có
  `delivery_distance_km = null` để admin biết mà kiểm lại. Khách vẫn đặt được.

---

## 2. Tạo key

1. Đăng ký tại <https://maps.vietmap.vn/console-v2/register> (tên công ty + email
   công ty; cá nhân ghi "Individual"). Không cần thẻ.
2. Console → **Manage API keys** → tạo key, bật các API: **Autocomplete v4,
   Search (Geocode) v4, Place v4, Route v4**. Thiếu API nào thì Vietmap trả `423`.
3. Giữ key bí mật — key nằm trên server, không dán vào `fe/`.

## 3. Điền key và chạy

`api/.env` trên VPS:

```env
VIETMAP_API_KEY=xxxxxxxx
VIETMAP_ORIGIN="K325/54/77 Hùng Vương, Thanh Khê, Đà Nẵng"
# Toạ độ tiệm "lat,lng" — điền thì khỏi tra địa chỉ (chính xác hơn, đỡ 2 transaction lần đầu)
VIETMAP_ORIGIN_LATLNG=
VIETMAP_VEHICLE=motorcycle     # motorcycle | car
VIETMAP_DAILY_LIMIT=2000       # trần transaction/ngày; chạm trần thì thu phí dự phòng tới hết ngày
```

Sau khi sửa `.env`: `php artisan config:clear` trong container app.

Bảng giá ship (5 ô) sửa ở admin → **Cài đặt website**, không cần deploy.

## 4. Kiểm tra sau khi cấu hình

```bash
curl -s 'https://api.shophoadanang.com/api/v1/shipping/suggest?text=23%20Vo%20Sa'
# → {"data":[{"ref_id":"auto:…","name":"23 Võ Sạ","address":"…, Đà Nẵng","display":"…"}]}

curl -s -X POST https://api.shophoadanang.com/api/v1/shipping/quote \
  -H 'Content-Type: application/json' -d '{"address":"23 Võ Sạ, Đà Nẵng"}'
# → {"data":{"distance_km":3.4,"fee":29000,"estimated":false}}
```

`data: []` / `estimated: true` → xem mục 6.

---

## 5. Chi phí

Vietmap tính theo **transaction**:

| Lời gọi | Transaction |
|---|---|
| Autocomplete / Search / Place | 1 mỗi request |
| Route 2 điểm | ⌊2/5⌋ + 1 = 1 |

Giá trả sau (<https://vietmap.vn/maps-api>): **50₫/transaction** tới 500.000/tháng,
giảm dần tới 24₫ ở 4,5–5 triệu. Trả trước giảm 15%. Trang giá không ghi đã gồm VAT.

Miễn phí: tài khoản mới được **60.000 transaction** (Vietmap quy ra ≈ 3.000.000₫).
Các trang của Vietmap ghi không khớp nhau ("60.000/tháng, miễn phí 2 tháng" so với
"dùng thử 1 tháng, giới hạn theo ngày") — hỏi lại maps-api.support@vietmap.vn.

**Cách code giảm số lần gọi** (gợi ý địa chỉ là phần tốn nhất):

| Chỗ | Cách | Tiết kiệm |
|---|---|---|
| Website | Chỉ hỏi khi đã gõ ≥ 3 chữ cái (không tính số) và dừng tay 400 ms | Bỏ các lượt "23", "23 V"… và lượt gõ dở |
| Website | Gõ tiếp mà gợi ý đang có vẫn khớp (so đầu từ, không dấu) → lọc lại tại chỗ | "23 Võ" → "23 Võ S" → "23 Võ Sạ" chỉ tốn 1 lượt |
| Website | Đã chọn gợi ý, khách chỉ ghi thêm kiệt/tầng → không hỏi nữa | 0 lượt cho phần ghi thêm |
| Server | Cache gợi ý 30 ngày (chuẩn hoá hoa thường, khoảng trắng, dấu phẩy cuối) | Khách sau gõ giống nhau = 0 lượt |
| Server | Cache toạ độ + km 180 ngày, toạ độ tiệm vĩnh viễn | Báo giá lại / tạo đơn / mã giảm giá = 0 lượt |
| Server | Throttle theo IP + trần `VIETMAP_DAILY_LIMIT`/ngày | Chặn bị spam đốt tiền |

**Ước tính:** một khách nhập địa chỉ ≈ 1–3 lượt gợi ý + Place + Route ≈ **3–5
transaction ≈ 150–250₫** (chưa tối ưu: 7–12). 1.000 lượt nhập địa chỉ/tháng ≈
4.000 transaction ≈ **200.000₫/tháng**, càng về sau càng rẻ vì địa chỉ lặp lại
trúng cache.

Theo dõi mức dùng: Console → **Monitor API key usage**.

## 6. Xử lý sự cố

| Dấu hiệu | Nguyên nhân thường gặp |
|---|---|
| Gợi ý trống, mọi đơn `estimated: true` | Chưa điền `VIETMAP_API_KEY` hoặc chưa `config:clear` |
| Log `Vietmap: API lỗi` status 401 | Key sai |
| Log status 423 | Hết quota, hoặc key chưa bật API đó (mục 2) |
| Log `đã chạm trần transaction trong ngày` | Vượt `VIETMAP_DAILY_LIMIT` — xem có bị spam không trước khi nâng trần |
| Km lệch nhiều so với thực tế | Toạ độ tiệm tra sai → điền `VIETMAP_ORIGIN_LATLNG` |

Log ở `storage/logs/laravel.log`, tìm chữ `Vietmap:`. Log không bao giờ ghi key.

## 7. Code liên quan

| | |
|---|---|
| Gọi Vietmap, cache, trần ngày | `app/Services/VietmapService.php` |
| Công thức phí | `app/Services/ShippingService.php` |
| Route public | `app/Modules/Shipping/` (`suggest`, `quote`) |
| Tính lại khi tạo đơn | `app/Modules/Checkout/Store/StoreFeature.php` |
| Ô địa chỉ có gợi ý | `fe/components/AddressAutocomplete.vue` |
