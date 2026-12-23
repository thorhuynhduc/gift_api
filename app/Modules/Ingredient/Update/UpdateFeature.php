<?php

namespace App\Modules\Ingredient\Update;

use App\Services\RecipePriceSync;
use App\Services\SuggestedPrice;
use Core\Helpers\DateHelper;
use Core\Models\Ingredient;
use Core\Models\IngredientImage;
use Core\Services\BaseFeatures;

class UpdateFeature extends BaseFeatures
{
    public function handle(UpdateRequest $request, $id)
    {
        $entity = Ingredient::findOrFail($id);

        $entity->name = ! empty(request('name')) ? request('name') : $entity->name;
        if ($request->exists('aliases')) {
            $entity->aliases = trim((string) $request->input('aliases')) ?: null;
        }
        $entity->price = ! empty(request('price')) ? request('price') : $entity->price;
        $entity->unit = ! empty(request('unit')) ? request('unit') : $entity->unit;
        $entity->status = ! empty(request('status')) ? request('status') : $entity->status;

        // Loại + dễ dập: dùng cho giá đề xuất (App\Services\SuggestedPrice)
        if (in_array($request->input('kind'), SuggestedPrice::KINDS, true)) {
            $entity->kind = $request->input('kind');
        }
        if ($request->has('is_fragile')) {
            $entity->is_fragile = $request->boolean('is_fragile');
        }

        // Hao hụt riêng (%): rỗng/null = dùng mặc định. Vỏ đựng: giỏ/vali/hộp/kệ
        if ($request->exists('wastage_percent')) {
            $entity->wastage_percent = $request->filled('wastage_percent') ? (int) $request->input('wastage_percent') : null;
        }
        if ($request->has('is_container')) {
            $entity->is_container = $request->boolean('is_container');
        }

        // Nguồn hàng + lần cập nhật cuối: gửi rỗng/null = xoá
        if ($request->exists('flower_source_id')) {
            $entity->flower_source_id = $request->filled('flower_source_id') ? (int) $request->input('flower_source_id') : null;
        }
        if ($request->exists('last_updated_at')) {
            $entity->last_updated_at = DateHelper::parseVnInput($request->input('last_updated_at'));
        }

        if ($request->has('in_stock')) {
            $entity->in_stock = (int) $request->boolean('in_stock');
        }

        $entity->save();

        // Giá / loại / dễ dập / còn-hết hàng đổi → tính lại giá (nếu bật tự cập nhật)
        // và ẩn/hiện các mẫu dùng loài này (luôn chạy) — xem RecipePriceSync
        if ($entity->wasChanged(['price', 'kind', 'is_fragile', 'wastage_percent', 'is_container', 'in_stock'])) {
            RecipePriceSync::afterChange(RecipePriceSync::productIdsUsing([$entity->id]), auth()->id());
        }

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
