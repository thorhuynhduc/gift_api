<?php

namespace App\Modules\FlowerSource\Update;

use Illuminate\Foundation\Http\FormRequest;

class UpdateRequest extends FormRequest
{
    public function authorize()
    {
        return auth('api')->check() && auth('api')->user()->role === 'admin';
    }

    public function rules()
    {
        $id = $this->route('id');
        return [
            'name' => 'sometimes|string|max:255|unique:flower_sources,name,' . $id,
            'platform' => 'sometimes|in:zalo,facebook',
            'address' => 'nullable|string|max:500',
            'note' => 'nullable|string|max:5000',
            'status' => 'sometimes|string|in:active,inactive',
        ];
    }
}
