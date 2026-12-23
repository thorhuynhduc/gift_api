<?php

namespace App\Modules\Tracking\RecordVisit;

use Core\Http\Requests\FormRequest;

class RecordVisitRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'path' => ['required', 'string', 'max:512'],
            'referrer' => ['nullable', 'string', 'max:512'],
            'session_id' => ['required', 'string', 'max:64'],
        ];
    }
}
