<?php

namespace Core\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @method static create(array $array)
 * @method static findOrFail($id)
 */
class Category extends Model
{
    use \Core\Models\Concerns\Translatable;

    /** Trường có cột dịch <field>_<mã> (en, ko, zh, ru, ja, es). */
    public const TRANSLATABLE = ['name', 'description'];

    protected $table = 'categories';

    // Chi phí nội bộ cho giá đề xuất — không trả ra GET /categories công khai
    protected $hidden = ['accessory_cost'];

    protected $fillable
        = [
            'name', 'name_en', 'description', 'description_en', 'status',
        ];

    public function products()
    {
        return $this->hasMany(Product::class, 'category_id');
    }

    public function images(): HasMany
    {
        return $this->hasMany(CategoryImage::class);
    }
}
