<?php

namespace App\Modules\PromoCode\Get;

use Core\Http\Requests\FormRequest;

class GetRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'code' => 'nullable|string',
            'channel' => 'nullable|string',
            'used' => 'nullable|in:0,1',
            'status' => 'nullable|in:0,1',
        ];
    }
}
