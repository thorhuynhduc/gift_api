<?php

namespace App\Modules\Promo\Update;

use Core\Models\Promo;
use Core\Services\BaseFeatures;

class UpdateFeature extends BaseFeatures
{
    private array $fields
        = [
            'tag', 'stamp', 'value', 'value_prefix', 'value_unit', 'value_strike',
            'title', 'description', 'cta_text', 'cta_link', 'code', 'fine', 'variant',
            'sort_order', 'status',
            // dùng để tính tiền khi khách nhập mã ở trang thanh toán
            'discount_type', 'discount_value', 'max_discount',
            'first_order_only', 'per_phone_limit', 'max_redemptions',
            // tự áp theo số điện thoại, khách không phải gõ mã
            'auto_apply',
        ];

    public function handle(UpdateRequest $request, $id): Promo
    {
        $entity = Promo::findOrFail($id);
        // Bản dịch en/ko/zh/ru/ja/es của các ô chữ — trống = hiện tiếng Việt
        $entity->fill($request->only([...$this->fields, ...\Core\Enums\Language::columns(['tag', 'stamp', 'title', 'description', 'cta_text', 'fine'])]));
        $entity->save();

        return $entity;
    }
}
