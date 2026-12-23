<?php

namespace Core\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * Phiếu mời một thợ nhận một đơn. Một đơn được mời cho nhiều thợ cùng lúc, ai
 * bấm nhận trước thì được (xem FloristClaimService).
 *
 * @method static create(array $array)
 * @method static where(string $column, mixed $value)
 * @method static firstOrCreate(array $attributes, array $values = [])
 */
class OrderFloristOffer extends Model
{
    protected $table = 'order_florist_offers';

    protected $fillable = [
        'order_id',
        'florist_id',
        'token',
        'notified_at',
        'claimed_at',
        'declined_at',
    ];

    protected $casts = [
        'notified_at' => 'datetime',
        'claimed_at' => 'datetime',
        'declined_at' => 'datetime',
    ];

    /**
     * Token là bí mật DUY NHẤT bảo vệ trang xem đơn của thợ — trang đó có số
     * điện thoại và địa chỉ khách. Phải đủ dài để không đoán/dò được; 40 ký tự
     * random của Str::random (62^40) là quá đủ và vẫn ngắn hơn cột 64.
     */
    public static function newToken(): string
    {
        do {
            $token = Str::random(40);
        } while (static::where('token', $token)->exists());

        return $token;
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function florist(): BelongsTo
    {
        return $this->belongsTo(Florist::class);
    }
}
