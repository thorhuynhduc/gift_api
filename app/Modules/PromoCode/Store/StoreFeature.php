<?php

namespace App\Modules\PromoCode\Store;

use Core\Models\PromoCode;
use Core\Services\BaseFeatures;

class StoreFeature extends BaseFeatures
{
    private array $fields = [
        'code', 'discount_type', 'discount_value', 'max_discount',
        'channel', 'issued_to', 'note', 'status',
    ];

    public function handle(StoreRequest $request): PromoCode
    {
        $data = $request->only($this->fields);

        $data['discount_type'] = $data['discount_type'] ?? PromoCode::TYPE_PERCENT;
        $data['status'] = $data['status'] ?? 1;

        return PromoCode::create($data);
    }
}
