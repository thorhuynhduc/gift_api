<?php

namespace App\Modules\Order\UpdateStatus;

use App\Enums\OrderStatus;
use Core\Http\Requests\FormRequest;

class UpdateStatusRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'order_status' => 'required|'.OrderStatus::rule(),
            'payment_status' => 'sometimes|in:prepaid,unpaid,paid',
        ];
    }

    public function messages(): array
    {
        return [
            'order_status.required' => 'Vui lòng chọn trạng thái đơn',
            'order_status.in' => 'Trạng thái đơn không hợp lệ',
        ];
    }
}
