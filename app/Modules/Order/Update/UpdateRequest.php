<?php

namespace App\Modules\Order\Update;

use App\Enums\OrderStatus;
use Core\Helpers\PhoneHelper;
use Core\Http\Requests\Concerns\NormalizesCustomerPhone;
use Core\Http\Requests\FormRequest;

class UpdateRequest extends FormRequest
{
    use NormalizesCustomerPhone;

    public function rules(): array
    {
        return [
            'customer_name' => 'required|string|max:255',
            'customer_phone' => ['required', 'regex:'.PhoneHelper::REGEX],
            'delivery_address' => 'required|string',
            'delivery_time' => 'required|date',
            'order_status' => 'required|'.OrderStatus::rule(),
            'payment_status' => 'required|in:prepaid,unpaid,paid',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1',
            // Key size (App\Services\ProductSizes) — bắt buộc khi mẫu có bảng size, kiểm ở Feature
            'items.*.size' => 'nullable|string|max:20',
        ];
    }
}
