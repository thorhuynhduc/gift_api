<?php

namespace App\Modules\Contact\Update;

use Core\Http\Requests\FormRequest;

class UpdateRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'task_id' => 'required|exists:tasks,id',
            'note'    => 'required',
            'image'   => 'nullable|string|max:255',
        ];
    }
}
