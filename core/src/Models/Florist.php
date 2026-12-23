<?php

namespace Core\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Thợ cắm hoa. KHÔNG phải `users` — thợ không đăng nhập admin, xem migration
 * 2026_08_05_000001 để biết lý do.
 *
 * @method static create(array $array)
 * @method static findOrFail($id)
 * @method static where(string $column, mixed $value)
 */
class Florist extends Model
{
    protected $table = 'florists';

    protected $fillable = [
        'uuid',
        'name',
        'phone',
        'telegram_chat_id',
        'telegram_link_code',
        'telegram_linked_at',
        'min_amount',
        'max_amount',
        'status',
        'note',
    ];

    protected $casts = [
        'telegram_linked_at' => 'datetime',
        'min_amount' => 'integer',
        'max_amount' => 'integer',
    ];

    protected $appends = ['telegram_linked'];

    /** Thợ chỉ nhận được tin khi đã nhắn cho bot ít nhất một lần. */
    public function getTelegramLinkedAttribute(): bool
    {
        return ! empty($this->telegram_chat_id);
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class, 'florist_category');
    }

    public function materials(): BelongsToMany
    {
        return $this->belongsToMany(Material::class, 'florist_material');
    }

    public function offers(): HasMany
    {
        return $this->hasMany(OrderFloristOffer::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /**
     * Đơn đang làm — dùng để xếp thứ tự ưu tiên khi mời và để admin thấy tải việc.
     * Không tính đơn đã giao/hoàn tất/huỷ.
     */
    public function dangLamCount(): int
    {
        return $this->orders()
            ->whereIn('order_status', ['assigned', 'preparing', 'delivering'])
            ->count();
    }
}
