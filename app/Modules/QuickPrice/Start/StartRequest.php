<?php

namespace App\Modules\QuickPrice\Start;

use Core\Http\Requests\FormRequest;

class StartRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'image' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
        ];
    }

    public function messages(): array
    {
        return [
            'image.required' => 'Vui lòng chọn ảnh',
            'image.mimes' => 'Chỉ nhận ảnh JPG, PNG hoặc WebP',
            'image.max' => 'Ảnh quá lớn (tối đa 10MB)',
        ];
    }
}
