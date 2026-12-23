<?php

namespace App\Modules\Material\Update;

use Core\Http\Requests\FormRequest;

class UpdateRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            ...array_fill_keys(\Core\Enums\Language::columns(['name']), 'nullable|string|max:255'),
        ];
    }
}
