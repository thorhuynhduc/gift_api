<?php

namespace Core\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @method static create(array $array)
 * @method static findOrFail($id)
 */
class Setting extends Model
{
    protected $table = 'settings';

    protected $fillable
        = [
            'type',
            'label',
            'value',
            'icon',
            'sort_order',
            'status',
        ];
}
