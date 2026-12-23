# Phí ship ô tô cho đơn lớn — thiết kế ngắn

## Vì sao

Kệ hoa lớn không chở bằng xe máy được, bó hoa lớn thì tài xế xe máy không nhận.
Đơn như vậy shop phải gọi ô tô Xanh SM, nhưng website đang thu phí theo giá xe
máy → shop bù tiền ship.

## Mục tiêu / không làm

- Đơn website có **tiền hàng ≥ mức admin đặt** → phí ship theo bảng giá ô tô.
- Dưới mức, hoặc mức để trống/0 → giữ nguyên bảng giá xe máy như hiện nay.
- **Không** xét theo danh mục hay đánh dấu từng sản phẩm (chủ shop chọn cách
  chỉ theo mức tiền, chấp nhận kệ nhỏ giá rẻ vẫn tính giá xe máy).
- Không đổi đơn admin lên tay (`POST /orders`, `/orders/custom`).

## Cách làm (đã chọn: chỉ theo mức tiền)

Các phương án đã cân nhắc: (1) chỉ theo mức tiền — **chọn**; (2) mức tiền +
danh mục luôn đi ô tô; (3) mức tiền + cờ "cần ô tô" trên từng sản phẩm.

### Bảng giá ô tô — 6 dòng `settings` mới (admin sửa ở `/settings`)

| type | Mặc định | Trần |
|---|---|---|
| `shipping_car_threshold` (tiền hàng tối thiểu để đi ô tô, 0 = tắt) | 0 | 100.000.000 |
| `shipping_car_base_fee` | 25.000 | 1.000.000 |
| `shipping_car_base_km` | 2 | 50 |
| `shipping_car_per_km` | 8.000 | 200.000 |
| `shipping_car_markup_percent` | 20 | 200 |
| `shipping_car_fallback_fee` | 60.000 | 1.000.000 |

Mức mặc định = 0 nên deploy xong không đổi gì cho tới khi chủ shop nhập mức.
Công thức giống xe máy: làm tròn LÊN km → mở cửa + km vượt × giá/km → cộng % →
làm tròn lên 1.000₫. Ví dụ 5 km: (25.000 + 3×8.000) × 1,2 = 58.800 → 59.000₫.

### Quyết định của tôi (chủ shop có thể sửa)

- So mức với **tạm tính trước mã giảm giá** — giảm giá không làm bó hoa nhỏ đi.
- Đơn ô tô đo km theo **đường ô tô** của Vietmap (`vehicle=car`); cache km phải
  tách theo loại xe.
- Đơn ô tô không đo được km → `shipping_car_fallback_fee` (mặc định 60.000₫, tôi tự đặt).
- Phụ thu % ô tô là ô riêng, mặc định 20% như xe máy.

### Chỗ phải sửa

- `ShippingService`: `quote($placeId, $address, int $subtotal)` chọn bảng giá
  theo subtotal, trả thêm `vehicle: 'motorcycle'|'car'`; `feeForDistance` nhận
  bảng giá. `VietmapService::distanceKm` nhận loại xe.
- `Checkout/Store`: tính subtotal trước khi báo giá ship (vẫn ngoài transaction).
  `Promo/Check`: truyền subtotal đã tính.
- `POST /shipping/quote`: nhận thêm `items` (như `/checkout`) để server tự tính
  subtotal từ DB; không gửi `items` → coi như subtotal 0 (giá xe máy).
- `Setting/Update`: validate trần 6 dòng mới. `docs/API.md` cập nhật.
- FE `/thanh-toan`: gửi `items` khi báo giá, báo giá lại khi giỏ đổi; khi
  `vehicle = car` hiện dòng "Giao bằng ô tô (đơn từ X₫)", 7 ngôn ngữ.
- Admin `SettingsView`: khối "Giao bằng ô tô" với 6 ô + ví dụ tính sẵn.

## Để người làm tự quyết

Vị trí/kiểu chữ dòng ghi chú ô tô ở trang thanh toán; câu chữ bản dịch.
