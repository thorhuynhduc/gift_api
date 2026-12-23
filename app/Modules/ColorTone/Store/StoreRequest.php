<?php

namespace App\Modules\ColorTone\Store;

use Core\Http\Requests\FormRequest;

class StoreRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => 'required|string',
            ...array_fill_keys(\Core\Enums\Language::columns(['name']), 'nullable|string|max:255'),
        ];
    }
}
