<?php

namespace App\Modules\QuickPrice\Calculate;

use Core\Http\Requests\FormRequest;

class CalculateRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'components' => ['required', 'array', 'min:1', 'max:30'],
            'components.*.name' => ['required', 'string', 'max:120'],
            'components.*.quantity' => ['required', 'integer', 'min:1', 'max:1000'],
            'components.*.unit' => ['nullable', 'string', 'max:10'],
        ];
    }

    public function messages(): array
    {
        return [
            'components.required' => 'Cần ít nhất một thành phần',
            'components.min' => 'Cần ít nhất một thành phần',
            'components.max' => 'Tối đa 30 thành phần',
            'components.*.name.required' => 'Thiếu tên loài hoa',
            'components.*.quantity.min' => 'Số lượng phải từ 1 trở lên',
            'components.*.quantity.integer' => 'Số lượng phải là số nguyên',
        ];
    }
}
