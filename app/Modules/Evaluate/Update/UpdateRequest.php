<?php

namespace App\Modules\Evaluate\Update;

use Core\Http\Requests\FormRequest;

class UpdateRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name'     => ['nullable', 'string', 'max:255'],
            'email'    => ['nullable', 'email', 'max:255'],
            'evaluate' => ['nullable', 'string'],
            'rating'   => ['nullable', 'integer', 'min:1', 'max:5'],
        ];
    }
}
