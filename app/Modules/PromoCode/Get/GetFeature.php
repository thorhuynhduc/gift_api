<?php

namespace App\Modules\PromoCode\Get;

use Core\Models\PromoCode;
use Core\Services\BaseFeatures;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class GetFeature extends BaseFeatures
{
    public function handle(GetRequest $request): LengthAwarePaginator
    {
        // Kèm đơn đã dùng mã để admin bấm thẳng từ danh sách mã sang đơn.
        $query = PromoCode::query()->with('usedOrder:id,customer_name,customer_phone,total_amount,order_status');

        (new GetCriteria($request->query()))->apply($query);

        return $query
            ->orderByDesc('id')
            ->paginate($request->input('per_page', 20));
    }
}
