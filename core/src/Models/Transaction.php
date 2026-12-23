<?php

namespace Core\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @method static create(array $array)
 * @method static findOrFail($id)
 * @method static query()
 */
class Transaction extends Model
{
    protected $table = 'transactions';

    protected $fillable
        = [
            'type', 'amount', 'category', 'note', 'occurred_at', 'created_by',
        ];

    protected $casts
        = [
            'occurred_at' => 'date:Y-m-d',
            'amount' => 'integer',
        ];
}
