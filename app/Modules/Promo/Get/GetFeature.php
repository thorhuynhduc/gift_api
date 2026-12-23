<?php

namespace App\Modules\Promo\Get;

use Core\Models\Promo;
use Core\Services\BaseFeatures;
use Illuminate\Support\Collection;

class GetFeature extends BaseFeatures
{
    public function handle(GetRequest $request): Collection
    {
        // Kèm số lượt đã dùng để màn Ưu đãi hiện "đã dùng 1/20 suất" —
        // không có con số này thì admin không biết còn bao nhiêu suất.
        $query = Promo::query()->withCount('redemptions');

        if ($request->boolean('active_only')) {
            $query->where('status', 1);
        }

        return $query->orderBy('sort_order')->orderBy('id')->get();
    }
}
