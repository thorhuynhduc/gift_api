<?php

namespace Core\Models;

use Core\Models\Concerns\HasImageUrls;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @method static create(array $array)
 * @method static where(string $string, mixed $image)
 */
class UserImage extends Model
{
    use HasImageUrls;

    protected $table = 'user_images';

    protected $fillable
        = [
            'user_id', 'name', 'uuid', 'extension', 'path', 'key', 'path_thumbnail', 'path_medium',
        ];

    protected $appends
        = [
            'url',
            'url_thumbnail',
            'url_medium',
        ];

    public function users(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
