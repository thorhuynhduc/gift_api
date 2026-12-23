<?php

namespace App\Modules\Order\Detail;

use Core\Models\Order;
use Core\Services\BaseFeatures;

class DetailFeature extends BaseFeatures
{
    /**
     * Một đơn kèm đủ quan hệ để dựng trang chi tiết ở admin.
     *
     * Nạp đúng những gì `Order/Get` nạp cho danh sách — trang chi tiết mở bằng
     * link riêng (nhân viên bấm giữa chuột / F5) nên không có sẵn bản ghi từ
     * danh sách để dùng lại.
     */
    public function handle(DetailRequest $request, $id): Order
    {
        return Order::query()
            ->with([
                'orderItems.product.images', 'orderItems.image', 'images',
                'promoRedemption.promoCode',
                // Thợ đang nhận + danh sách đã mời ai, ai từ chối — để admin biết
                // đơn đang treo vì chưa mời được hay vì thợ bỏ qua hết.
                'florist:id,name,phone',
                'floristOffers.florist:id,name',
            ])
            ->findOrFail($id)
            // Link xem đơn của thợ — ẩn ở model, chỉ trang chi tiết admin cần
            ->makeVisible('florist_view_token');
    }
}
