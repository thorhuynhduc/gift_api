<?php

namespace App\Modules\Contact\Store;

use Core\Http\Requests\FormRequest;

class StoreRequest extends FormRequest
{
    public function rules(): array
    {
        // Website nuốt lỗi và vẫn báo "Đã gửi", nên chỉ chặn dữ liệu rõ ràng sai —
        // siết chặt là mất liên hệ của khách thật.
        return [
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:50'],
            'email' => ['nullable', 'string', 'max:255'],
            'message' => ['nullable', 'string', 'max:5000'],
            'input' => ['nullable', 'string', 'max:5000'],
            'topic' => ['nullable', 'string', 'max:50'],
            'images' => ['nullable', 'array', 'max:4'],
            'images.*' => ['string', 'max:64'],
        ];
    }
}
