<?php

namespace App\Modules\Feedback\Store;

use Core\Http\Requests\FormRequest;

class StoreRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'placement' => 'required|string',
            'images'    => 'array',
        ];
    }
}
