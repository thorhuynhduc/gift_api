<?php

namespace Core\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @method static create(array $array)
 * @method static findOrFail($id)
 * @method static where(string $string, mixed $tag)
 * @method static whereNotIn(string $string, mixed $get)
 */
class Tag extends Model
{
    use \Core\Models\Concerns\Translatable;

    /** Trường có cột dịch <field>_<mã> (en, ko, zh, ru, ja, es). */
    public const TRANSLATABLE = ['name'];

    protected $table = 'tags';

    protected $fillable
        = [
            'name', 'name_en', 'description', 'status',
        ];

    public function products()
    {
        return $this->hasMany(Product::class, 'product_id');
    }
}
