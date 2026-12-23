<?php

namespace Core\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @method static where(string $string, $id)
 * @method static create(array $array)
 */
class ColorToneProduct extends Model
{
    protected $table = 'color_tone_product';

    protected $fillable
        = [
            'product_id', 'color_tone_id',
        ];
}
