<?php

namespace Core\Models;

use Core\Models\Concerns\HasImageUrls;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @method static create(array $array)
 * @method static where(string $string, mixed $value)
 */
class BlogImage extends Model
{
    use HasImageUrls;

    protected $table = 'blog_images';

    protected $fillable
        = [
            'blog_id', 'name', 'uuid', 'extension', 'path', 'key', 'path_medium', 'path_thumbnail',
        ];

    protected $appends
        = [
            'url',
            'url_thumbnail',
            'url_medium',
        ];

    public function blog(): BelongsTo
    {
        return $this->belongsTo(Blog::class);
    }
}
