<?php

namespace App\Modules\Category\UpdateStatus;

use Core\Http\Requests\FormRequest;

class UpdateStatusRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'status' => 'required|in:active,inactive',
        ];
    }
}
