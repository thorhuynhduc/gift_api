<?php

namespace App\Modules\Ingredient\Store;

use App\Services\SuggestedPrice;
use Core\Helpers\DateHelper;
use Core\Models\Ingredient;
use Core\Models\IngredientImage;
use Core\Services\BaseFeatures;
use Ramsey\Uuid\Uuid;

class StoreFeature extends BaseFeatures
{
    public function handle(StoreRequest $request)
    {
        $entity = Ingredient::create([
            'uuid' => (string) Uuid::uuid4(),
            'name' => request('name'),
            'aliases' => trim((string) request('aliases')) ?: null,
            'price' => request('price'),
            'unit' => request('unit') ?? 'bông',
            'status' => request('status') ?? 1,
            // Bỏ trống thì model tự đoán theo tên (Ingredient::booted)
            'kind' => in_array(request('kind'), SuggestedPrice::KINDS, true) ? request('kind') : null,
            'is_fragile' => request()->has('is_fragile') ? request()->boolean('is_fragile') : null,
            // Hao hụt riêng (%), rỗng = mặc định; vỏ đựng = giỏ/vali/hộp/kệ
            'wastage_percent' => request()->filled('wastage_percent') ? (int) request('wastage_percent') : null,
            'is_container' => request()->boolean('is_container'),
            // Nguồn hàng + lần cập nhật cuối (giờ VN → UTC); biên tập bị RoleGuard bỏ field này
            'flower_source_id' => request()->filled('flower_source_id') ? (int) request('flower_source_id') : null,
            'last_updated_at' => DateHelper::parseVnInput(request('last_updated_at')),
        ]);

        if ($request->get('images')) {
            IngredientImage::where('ingredient_id', $entity->id)->whereNotIn('uuid', $request->get('images'))->delete();

            foreach ($request->get('images') as $image) {
                if (! IngredientImage::where('uuid', $image)->where('ingredient_id', $entity->id)->exists()) {
                    IngredientImage::where('uuid', $image)->update(['ingredient_id' => $entity->id]);
                }
            }
        }

        return $entity;
    }
}
