<?php

namespace App\Modules\Ingredient\Store;

use Core\Http\Requests\FormRequest;

class StoreRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'wastage_percent' => 'nullable|integer|min:0|max:200',
            'is_container' => 'sometimes|boolean',
            // Tên gọi khác, cách nhau bằng dấu phẩy: AI và form sản phẩm khớp loài theo cả tên này
            'aliases' => 'nullable|string|max:1000',
            'flower_source_id' => 'nullable|integer|exists:flower_sources,id',
            'last_updated_at' => 'nullable|date',
        ];
    }
}
