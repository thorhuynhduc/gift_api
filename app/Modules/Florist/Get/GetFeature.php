<?php

namespace App\Modules\Florist\Get;

use Core\Models\Florist;
use Core\Services\BaseFeatures;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class GetFeature extends BaseFeatures
{
    public function handle(GetRequest $request): LengthAwarePaginator
    {
        $query = Florist::query()
            ->with(['categories:id,name', 'materials:id,name'])
            // Đếm việc đang làm để admin thấy ai đang quá tải mà không phải mở
            // từng người. Chỉ tính đơn còn trong xưởng.
            ->withCount(['orders as dang_lam_count' => fn ($q) => $q->whereIn(
                'order_status', ['assigned', 'preparing', 'delivering']
            )]);

        (new GetCriteria($request->query()))->apply($query);

        return $query->orderByDesc('id')->paginate($request->input('per_page', 100000));
    }
}
