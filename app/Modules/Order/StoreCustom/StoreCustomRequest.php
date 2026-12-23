<?php

namespace App\Modules\Order\StoreCustom;

use Core\Helpers\PhoneHelper;
use Core\Http\Requests\Concerns\NormalizesCustomerPhone;
use Core\Http\Requests\FormRequest;

class StoreCustomRequest extends FormRequest
{
    use NormalizesCustomerPhone;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'customer_name' => 'required|string|max:255',
            'customer_phone' => ['required', 'regex:'.PhoneHelper::REGEX],
            'delivery_address' => 'required|string',
            'delivery_time' => 'required|date',
            'total_amount' => 'required|numeric|min:0',
            'bouquet_quantity' => 'nullable|integer|min:1',
            'deposit_amount' => 'nullable|numeric|min:0',
            'payment_status' => 'nullable|in:unpaid,prepaid,paid',
            'note' => 'nullable|string',
            'images' => 'nullable|array|max:6',
            'images.*' => 'string|exists:order_images,uuid',
            'items' => 'required|array|min:1',
            'items.*.name' => 'required|string|max:255',
            'items.*.quantity' => 'required|integer|min:1',
        ];
    }

    public function messages(): array
    {
        return [
            'customer_name.required' => 'Vui lòng nhập tên khách',
            'customer_phone.required' => 'Vui lòng nhập số điện thoại',
            'customer_phone.regex' => 'Số điện thoại không hợp lệ',
            'delivery_address.required' => 'Vui lòng nhập địa chỉ giao',
            'delivery_time.required' => 'Vui lòng chọn thời gian giao',
            'total_amount.required' => 'Vui lòng nhập giá bó hoa',
            'items.required' => 'Vui lòng thêm ít nhất 1 loại hoa',
            'items.*.name.required' => 'Thiếu tên hoa',
            'items.*.quantity.min' => 'Số lượng tối thiểu là 1',
        ];
    }
}
