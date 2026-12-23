<?php

namespace App\Modules\Product\StorePublic;

use Core\Http\Requests\FormRequest;

class StorePublicRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'price' => 'required|numeric|min:0',
            'short_description' => 'nullable|string',
            'description' => 'nullable|string',
            'category' => 'nullable|integer|exists:categories,id',
            'images' => 'nullable|array',
            'images.*' => 'string',
            'bouquets' => 'nullable|array',
            'bouquets.*.name' => 'required|string|max:255',
            'bouquets.*.quantity' => 'required|integer|min:1',
            'is_new' => 'nullable|boolean',
            'is_sale' => 'nullable|boolean',
            'is_sold' => 'nullable|boolean',
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Vui lòng nhập tên sản phẩm',
            'price.required' => 'Vui lòng nhập giá',
            'price.numeric' => 'Giá không hợp lệ',
            'category.exists' => 'Danh mục không tồn tại',
            'bouquets.*.name.required' => 'Thiếu tên loại hoa',
            'bouquets.*.quantity.required' => 'Thiếu số lượng',
            'bouquets.*.quantity.min' => 'Số lượng tối thiểu là 1',
        ];
    }
}
