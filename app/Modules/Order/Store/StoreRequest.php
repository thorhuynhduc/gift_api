<?php

namespace App\Modules\Order\Store;

use Core\Helpers\PhoneHelper;
use Core\Http\Requests\Concerns\NormalizesCustomerPhone;
use Core\Http\Requests\FormRequest;

class StoreRequest extends FormRequest
{
    use NormalizesCustomerPhone;

    public function rules(): array
    {
        return [
            'customer_name' => 'required|string|max:255',
            'customer_phone' => ['required', 'regex:'.PhoneHelper::REGEX],
            'delivery_address' => 'required|string',
            'delivery_time' => 'required|date',
            'deposit_amount' => 'nullable|numeric|min:0',
            'payment_status' => 'nullable|in:unpaid,prepaid,paid',
            'promo_code' => 'nullable|string|max:64',
            'note' => 'nullable|string',
            // Phí giao cộng vào total_amount (sau khi trừ mã giảm giá); lời chúc in thiệp
            'shipping_fee' => 'nullable|integer|min:0|max:5000000',
            'card_message' => 'nullable|string|max:1000',
            'images' => 'nullable|array|max:6',
            'images.*' => 'string|exists:order_images,uuid',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'nullable|exists:products,id',
            'items.*.name' => 'required_without:items.*.product_id|nullable|string|max:255',
            'items.*.unit_price' => 'required_without:items.*.product_id|nullable|numeric|min:0',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.image' => 'nullable|string|exists:order_item_images,uuid',
            'items.*.bouquet' => 'nullable|array',
            'items.*.bouquet.*.name' => 'required_with:items.*.bouquet|string|max:255',
            'items.*.bouquet.*.quantity' => 'nullable|integer|min:1',
            'items.*.bouquet.*.unit' => 'nullable|string|max:50',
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
            'items.required' => 'Vui lòng thêm ít nhất 1 sản phẩm/bó hoa',
            'items.*.name.required_without' => 'Vui lòng nhập tên bó hoa custom',
            'items.*.unit_price.required_without' => 'Vui lòng nhập giá cho bó hoa custom',
        ];
    }
}
