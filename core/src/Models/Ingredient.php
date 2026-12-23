<?php

namespace Core\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @method static create(array $array)
 * @method static findOrFail($id)
 */
class Ingredient extends Model
{
    protected $table = 'ingredients';

    protected $fillable
        = [
            'uuid',
            'name',
            'aliases',
            'price',
            'in_stock',
            'unit',
            'kind',
            'is_fragile',
            'wastage_percent',
            'is_container',
            'status',
            'flower_source_id',
            'last_updated_at',
        ];

    protected $casts = [
        'is_fragile' => 'boolean',
        'is_container' => 'boolean',
        'wastage_percent' => 'integer',
        'last_updated_at' => 'datetime',
    ];

    protected $appends = ['days_since_update', 'update_status'];

    protected $hidden = ['flower_source_id', 'last_updated_at'];

    /**
     * Nguyên liệu tạo mới mà chưa chọn loại (vd. tên hoa lạ gõ ở form sản phẩm,
     * firstOrCreate) thì đoán loại + dễ dập theo tên — xem IngredientClassifier.
     */
    protected static function booted(): void
    {
        static::creating(function (self $i) {
            if (! $i->kind) {
                $g = \App\Services\IngredientClassifier::guess((string) $i->name);
                $i->kind = $g['kind'];
                $i->is_fragile ??= $g['is_fragile'];
            }
            $i->is_fragile ??= false;
        });
    }

    public function images(): HasMany
    {
        return $this->hasMany(IngredientImage::class);
    }

    public function flowerSource(): BelongsTo
    {
        return $this->belongsTo(FlowerSource::class);
    }

    public function getDaysSinceUpdateAttribute()
    {
        if (!$this->last_updated_at) {
            return null;
        }
        return (int) $this->last_updated_at->diffInDays(now(), true);
    }

    public function getUpdateStatusAttribute()
    {
        if (!$this->last_updated_at) {
            return 'Chưa cập nhật';
        }
        $days = $this->days_since_update;
        if ($days <= 7) return 'Mới (≤7 ngày)';
        if ($days <= 30) return 'Hơi lâu (8–30 ngày)';
        return 'Lâu rồi (>30 ngày)';
    }
}
