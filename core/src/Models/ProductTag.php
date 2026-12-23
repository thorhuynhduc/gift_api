<?php

namespace Core\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @method static where(string $string, $id)
 * @method static create(array $array)
 */
class ProductTag extends Model
{
    protected $table = 'product_tag';

    protected $fillable
        = [
            'product_id', 'tag_id',
        ];
}
