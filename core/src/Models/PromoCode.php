<?php

namespace Core\Models;

use Core\Models\Concerns\CalculatesDiscount;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Mã giảm giá riêng, phát cho một khách, dùng đúng một lần.
 *
 * Chiến dịch đang dùng: khách follow Facebook/TikTok/Instagram → nhắn admin →
 * admin tạo một mã ở màn "Mã giảm giá" rồi gửi riêng cho khách đó.
 *
 * @method static create(array $array)
 * @method static findOrFail($id)
 */
class PromoCode extends Model
{
    use CalculatesDiscount;

    protected $table = 'promo_codes';

    protected $fillable = [
        'code', 'discount_type', 'discount_value', 'max_discount',
        'channel', 'issued_to', 'note', 'status',
        'used_at', 'used_by_phone', 'used_order_id', 'used_discount_amount',
    ];

    protected $casts = [
        'discount_value' => 'decimal:2',
        'max_discount' => 'integer',
        'status' => 'integer',
        'used_at' => 'datetime',
        'used_discount_amount' => 'integer',
    ];

    protected $appends = ['is_used'];

    /** Các kênh mạng xã hội mã được phát ra (dùng để thống kê kênh nào hiệu quả). */
    public const CHANNELS = ['facebook', 'tiktok', 'instagram', 'other'];

    public function getIsUsedAttribute(): bool
    {
        return $this->used_at !== null;
    }

    public function usedOrder(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'used_order_id');
    }
}
