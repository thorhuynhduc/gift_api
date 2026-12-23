<?php

namespace App\Modules\Product\AiAnalyze;

use Core\Http\Requests\FormRequest;

class AiAnalyzeRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'image_uuid' => ['required', 'string', 'max:64'],
        ];
    }
}
