<?php

namespace App\Modules\Order\Get;

use App\Enums\OrderStatus;
use Core\Models\Order;
use Core\Services\BaseFeatures;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class GetFeature extends BaseFeatures
{
    public function handle(GetRequest $request): LengthAwarePaginator
    {
        // promoRedemption.promoCode: mã riêng phát cho khách (chiến dịch follow MXH)
        // — admin cần thấy mã này phát cho ai, qua kênh nào, ngay ở màn đơn hàng.
        $relations = [
            'orderItems.product.images', 'orderItems.image', 'images',
            'promoRedemption.promoCode',
            // Thợ đang nhận đơn — admin cần thấy ngay ở danh sách, không thì
            // không biết đơn nào còn treo chưa ai nhận.
            'florist:id,name,phone',
        ];

        $query = Order::query()->with($relations)->select('*');

        (new GetCriteria($request->query()))->apply($query);

        // Đơn website khách bấm thanh toán rồi bỏ ngang KHÔNG phải đơn thật —
        // ẩn khỏi danh sách để nhân viên không gọi điện xác nhận đơn ma. Vẫn xem
        // được khi lọc thẳng `order_status=pending_payment` (để đối soát khi
        // khách gọi báo "tôi đã chuyển khoản rồi mà không thấy đơn").
        if ($request->query('order_status') !== OrderStatus::PENDING_PAYMENT) {
            $query->where('order_status', '!=', OrderStatus::PENDING_PAYMENT);
        }

        return $query
            ->orderByDesc('id')
            ->paginate($request->input('per_page', 10));
    }
}
