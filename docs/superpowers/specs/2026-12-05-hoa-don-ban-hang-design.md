# Hoá đơn bán hàng cho khách lẻ — thiết kế

Ngày: 05/12/2026 · Repo: `api` + `admin`

## Mục đích

Admin bấm "Xuất hoá đơn" ở một đơn đã tạo để in (hoặc lưu PDF) **hoá đơn bán hàng** đưa cho khách lẻ —
giấy tờ mua hàng, KHÔNG phải hoá đơn điện tử VAT (không qua cơ quan thuế, không cần mã số thuế).
Khách của shop nhiều người nước ngoài nên hoá đơn chọn được **7 ngôn ngữ** của website.

- Mục tiêu: một trang hoá đơn A4 đúng mẫu đã duyệt, số hoá đơn riêng không đổi, in/lưu PDF bằng trình duyệt.
- Không làm: hoá đơn VAT / điện tử, gửi hoá đơn qua email, tạo PDF ở server, hoá đơn cho đơn chưa trả tiền.
- Chống mục tiêu: số hoá đơn bị nhảy/trùng khi xuất lại; hoá đơn hiện số tiền khác số trên đơn.

## Cách làm (đã chọn)

| Cách | Đánh đổi |
|---|---|
| **1. Trang hoá đơn trong admin + in của trình duyệt** ✅ | Nhanh, tiếng Việt/CJK hiển thị chuẩn bằng font máy, không thêm gói ở server. "Tải PDF" = hộp thoại in → Lưu PDF. |
| 2. Server tạo PDF (dompdf) | Có file tải thẳng, nhưng thêm thư viện, phải tự nhúng font cho tiếng Việt + Hàn/Trung/Nhật, dàn trang khó. |

## Thiết kế

### Số hoá đơn — bảng `invoices`
`id`, `order_id` (unique, FK `orders`), `number` (string unique), `issued_at`, `issued_by` (tên người xuất), timestamps.
Số = `HD-` + 6 chữ số của `id + 351` → hoá đơn đầu tiên là **HD-000352** (người dùng chọn; shop đã phát hành
351 hoá đơn trước đó). Dùng phần bù trong code thay vì `AUTO_INCREMENT = 352` để `data:purge`/truncate không làm số quay về.
Cấp ở lần xuất đầu tiên; xuất lại trả lại đúng số + ngày cũ. Hai request cùng lúc: insert trùng `order_id`
vướng unique → bắt lỗi rồi đọc lại dòng đã có (không kiểm tra-rồi-ghi).

### API — `POST /orders/{id}/invoice?lang=vi|en|ko|zh|ru|ja|es` (🔒, chỉ vai trò admin)
- Từ chối (422) đơn `pending_payment`, `cancelled`, `refunded`.
- Trả: `number`, `issued_at`, `lang`; `shop` (tên, địa chỉ, hotline, email từ `settings`);
  `order` (mã, ngày tạo, khách, SĐT, địa chỉ giao, giờ giao theo giờ VN, lời nhắn thiệp);
  `items` (tên theo ngôn ngữ — `name_<mã>` của sản phẩm, thiếu bản dịch hoặc món tự nhập thì giữ tên gốc; size; SL; đơn giá; thành tiền);
  `subtotal`, `shipping_fee`, `discount` + `promo_code` (từ `promo_redemptions`), `total`, `paid`, `remaining`;
  `payment` (`payos` | `paypal` kèm USD | `manual` | `other`); `amount_in_words` (chỉ `vi`, `en`; ngôn ngữ khác `null`);
  `track_url` = `{site.url}/don-hang/{uuid}` (bản ngôn ngữ thì thêm tiền tố `/<mã>`).
- Số liệu tiền là **số hiện tại** của đơn (sửa đơn rồi in lại ra số mới, số + ngày hoá đơn giữ nguyên).
- Ghi vào `docs/API.md`.

### Admin
- `OrderDetailView`: nút "Xuất hoá đơn" (ẩn với 3 trạng thái bị từ chối) → mở tab `/orders/:id/hoa-don`.
- `views/orders/InvoiceView.vue`: ô chọn ngôn ngữ (7, nhớ lựa chọn gần nhất ở localStorage), dàn trang theo mẫu,
  mã QR tới `track_url` (gói npm `qrcode`), nút **In / Lưu PDF**. CSS `@media print` ẩn mọi thứ trừ tờ hoá đơn, khổ A4.
- Chữ trên hoá đơn (tiêu đề, nhãn cột, "Tạm tính", "Cảm ơn quý khách"…) ở MỘT file từ điển 7 ngôn ngữ
  `views/orders/invoiceLabels.js`. Ngày giờ và tiền định dạng bằng `Intl` theo ngôn ngữ, tiền luôn là VNĐ (₫).

## Để người làm tự quyết
Tên file/hàm, chi tiết bố cục CSS, cách bắt lỗi trùng unique, câu chữ từng nhãn dịch (giữ nghĩa mẫu).

## Quyết định của Claude (người dùng có thể sửa)
- Số bằng chữ chỉ cho tiếng Việt và tiếng Anh — viết đúng ngữ pháp số đếm tiếng Nga/Hàn/Trung/Nhật/TBN dễ sai mà hoá đơn bán lẻ không bắt buộc.
- Địa chỉ shop và địa chỉ giao giữ nguyên tiếng Việt (là địa chỉ thật).
- Chỉ vai trò `admin` xuất được (route 🔒 mặc định chặn vai trò khác).
