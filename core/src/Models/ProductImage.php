<?php

namespace Core\Models;

use Core\Models\Concerns\HasImageUrls;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @method static create(array $array)
 * @method static where(string $string, mixed $image)
 */
class ProductImage extends Model
{
    use HasImageUrls;

    protected $table = 'product_images';

    protected $fillable
        = [
            'product_id', 'name', 'uuid', 'extension', 'path', 'key', 'path_thumbnail', 'path_medium',
            'is_video',
        ];

    protected $casts
        = [
            'is_video' => 'integer',
        ];

    protected $appends
        = [
            'url',
            'url_thumbnail',
            'url_medium',
        ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
