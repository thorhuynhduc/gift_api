<?php

namespace Core\Models\Concerns;

/**
 * Dùng chung cho mọi thứ giảm được tiền: thẻ ưu đãi (`Promo`) và mã riêng
 * dùng một lần (`PromoCode`). Nhờ vậy Checkout chỉ cần gọi discountFor() mà
 * không quan tâm mã đến từ bảng nào.
 *
 * Model dùng trait phải có: discount_type, discount_value, max_discount.
 */
trait CalculatesDiscount
{
    public const TYPE_PERCENT = 'percent';

    public const TYPE_FIXED = 'fixed';

    /**
     * Số tiền được giảm cho một đơn có tạm tính $subtotal (đồng, đã làm tròn).
     * Không bao giờ vượt quá $subtotal — đơn không thể âm tiền.
     */
    public function discountFor(int $subtotal): int
    {
        $raw = $this->discount_type === self::TYPE_FIXED
            ? (int) round((float) $this->discount_value)
            : (int) round($subtotal * ((float) $this->discount_value) / 100);

        if ($this->max_discount !== null) {
            $raw = min($raw, (int) $this->max_discount);
        }

        return max(0, min($raw, $subtotal));
    }
}
