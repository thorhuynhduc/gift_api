<?php

namespace App\Modules\Order\UpdateInfo;

use Core\Helpers\PhoneHelper;
use Core\Http\Requests\Concerns\NormalizesCustomerPhone;
use Core\Http\Requests\FormRequest;

class UpdateInfoRequest extends FormRequest
{
    use NormalizesCustomerPhone;

    public function rules(): array
    {
        return [
            'customer_name' => 'required|string|max:255',
            // 9–15 chữ số, khớp với ô nhập ở trang thanh toán. UpdateRequest cũ
            // bắt tối thiểu 10 nên số cố định Đà Nẵng (9 số) bị từ chối.
            'customer_phone' => ['required', 'regex:'.PhoneHelper::REGEX],
            'delivery_address' => 'required|string|max:500',
            'delivery_time' => 'required|date',
            'note' => 'nullable|string|max:1000',
            'card_message' => 'nullable|string|max:1000',
            'bouquet_quantity' => 'nullable|integer|min:1|max:999',
            // Tuỳ chọn: có gửi thì total_amount đổi đúng phần chênh lệch phí ship
            'shipping_fee' => 'nullable|integer|min:0|max:5000000',
        ];
    }

    public function messages(): array
    {
        return [
            'customer_name.required' => 'Vui lòng nhập tên người nhận',
            'customer_phone.required' => 'Vui lòng nhập số điện thoại',
            'customer_phone.regex' => 'Số điện thoại không hợp lệ',
            'delivery_address.required' => 'Vui lòng nhập địa chỉ giao hàng',
            'delivery_time.required' => 'Vui lòng chọn thời gian giao',
            'delivery_time.date' => 'Thời gian giao không hợp lệ',
        ];
    }
}
