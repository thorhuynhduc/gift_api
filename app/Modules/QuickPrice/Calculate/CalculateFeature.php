<?php

namespace App\Modules\QuickPrice\Calculate;

use App\Services\IngredientCatalog;
use App\Services\ProductAiAssistant;
use App\Services\QuickPriceCalculator;
use Core\Services\BaseFeatures;

/**
 * Tính lại giá từ thành phần người dùng tự sửa trên trang /tinh-gia-nhanh — KHÔNG gọi AI nên không
 * tốn lượt trong ngày. Tên khớp với kho theo tên/tên gọi khác như kết quả AI; tên lạ vào `missing`.
 */
class CalculateFeature extends BaseFeatures
{
    public function handle(CalculateRequest $request): array
    {
        $recipe = ProductAiAssistant::cleanRecipe($request->input('components'));

        return QuickPriceCalculator::price(IngredientCatalog::load()->resolveRecipe($recipe));
    }
}
