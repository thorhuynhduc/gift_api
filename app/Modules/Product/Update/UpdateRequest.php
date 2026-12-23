<?php

namespace App\Modules\Product\Update;

use Core\Enums\Language;
use Core\Helpers\LeadTimeHelper;
use Core\Http\Requests\FormRequest;

class UpdateRequest extends FormRequest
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
            // Bản dịch (website /<mã>: en, ko, zh, ru, ja, es). Trống = dùng tiếng Việt.
            ...array_fill_keys(Language::columns(['name']), ['nullable', 'string', 'max:255']),
            ...array_fill_keys(Language::columns(['short_description', 'description']), ['nullable', 'string']),
            // Vị trí ghim ở hàng nổi bật trang chủ. Để trống = không ghim.
            'featured_order' => ['nullable', 'integer', 'min:1', 'max:999'],
            // Giá tự động theo công thức (RecipePriceSync). Bật thì ô price bị ghi đè bằng giá đề xuất.
            'price_auto' => ['sometimes', 'boolean'],
            // Bó/giỏ gói phức tạp → giá đề xuất cộng phí gói
            'complex_wrap' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'material_id.exists' => 'Chất liệu không tồn tại',
            'lead_days.integer' => 'Số ngày đặt trước phải là số nguyên',
            'lead_days.min' => 'Số ngày đặt trước không được nhỏ hơn 0',
            'lead_days.max' => 'Số ngày đặt trước không được lớn hơn '.LeadTimeHelper::MAX_DAYS,
            'featured_order.integer' => 'Thứ tự nổi bật phải là số nguyên',
            'featured_order.min' => 'Thứ tự nổi bật nhỏ nhất là 1',
            'featured_order.max' => 'Thứ tự nổi bật lớn nhất là 999',
        ];
    }
}
