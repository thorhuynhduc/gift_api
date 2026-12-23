<?php

namespace App\Modules\FloristOrder\View;

use App\Enums\OrderStatus;
use App\Services\FloristOrderView;
use Core\Models\Order;

/**
 * Link xem đơn chung cho thợ (/don-tho/<token>): shop tự gửi qua Zalo/Telegram,
 * không gắn với thợ nào, không có nút nhận đơn. KHÔNG trả tiền, thanh toán, tình
 * trạng — chỉ báo `cancelled` để thợ cầm link cũ không làm nhầm đơn đã huỷ.
 */
class ViewFeature
{
    public function __construct(private FloristOrderView $view) {}

    public function handle(string $token): array
    {
        $order = Order::with(FloristOrderView::WITH)
            ->where('florist_view_token', $token)
            ->firstOrFail();

        return [
            'order' => $this->view->thongTin($order),
            'cancelled' => in_array($order->order_status, [OrderStatus::CANCELLED, OrderStatus::REFUNDED], true),
        ];
    }
}
