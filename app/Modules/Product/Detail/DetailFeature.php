<?php

namespace App\Modules\Product\Detail;

use App\Services\ProductVisibilityService;
use Core\Models\Product;
use Core\Services\BaseFeatures;

class DetailFeature extends BaseFeatures
{
    public function handle(DetailRequest $request, $id)
    {
        $query = Product::with(['categories', 'images', 'tags', 'evaluates', 'ingredients', 'colorTones', 'material'])
            ->where('id', $id);

        // Ẩn khỏi danh sách thôi thì chưa đủ: khách còn giữ link cũ vẫn mở được
        // trang và đặt đúng cái giá đang sai. Chặn luôn ở đây.
        // Người đã đăng nhập (admin) vẫn xem được để còn sửa và xem trước.
        if (ProductVisibilityService::mustFilter() && ! auth('api')->check()) {
            $query->where('is_sellable', 1);
        }

        $entity = $query->firstOrFail();
        $bouquets = [];

        foreach ($entity->ingredients as $ingredient) {
            $bouquets[] = [
                'id' => $ingredient->id,
                'name' => $ingredient->name,
                'price' => $ingredient->price,
                'unit' => $ingredient->unit,
                'quantity' => $ingredient->pivot->quantity,
            ];
        }

        $entity->bouquets = $bouquets;

        // Phân tích bó hoa là thông tin nội bộ — chỉ trả cho người đã đăng nhập (admin)
        if (auth('api')->check()) {
            $entity->makeVisible(['florist_analysis', 'ai_recipe']);
        }

        return $entity;
    }
}
