<?php

namespace Core\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Hoá đơn bán hàng của một đơn (tối đa một). Xem App\Modules\Order\Invoice.
 */
class Invoice extends Model
{
    protected $table = 'invoices';

    protected $fillable = ['order_id', 'number', 'issued_at', 'issued_by'];

    protected $casts = ['issued_at' => 'datetime'];

    /**
     * Shop đã phát hành 351 hoá đơn trước khi có chức năng này, nên hoá đơn
     * đầu tiên trong hệ thống là HD-000352. Cộng bù thay vì đặt AUTO_INCREMENT
     * để truncate/`data:purge` không làm số quay về 1.
     */
    public const NUMBER_OFFSET = 351;

    public static function numberFor(int $id): string
    {
        return sprintf('HD-%06d', $id + self::NUMBER_OFFSET);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
