<?php

namespace App\Modules\FlowerSource\Store;

use Illuminate\Foundation\Http\FormRequest;

class StoreRequest extends FormRequest
{
    public function authorize()
    {
        return auth('api')->check() && auth('api')->user()->role === 'admin';
    }

    public function rules()
    {
        return [
            'name' => 'required|string|max:255|unique:flower_sources,name',
            'platform' => 'required|in:zalo,facebook',
            'address' => 'nullable|string|max:500',
            'note' => 'nullable|string|max:5000',
            'status' => 'nullable|string|in:active,inactive',
        ];
    }
}
