<?php

namespace App\Modules\Setting\Update;

use App\Services\PriceRaise;
use App\Services\RecipePriceSync;
use Core\Models\Setting;
use Core\Services\BaseFeatures;

class UpdateFeature extends BaseFeatures
{
    public function handle(UpdateRequest $request, $id): Setting
    {
        $entity = Setting::findOrFail($id);

        $entity->fill($request->only(['type', 'label', 'value', 'icon', 'sort_order', 'status']));
        $entity->save();

        // Bật/tắt/đổi % tăng giá → giá gốc của mẫu giá tự động phải tính lại để khách vẫn trả đúng giá đề xuất
        if (in_array($entity->type, RecipePriceSync::PRICE_RAISE_TYPES, true) && $entity->wasChanged()) {
            PriceRaise::forget();
            RecipePriceSync::afterChange(null, auth()->id());
        }

        return $entity;
    }
}
