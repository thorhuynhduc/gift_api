<?php

namespace App\Modules\Transaction\Store;

use Core\Http\Requests\FormRequest;

class StoreRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'type'        => 'required|in:income,expense',
            'amount'      => 'required|integer|min:0',
            'occurred_at' => 'required|date',
            'category'    => 'nullable|string|max:255',
            'note'        => 'nullable|string|max:255',
        ];
    }

    public function messages(): array
    {
        return [
            'type.required'        => 'Vui lòng chọn loại thu/chi',
            'amount.required'      => 'Vui lòng nhập số tiền',
            'occurred_at.required' => 'Vui lòng chọn ngày',
        ];
    }
}
