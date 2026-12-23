<?php

namespace Core\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @method static create(array $array)
 * @method static findOrFail($id)
 */
class ProductIngredient extends Model
{
    protected $table = 'product_ingredients';

    protected $fillable
        = [
            'product_id',
            'ingredient_id',
            'quantity',
        ];
}
