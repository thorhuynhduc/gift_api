<?php

namespace App\Services;

use App\Enums\OrderStatus;
use Core\Models\OrderFloristOffer;
use Illuminate\Support\Facades\DB;

/**
 * Xử lý việc thợ bấm "Tôi nhận đơn".
 *
 * Điểm khó duy nhất: hai thợ bấm cùng lúc. Chốt chặn nằm ở **DB**, không phải ở
 * PHP — cùng cách repo này đã dùng cho mã giảm giá (xem PromoService: "Chặn dùng
 * lại nằm ở DB — UPDATE ... WHERE used_at IS NULL"). Kiểm tra bằng
 * `if ($order->florist_id === null)` rồi mới update là sai: giữa hai câu lệnh có
 * khoảng trống để request kia chen vào, và cả hai đều tưởng mình thắng.
 */
class FloristClaimService
{
    public function __construct(private FloristDispatcher $dispatcher) {}

    /**
     * @return array{ok: bool, ly_do: ?string}
     */
    public function nhan(OrderFloristOffer $offer): array
    {
        $order = $offer->order;

        if (! $order) {
            return ['ok' => false, 'ly_do' => 'Đơn không còn tồn tại.'];
        }

        if (in_array($order->order_status, [OrderStatus::CANCELLED, OrderStatus::REFUNDED], true)) {
            return ['ok' => false, 'ly_do' => 'Đơn này đã bị huỷ.'];
        }

        // Một câu UPDATE có điều kiện = một phép so-sánh-và-đặt nguyên tử. Chỉ
        // request nào làm đổi đúng 1 dòng mới là người thắng.
        $thang = DB::table('orders')
            ->where('id', $order->id)
            ->whereNull('florist_id')
            ->update([
                'florist_id' => $offer->florist_id,
                'assigned_at' => now(),
                // Chỉ đẩy trạng thái khi đơn còn ở giai đoạn đầu. Đơn đã
                // 'preparing' trở đi mà kéo về 'assigned' là đi lùi tiến độ.
                'order_status' => DB::raw(
                    "CASE WHEN order_status IN ('new','confirmed') THEN 'assigned' ELSE order_status END"
                ),
                'updated_at' => now(),
            ]);

        if ($thang !== 1) {
            $order->refresh()->loadMissing('florist');

            return [
                'ok' => false,
                'ly_do' => 'Đơn đã có '.($order->florist->name ?? 'thợ khác').' nhận trước.',
            ];
        }

        $offer->update(['claimed_at' => now()]);
        $order->refresh()->loadMissing('florist');

        // Báo cho những thợ còn lại. Đặt SAU khi đã thắng để không bao giờ gửi
        // tin "đã có người nhận" cho một cuộc tranh chấp mình thua.
        $this->dispatcher->baoDaCoNguoiNhan($order, $order->florist);

        return ['ok' => true, 'ly_do' => null];
    }

    /** Thợ bấm "Tôi không nhận" — chỉ ghi dấu, không đụng vào đơn. */
    public function tuChoi(OrderFloristOffer $offer): void
    {
        $offer->update(['declined_at' => now()]);
    }
}
