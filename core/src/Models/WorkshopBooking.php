<?php

namespace Core\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Lượt đăng ký workshop — xem App\Services\WorkshopBookingService. */
class WorkshopBooking extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_PAID = 'paid';

    public const STATUS_CANCELLED = 'cancelled';

    public const STATUS_EXPIRED = 'expired';

    protected $table = 'workshop_bookings';

    protected $fillable = [
        'uuid', 'workshop_id', 'name', 'phone', 'email', 'quantity', 'note', 'amount', 'status', 'source',
        'order_code', 'checkout_url', 'hold_until', 'paid_at', 'checked_in_at', 'locale',
    ];

    protected $casts = [
        'hold_until' => 'datetime',
        'paid_at' => 'datetime',
        'checked_in_at' => 'datetime',
        'quantity' => 'integer',
        'amount' => 'integer',
        'order_code' => 'integer',
    ];

    public function workshop(): BelongsTo
    {
        return $this->belongsTo(Workshop::class)->withTrashed();
    }
}
