<?php

namespace App\Modules\PromoCode\Store;

use Core\Http\Requests\FormRequest;
use Core\Models\PromoCode;
use Illuminate\Validation\Rule;

class StoreRequest extends FormRequest
{
    /**
     * Mã được chuẩn hoá TRƯỚC khi validate để luật `unique` chạy trên đúng chuỗi
     * sẽ được lưu — nếu không, "lan15" và "LAN15" lọt qua thành hai mã khác nhau
     * trong khi lúc khách nhập thì chúng là một.
     */
    protected function prepareForValidation(): void
    {
        if ($this->has('code')) {
            $this->merge(['code' => mb_strtoupper(trim((string) $this->input('code')))]);
        }
    }

    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:64', 'regex:/^[A-Z0-9._-]+$/', 'unique:promo_codes,code'],
            'discount_type' => ['nullable', Rule::in([PromoCode::TYPE_PERCENT, PromoCode::TYPE_FIXED])],
            'discount_value' => 'required|numeric|min:0',
            'max_discount' => 'nullable|integer|min:0',
            'channel' => ['nullable', Rule::in(PromoCode::CHANNELS)],
            'issued_to' => 'nullable|string|max:255',
            'note' => 'nullable|string|max:255',
            'status' => 'nullable|in:0,1',
        ];
    }

    public function messages(): array
    {
        return [
            'code.unique' => 'Mã này đã tồn tại, chọn tên khác.',
            'code.regex' => 'Mã chỉ gồm chữ, số và các ký tự . _ - (không dấu, không khoảng trắng).',
        ];
    }
}
