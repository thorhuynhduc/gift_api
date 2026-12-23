<?php

namespace App\Modules\Setting\Store;

use App\Services\PriceRaise;
use App\Services\RecipePriceSync;
use Core\Models\Setting;
use Core\Services\BaseFeatures;

class StoreFeature extends BaseFeatures
{
    public function handle(StoreRequest $request): Setting
    {
        $entity = Setting::create([
            'type' => $request->input('type', 'other'),
            'label' => $request->input('label'),
            'value' => $request->input('value'),
            'icon' => $request->input('icon'),
            'sort_order' => $request->input('sort_order', 0),
            'status' => $request->input('status', 1),
        ]);

        // Lần đầu bật tăng giá (chưa có dòng) → tính lại giá gốc của mẫu giá tự động, như UpdateFeature
        if (in_array($entity->type, RecipePriceSync::PRICE_RAISE_TYPES, true)) {
            PriceRaise::forget();
            RecipePriceSync::afterChange(null, auth()->id());
        }

        return $entity;
    }
}
