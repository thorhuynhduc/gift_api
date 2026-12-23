<?php

namespace App\Modules\Shipping\Suggest;

use Core\Http\Requests\FormRequest;

class SuggestRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'text' => 'required|string|min:3|max:200',
        ];
    }
}
