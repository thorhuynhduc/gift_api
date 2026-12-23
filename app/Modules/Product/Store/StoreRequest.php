<?php

namespace App\Modules\Product\Store;

use Core\Enums\Language;
use Core\Helpers\LeadTimeHelper;
use Core\Http\Requests\FormRequest;

class StoreRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            // Để trống = mẫu bình thường, theo mức đặt trước chung ở /settings.
            'lead_days' => ['nullable', 'integer', 'min:0', 'max:'.LeadTimeHelper::MAX_DAYS],
            // Mỗi mẫu chỉ MỘT chất liệu (hoa tươi / hoa lụa / hoa sáp).
            'material_id' => ['nullable', 'integer', 'exists:materials,id'],
            // Bảng size (cây thông/tùng…) — App\Services\ProductSizes. Gửi [] = bỏ size.
            'sizes' => ['nullable', 'array', 'max:'.\App\Services\ProductSizes::MAX],
            'sizes.*.key' => ['nullable', 'string', 'max:20'],
            'sizes.*.name' => ['nullable', 'string', 'max:50'],
            'sizes.*.dimension' => ['nullable', 'string', 'max:100'],
            'sizes.*.note' => ['nullable', 'string', 'max:200'],
            'sizes.*.extra_price' => ['nullable', 'integer', 'min:0', 'max:100000000'],
            'complex_wrap' => ['sometimes', 'boolean'],
            // Bản dịch (website /<mã>: en, ko, zh, ru, ja, es). Trống = dùng tiếng Việt.
            ...array_fill_keys(Language::columns(['name']), ['nullable', 'string', 'max:255']),
            ...array_fill_keys(Language::columns(['short_description', 'description']), ['nullable', 'string']),
        ];
    }

    public function messages(): array
    {
        return [
            'material_id.exists' => 'Chất liệu không tồn tại',
            'lead_days.integer' => 'Số ngày đặt trước phải là số nguyên',
            'lead_days.min' => 'Số ngày đặt trước không được nhỏ hơn 0',
            'lead_days.max' => 'Số ngày đặt trước không được lớn hơn '.LeadTimeHelper::MAX_DAYS,
        ];
    }
}
