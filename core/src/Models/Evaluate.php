<?php

namespace Core\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @method static create(array $array)
 * @method static findOrFail($id)
 */
class Evaluate extends Model
{
    protected $table = 'evaluates';

    protected $fillable
        = [
            'name', 'email', 'product_id', 'evaluate', 'rating',
        ];

    protected $casts
        = [
            'rating' => 'integer',
        ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id');
    }
}
