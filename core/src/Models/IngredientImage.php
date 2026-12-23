<?php

namespace Core\Models;

use Core\Models\Concerns\HasImageUrls;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @method static create(array $array)
 * @method static where(string $string, mixed $image)
 */
class IngredientImage extends Model
{
    use HasImageUrls;

    protected $table = 'ingredient_images';

    protected $fillable
        = [
            'ingredient_id', 'name', 'uuid', 'extension', 'path', 'key', 'path_thumbnail', 'path_medium',
        ];

    protected $appends
        = [
            'url',
            'url_thumbnail',
            'url_medium',
        ];

    public function ingredient(): BelongsTo
    {
        return $this->belongsTo(Ingredient::class);
    }
}
