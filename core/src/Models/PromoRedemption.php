<?php

namespace Core\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PromoRedemption extends Model
{
    protected $table = 'promo_redemptions';

    protected $fillable = [
        'promo_id',
        'promo_code_id',
        'code',
        'customer_phone',
        'order_id',
        'discount_amount',
    ];

    protected $casts = [
        'discount_amount' => 'integer',
    ];

    /** Thẻ ưu đãi dùng chung — null nếu khách dùng mã riêng. */
    public function promo(): BelongsTo
    {
        return $this->belongsTo(Promo::class);
    }

    /** Mã riêng dùng một lần — null nếu khách dùng thẻ ưu đãi chung. */
    public function promoCode(): BelongsTo
    {
        return $this->belongsTo(PromoCode::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
