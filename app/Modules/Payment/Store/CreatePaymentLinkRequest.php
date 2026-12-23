<?php

namespace App\Modules\Payment\Store;

use Illuminate\Foundation\Http\FormRequest;

class CreatePaymentLinkRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'order_id' => 'required|integer',
            'amount' => 'required|integer|min:2000',
            'description' => 'required|string|max:25',
            'items' => 'array',
            'items.*.name' => 'required|string',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.price' => 'required|integer|min:0',
        ];
    }
}
