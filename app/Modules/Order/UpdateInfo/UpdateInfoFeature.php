<?php

namespace App\Modules\Order\UpdateInfo;

use Core\Helpers\DateHelper;
use Core\Models\Order;
use Core\Services\BaseFeatures;

/**
 * Sửa THÔNG TIN NHẬN HÀNG của một đơn đã tạo.
 *
 * Cố ý KHÔNG đụng tới tiền hay danh sách sản phẩm. `PUT /orders/{id}` làm việc
 * đó nhưng nó dựng lại toàn bộ order_items và tính lại `total_amount` từ giá
 * sản phẩm hiện tại — chỉ sửa mỗi địa chỉ giao là tổng đơn nhảy về giá gốc,
 * mất sạch giảm giá, phí ship và tiền cọc đã chốt. Nó cũng không xử lý được
 * đơn custom (order_items không có product_id).
 *
 * Khách gọi đổi địa chỉ/số điện thoại là việc hằng ngày; đổi tiền thì không,
 * và nếu cần thì phải làm có chủ đích chứ không phải tác dụng phụ.
 *
 * Ngoại lệ duy nhất là `shipping_fee`, và chỉ khi gửi lên: đổi địa chỉ thường
 * kéo theo đổi phí giao. total_amount chỉ cộng/trừ đúng phần CHÊNH LỆCH phí ship,
 * nên giảm giá, tiền cọc và giá hoa đã chốt giữ nguyên.
 */
class UpdateInfoFeature extends BaseFeatures
{
    public function handle(UpdateInfoRequest $request, $id): Order
    {
        $order = Order::findOrFail($id);

        $data = [
            'customer_name' => $request->input('customer_name'),
            'customer_phone' => $request->input('customer_phone'),
            'delivery_address' => $request->input('delivery_address'),
            // Bắt buộc qua parseVnInput: admin nhập giờ Việt Nam, server chạy UTC.
            'delivery_time' => DateHelper::parseVnInput($request->input('delivery_time')),
            'note' => $request->input('note'),
            'card_message' => $request->input('card_message'),
        ];

        if ($request->filled('bouquet_quantity')) {
            $data['bouquet_quantity'] = (int) $request->input('bouquet_quantity');
        }

        if ($request->filled('shipping_fee')) {
            $phiMoi = (int) $request->input('shipping_fee');
            $chenh = $phiMoi - (int) $order->shipping_fee;
            if ($chenh !== 0) {
                $data['shipping_fee'] = $phiMoi;
                $data['total_amount'] = max(0, (float) $order->total_amount + $chenh);
            }
        }

        $order->update($data);

        return $order->load(['orderItems.product.images', 'orderItems.image', 'images', 'promoRedemption.promoCode']);
    }
}
