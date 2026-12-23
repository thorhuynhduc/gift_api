<?php

namespace App\Modules\Florist\Store;

use Core\Http\Requests\FormRequest;

class StoreRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => 'required|string|max:100',
            'phone' => 'nullable|string|max:20',
            // Khoảng giá trị đơn thợ nhận. Để trống = không giới hạn phía đó.
            'min_amount' => 'nullable|integer|min:0',
            'max_amount' => 'nullable|integer|min:0|gte:min_amount',
            'status' => 'nullable|in:active,inactive',
            'note' => 'nullable|string|max:255',
            'categories' => 'nullable|array',
            'categories.*' => 'integer|exists:categories,id',
            'materials' => 'nullable|array',
            'materials.*' => 'integer|exists:materials,id',
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Chưa nhập tên thợ',
            'max_amount.gte' => 'Mức tối đa phải lớn hơn hoặc bằng mức tối thiểu',
            'categories.*.exists' => 'Danh mục không tồn tại',
            'materials.*.exists' => 'Chất liệu không tồn tại',
        ];
    }
}
