<?php

namespace App\Modules\Promo\Store;

use Core\Models\Promo;
use Core\Services\BaseFeatures;

class StoreFeature extends BaseFeatures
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

    public function handle(StoreRequest $request): Promo
    {
        // Bản dịch en/ko/zh/ru/ja/es của các ô chữ — trống = hiện tiếng Việt
        $data = $request->only([...$this->fields, ...\Core\Enums\Language::columns(['tag', 'stamp', 'title', 'description', 'cta_text', 'fine'])]);
        $data['variant'] = $data['variant'] ?? 'sale';
        $data['sort_order'] = $data['sort_order'] ?? 0;
        $data['status'] = $data['status'] ?? 1;

        return Promo::create($data);
    }
}
