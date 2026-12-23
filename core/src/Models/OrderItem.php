<?php

namespace Core\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class OrderItem extends Model
{
    protected $table = 'order_items';

    protected $fillable = [
        'order_id',
        'product_id',
        'name',
        'size',
        'quantity',
        'unit_price',
        'subtotal',
    ];

    /** Ảnh chụp size lúc đặt `{key, name, dimension, extra_price}` — null = mẫu không size. */
    protected $casts = ['size' => 'array'];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function image(): HasOne
    {
        return $this->hasOne(OrderItemImage::class);
    }
}
