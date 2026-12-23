<?php

namespace Core\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @method static where(string $string, $id)
 * @method static create(array $array)
 */
class CategoryProduct extends Model
{
    protected $table = 'category_product';

    protected $fillable
        = [
            'product_id', 'category_id',
        ];
}
