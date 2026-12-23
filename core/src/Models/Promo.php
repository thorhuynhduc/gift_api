<?php

namespace Core\Models;

use Core\Models\Concerns\CalculatesDiscount;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @method static create(array $array)
 * @method static findOrFail($id)
 */
class Promo extends Model
{
    use \Core\Models\Concerns\Translatable;

    /** Trường có cột dịch <field>_<mã> (en, ko, zh, ru, ja, es). */
    public const TRANSLATABLE = ['tag', 'stamp', 'title', 'description', 'cta_text', 'fine'];

    use CalculatesDiscount;

    protected $table = 'promos';

    protected $fillable
        = [
            'tag', 'stamp', 'value', 'value_prefix', 'value_unit', 'value_strike',
            'title', 'description', 'cta_text', 'cta_link', 'code', 'fine',
            'variant', 'sort_order', 'status',
            // dùng để tính tiền thật (khác các cột value* vốn chỉ để hiển thị)
            'discount_type', 'discount_value', 'max_discount',
            'first_order_only', 'per_phone_limit', 'max_redemptions', 'auto_apply',
            // bản tiếng Anh cho website /en — trống = hiện tiếng Việt
            'tag_en', 'stamp_en', 'title_en', 'description_en', 'cta_text_en', 'fine_en',
        ];

    protected $casts = [
        'discount_value' => 'decimal:2',
        'max_discount' => 'integer',
        'first_order_only' => 'integer',
        'per_phone_limit' => 'integer',
        'max_redemptions' => 'integer',
        'auto_apply' => 'integer',
        'status' => 'integer',
    ];

    public function redemptions(): HasMany
    {
        return $this->hasMany(PromoRedemption::class);
    }
}
