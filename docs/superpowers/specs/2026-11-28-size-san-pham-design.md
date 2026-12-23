# Size sản phẩm (cây thông / tùng Noel) — thiết kế ngắn

## Mục đích
Cây thông/tùng Noel bán nhiều cỡ. Shop muốn tự đặt bảng size ngay trong form sản phẩm, khách chọn size khi mua, giá đổi theo size.

## Đã chốt với chủ shop
- Giá = **giá gốc của sản phẩm + phụ thu của size** (size nhỏ nhất thường +0).
- Mỗi dòng size: tên (S/M/L…), kích thước (vd "cao 90cm"), ghi chú ngắn, phụ thu.
- Bảng size đặt ở **từng sản phẩm** (không phải bảng chung).

## Cách làm (lựa chọn của Claude)
- **Các cách đã cân nhắc:** (1) cột JSON `products.sizes`, hoặc (2) bảng riêng `product_sizes`. Chọn (1): size chỉ sửa cùng form sản phẩm, không ai truy vấn riêng; JSON không cần thêm CRUD/route mới.
- **API**
  - Migration: `products.sizes` JSON nullable — `[{key, name, dimension, note, extra_price}]`; `order_items.size` JSON nullable (ảnh chụp size lúc đặt: key, name, dimension, extra_price).
  - `Product/Store|Update` nhận `sizes` (tối đa 10 dòng, phụ thu ≥ 0, `key` tự sinh nếu thiếu). Phụ thu đặt tên `extra_price` để vai trò biên tập tự bị ẩn/bỏ như mọi khoá giá (`/price/i`); biên tập sửa được tên/kích thước/ghi chú, phụ thu giữ nguyên giá trị cũ.
  - Response sản phẩm: mỗi size kèm `price` = giá bán của size, tính `PriceRaise::apply(price + extra_price)` — tăng giá dịp lễ áp lên giá gốc của size, giống mọi sản phẩm.
  - `Checkout/Store` + `Promo/Check`: nhận `items.*.size` (key). Sản phẩm có bảng size mà không gửi size hoặc size không có → lỗi 7 ngôn ngữ. Server tự tính giá theo size, lưu `order_items.size`; tên size đưa vào tên dòng PayOS.
  - Thông báo đơn (Telegram cho shop/thợ, trang thợ, theo dõi đơn) và màn đơn hàng admin hiện size.
- **Website**
  - Trang sản phẩm: nút chọn size (bắt buộc khi có size), giá đổi theo size, hiện kích thước; ghi chú chỉ hiện ở bản tiếng Việt (chưa dịch).
  - Thẻ sản phẩm / JSON-LD: giá "từ …" = size rẻ nhất.
  - Giỏ hàng: mỗi (sản phẩm, size) một dòng, lưu `size` trong `hoadn_cart`; giỏ cũ không có size của mẫu có size → bắt chọn lại.
- **Admin**: bảng size trong `ProductForm` (thêm/xoá/sửa dòng); chi tiết đơn hiện size.

## Ngoài phạm vi
- Đơn admin lên tay (`Order/Store|Update`, `/len-don`) chưa chọn size — nhân viên vẫn ghi vào ghi chú/giá tay như hiện nay.
- Không tự điền giá hay bật bán 26 mẫu: chủ shop nhập giá gốc + bảng size rồi bật bán ở admin.
- Tồn kho theo size.
