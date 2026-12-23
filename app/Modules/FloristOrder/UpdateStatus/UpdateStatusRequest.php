<?php

namespace App\Modules\FloristOrder\UpdateStatus;

use App\Enums\OrderStatus;
use Core\Http\Requests\FormRequest;

class UpdateStatusRequest extends FormRequest
{
    /**
     * Thợ CHỈ được đẩy đơn qua ba mốc trong xưởng. Cố tình không cho họ đặt
     * `completed`, `cancelled`, `refunded` — mấy trạng thái đó dính tiền và phải
     * do người ở admin quyết.
     */
    public const CHO_PHEP = [
        OrderStatus::PREPARING,
        OrderStatus::DELIVERING,
        OrderStatus::DELIVERED,
    ];

    public function rules(): array
    {
        return [
            'order_status' => 'required|in:'.implode(',', self::CHO_PHEP),
        ];
    }

    public function messages(): array
    {
        return [
            'order_status.in' => 'Thợ chỉ được chuyển sang: đang làm, đang giao, đã giao.',
        ];
    }
}
