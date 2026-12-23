<?php

namespace App\Modules\Promo\Check;

use Core\Helpers\PhoneHelper;
use Core\Http\Requests\Concerns\NormalizesCustomerPhone;
use Core\Http\Requests\FormRequest;

class CheckRequest extends FormRequest
{
    use NormalizesCustomerPhone;

    public function rules(): array
    {
        return [
            'code' => 'nullable|string|max:50',
            'customer_phone' => ['required', 'regex:'.PhoneHelper::REGEX],
            // Tuỳ chọn — có thì phí ship trong kết quả tính theo km
            'delivery_place_id' => 'nullable|string|max:300',
            'delivery_address' => 'nullable|string|max:500',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1',
            // Key size (App\Services\ProductSizes) — bắt buộc khi mẫu có bảng size, kiểm ở Feature
            'items.*.size' => 'nullable|string|max:20',
        ];
    }

    public function messages(): array
    {
        return [
            'code.required' => __('Vui lòng nhập mã giảm giá'),
            'customer_phone.required' => __('Vui lòng nhập số điện thoại trước khi áp mã'),
            'customer_phone.regex' => __('Số điện thoại không hợp lệ'),
            'items.required' => __('Giỏ hàng đang trống'),
        ];
    }
}
