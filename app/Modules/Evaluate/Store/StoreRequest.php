<?php

namespace App\Modules\Evaluate\Store;

use Core\Http\Requests\FormRequest;

class StoreRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'product_id' => ['required', 'exists:products,id'],
            'name' => ['required', 'string', 'max:100'],
            'email' => ['nullable', 'email', 'max:255'],
            'evaluate' => ['required', 'string', 'max:2000'],
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => __('Vui lòng nhập tên của bạn'),
            'evaluate.required' => __('Vui lòng nhập nội dung đánh giá'),
            'rating.required' => __('Vui lòng chọn số sao'),
        ];
    }
}
