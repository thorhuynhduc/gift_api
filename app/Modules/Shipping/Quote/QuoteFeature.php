<?php

namespace App\Modules\Shipping\Quote;

use App\Services\ShippingService;
use Core\Services\BaseFeatures;

class QuoteFeature extends BaseFeatures
{
    public function __construct(private ShippingService $shipping) {}

    /**
     * Chỉ báo giá để khách xem trước — số thật được tính lại ở Checkout/Store.
     * Gửi kèm `items` (giỏ hàng) để server tự tính tạm tính từ DB → chọn xe máy/ô tô.
     *
     * @return array{distance_km: ?float, fee: int, estimated: bool, vehicle: string, car_threshold: int}
     */
    public function handle(QuoteRequest $request): array
    {
        return $this->shipping->quote(
            $request->input('place_id'),
            $request->input('address'),
            ShippingService::cartSubtotal((array) $request->input('items', []))
        );
    }
}
