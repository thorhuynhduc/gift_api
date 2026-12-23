<?php

namespace App\Modules\Transaction\Update;

use Core\Http\Requests\FormRequest;

class UpdateRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'type'        => 'sometimes|in:income,expense',
            'amount'      => 'sometimes|integer|min:0',
            'occurred_at' => 'sometimes|date',
            'category'    => 'nullable|string|max:255',
            'note'        => 'nullable|string|max:255',
        ];
    }
}
