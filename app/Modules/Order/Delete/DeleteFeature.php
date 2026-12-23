<?php

namespace App\Modules\Order\Delete;

use Core\Models\Order;
use Core\Models\OrderImage;
use Core\Models\OrderItemImage;
use Core\Models\PromoCode;
use Core\Models\PromoRedemption;
use Core\Services\BaseFeatures;
use Illuminate\Support\Facades\DB;

/**
 * Xoá đơn khỏi database, không phải ẩn đi.
 *
 * Bản cũ chỉ gọi `$order->delete()` và tin vào khoá ngoại. Nhưng chỉ
 * `order_items` là CASCADE; những thứ còn lại nằm lại thành rác:
 *
 *   - `promo_redemptions.order_id` là SET NULL → dòng lượt dùng VẪN CÒN, nên mã
 *     giảm giá tiếp tục bị coi là đã dùng. Xoá đơn để lên lại là kẹt luôn —
 *     đúng tình huống gặp ngày 30/07 với mã HOADN20.
 *   - `promo_codes.used_order_id` là SET NULL → mã riêng vẫn bị đánh dấu đã tiêu.
 *   - `order_images`, `order_item_images`, `payments` KHÔNG có khoá ngoại nào →
 *     bản ghi mồ côi ở lại mãi.
 *
 * Nên xoá đơn giờ hoàn lại luôn mã giảm giá: đơn không còn tồn tại thì không có
 * lý gì giữ mã ở trạng thái đã dùng.
 */
class DeleteFeature extends BaseFeatures
{
    public function handle(DeleteRequest $request, $id): bool
    {
        return DB::transaction(function () use ($id) {
            /** @var Order $order */
            $order = Order::findOrFail($id);

            $this->hoanLaiMaGiamGia($order);

            // Ảnh không có khoá ngoại nên phải tự dọn, nếu không sẽ mồ côi
            OrderItemImage::whereIn('order_item_id', $order->orderItems()->pluck('id'))->delete();
            OrderImage::where('order_id', $order->id)->delete();

            DB::table('payments')->where('order_id', $order->id)->delete();

            // order_items tự xoá theo CASCADE
            return (bool) $order->delete();
        });
    }

    /** Trả lại quyền dùng mã cho khách, vì đơn đã bị xoá hẳn. */
    private function hoanLaiMaGiamGia(Order $order): void
    {
        foreach (PromoRedemption::where('order_id', $order->id)->get() as $luot) {
            // Mã riêng dùng một lần: mở lại để còn phát cho khách
            if ($luot->promo_code_id) {
                PromoCode::where('id', $luot->promo_code_id)->update([
                    'used_at' => null,
                    'used_by_phone' => null,
                    'used_order_id' => null,
                    'used_discount_amount' => null,
                ]);
            }

            // Xoá dòng lượt dùng để giải phóng giới hạn theo số điện thoại
            $luot->delete();
        }
    }
}
