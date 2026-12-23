<?php

namespace Core\Models;

use Core\Models\Concerns\HasImageUrls;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @method static create(array $array)
 * @method static where(string $string, mixed $value)
 */
class OrderItemImage extends Model
{
    use HasImageUrls;

    protected $table = 'order_item_images';

    protected $fillable
        = [
            'order_item_id', 'name', 'uuid', 'extension', 'path', 'key', 'path_thumbnail', 'path_medium',
        ];

    protected $appends
        = [
            'url',
            'url_thumbnail',
            'url_medium',
        ];

    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class);
    }
}
