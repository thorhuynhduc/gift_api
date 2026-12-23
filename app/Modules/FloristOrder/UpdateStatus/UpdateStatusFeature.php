<?php

namespace App\Modules\FloristOrder\UpdateStatus;

use App\Enums\ExceptionCode;
use App\Enums\OrderStatus;
use App\Exceptions\BusinessException;
use Core\Models\OrderFloristOffer;
use Core\Services\BaseFeatures;

class UpdateStatusFeature extends BaseFeatures
{
    public function handle(UpdateStatusRequest $request, string $token): array
    {
        $offer = OrderFloristOffer::with('order')->where('token', $token)->firstOrFail();
        $order = $offer->order;

        // Chỉ người ĐANG giữ đơn mới đổi được tiến độ. Không kiểm chỗ này thì một
        // thợ đã trượt vẫn còn token và vẫn đẩy được trạng thái đơn của người khác.
        throw_if(
            $order->florist_id !== $offer->florist_id,
            BusinessException::class,
            'Bạn không phải người đang nhận đơn này.',
            ExceptionCode::BAD_REQUEST
        );

        throw_if(
            in_array($order->order_status, [OrderStatus::CANCELLED, OrderStatus::REFUNDED, OrderStatus::COMPLETED], true),
            BusinessException::class,
            'Đơn đã chốt, không đổi được tiến độ nữa.',
            ExceptionCode::BAD_REQUEST
        );

        $order->order_status = $request->input('order_status');
        $order->save();

        return [
            'order_status' => $order->order_status,
            'order_status_label' => OrderStatus::LABELS[$order->order_status] ?? $order->order_status,
        ];
    }
}
