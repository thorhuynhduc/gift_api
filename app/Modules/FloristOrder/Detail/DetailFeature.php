<?php

namespace App\Modules\FloristOrder\Detail;

use App\Enums\OrderStatus;
use App\Services\FloristOrderView;
use Core\Models\OrderFloristOffer;
use Core\Services\BaseFeatures;

class DetailFeature extends BaseFeatures
{
    public function __construct(private FloristOrderView $view) {}

    public function handle(string $token): array
    {
        $offer = OrderFloristOffer::with(array_merge(
            ['florist:id,name,phone', 'order.florist:id,name'],
            array_map(fn ($r) => 'order.'.$r, FloristOrderView::WITH)
        ))->where('token', $token)->firstOrFail();

        $order = $offer->order;

        return [
            'florist' => ['id' => $offer->florist->id, 'name' => $offer->florist->name],
            // Ai đang giữ đơn: null = còn trống, khác id của mình = mình đã trượt.
            'held_by' => $order->florist ? ['id' => $order->florist->id, 'name' => $order->florist->name] : null,
            'is_mine' => $order->florist_id === $offer->florist_id,
            'can_claim' => $order->florist_id === null
                && ! in_array($order->order_status, [OrderStatus::CANCELLED, OrderStatus::REFUNDED], true),
            'declined_at' => $offer->declined_at,
            // Phần chung với link xem đơn (FloristOrder/View) + tình trạng và giá trị
            // đơn: thợ được mời cần biết đơn còn trống không và đáng bao nhiêu.
            'order' => $this->view->thongTin($order) + [
                'order_status' => $order->order_status,
                'order_status_label' => OrderStatus::LABELS[$order->order_status] ?? $order->order_status,
                'total_amount' => (int) round((float) $order->total_amount),
            ],
        ];
    }
}
