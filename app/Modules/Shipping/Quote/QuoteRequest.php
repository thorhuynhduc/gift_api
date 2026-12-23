<?php

namespace App\Modules\Shipping\Quote;

use Core\Http\Requests\FormRequest;

class QuoteRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            // ref_id Vietmap của gợi ý khách chọn (GET /shipping/suggest). Không có thì tra theo chữ.
            'place_id' => 'nullable|string|max:300',
            'address' => 'required_without:place_id|nullable|string|max:500',
            // Giỏ hàng (như /checkout) — tạm tính quyết định giao bằng xe máy hay ô tô
            'items' => 'nullable|array|max:50',
            'items.*.product_id' => 'required|integer',
            'items.*.quantity' => 'required|integer|min:1|max:999',
            'items.*.size' => 'nullable|string|max:50',
        ];
    }

    public function messages(): array
    {
        return [
            'address.required_without' => 'Vui lòng nhập địa chỉ giao hàng',
        ];
    }
}
