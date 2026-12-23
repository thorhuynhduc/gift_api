<?php

namespace App\Modules\QuickPrice\Ingredients;

use Core\Models\Ingredient;
use Core\Services\BaseFeatures;

/** Gợi ý tên loài cho ô thêm thành phần ở /tinh-gia-nhanh: chỉ tên + đơn vị, không giá, không phụ kiện. */
class IngredientsFeature extends BaseFeatures
{
    public function handle(): array
    {
        return Ingredient::query()
            ->where('status', 1)
            ->where(fn ($q) => $q->where('kind', '!=', 'phu_kien')->orWhereNull('kind'))
            ->orderBy('name')
            ->get(['name', 'unit'])
            ->map(fn ($i) => ['name' => $i->name, 'unit' => $i->unit ?: 'bông'])
            ->all();
    }
}
