<?php

namespace App\Enums;

class OrderStatus
{
    /**
     * Đơn website vừa tạo nhưng khách CHƯA trả tiền.
     *
     * Không nằm trong ::ALL nên admin không set tay được — chỉ Checkout đặt vào
     * và PaymentReconciler đẩy sang `new` khi PayOS báo tiền về. Đơn ở trạng
     * thái này bị ẩn khỏi danh sách/thống kê: khách bấm "Huỷ" ở màn PayOS thì
     * nó nằm lại đây vĩnh viễn thay vì thành đơn rác nhân viên phải dọn tay.
     */
    public const PENDING_PAYMENT = 'pending_payment';

    public const NEW = 'new';

    public const CONFIRMED = 'confirmed';

    public const ASSIGNED = 'assigned';

    public const PREPARING = 'preparing';

    public const DELIVERING = 'delivering';

    public const DELIVERED = 'delivered';

    public const COMPLETED = 'completed';

    public const CANCELLED = 'cancelled';

    public const REFUNDED = 'refunded';

    public const ALL = [
        self::NEW,
        self::CONFIRMED,
        self::ASSIGNED,
        self::PREPARING,
        self::DELIVERING,
        self::DELIVERED,
        self::COMPLETED,
        self::CANCELLED,
        self::REFUNDED,
    ];

    public const LABELS = [
        self::PENDING_PAYMENT => 'Chờ thanh toán',
        self::NEW => 'Mới',
        self::CONFIRMED => 'Đã xác nhận',
        self::ASSIGNED => 'Đã gán florist',
        self::PREPARING => 'Đang làm',
        self::DELIVERING => 'Đang giao',
        self::DELIVERED => 'Đã giao',
        self::COMPLETED => 'Hoàn tất',
        self::CANCELLED => 'Huỷ',
        self::REFUNDED => 'Hoàn tiền',
    ];

    public static function rule(): string
    {
        return 'in:'.implode(',', self::ALL);
    }
}
