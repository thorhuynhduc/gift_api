<?php

namespace App\Modules\Ingredient\Get;

use App\Services\RolePermissions;
use Core\Models\Ingredient;
use Core\Services\BaseFeatures;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class GetFeature extends BaseFeatures
{
    public function handle(GetRequest $request): LengthAwarePaginator
    {
        $relations = ['images'];
        $admin = RolePermissions::isAdmin(auth('api')->user()?->role);
        if ($admin) {
            $relations[] = 'flowerSource';
        }

        // products_count: số mẫu (chưa xoá) đang dùng loài này trong công thức
        $query = Ingredient::query()->with($relations)->select('ingredients.*')
            ->selectSub(fn ($q) => $q->selectRaw('COUNT(DISTINCT pi.product_id)')->from('product_ingredients as pi')
                ->join('products as p', 'p.id', '=', 'pi.product_id')
                ->whereNull('p.deleted_at')
                ->whereColumn('pi.ingredient_id', 'ingredients.id'), 'products_count');

        (new GetCriteria($request->query()))->apply($query);

        // Sắp xếp: name | price_asc | price_desc | newest | most_used; mặc định theo id như cũ
        match ($request->query('sort')) {
            'name' => $query->orderBy('name'),
            'price_asc' => $query->orderBy('price')->orderBy('name'),
            'price_desc' => $query->orderByDesc('price')->orderBy('name'),
            'newest' => $query->orderByDesc('id'),
            'most_used' => $query->orderByDesc('products_count')->orderBy('name'),
            // Lâu nhất chưa cập nhật lên đầu; loài chưa từng cập nhật (NULL) xếp trước vì là lâu nhất
            'update_oldest' => $query->orderBy('last_updated_at')->orderBy('name'),
            default => $query->orderBy('id'),
        };

        $results = $query->paginate($request->input('per_page', 100000));

        // Nguồn hàng + ngày cập nhật là dữ liệu nội bộ: chỉ admin thấy
        if ($admin) {
            $results->getCollection()->each(fn ($ingredient) => $ingredient->makeVisible(['flower_source_id', 'last_updated_at']));
        }

        return $results;
    }
}
