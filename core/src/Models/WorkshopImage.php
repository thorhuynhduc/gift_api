<?php

namespace Core\Models;

use Core\Models\Concerns\HasImageUrls;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkshopImage extends Model
{
    use HasImageUrls;

    protected $table = 'workshop_images';

    protected $fillable = [
        'workshop_id', 'is_banner', 'name', 'uuid', 'extension', 'path', 'key', 'path_thumbnail', 'path_medium',
    ];

    protected $casts = ['is_banner' => 'boolean'];

    protected $appends = ['url', 'url_thumbnail', 'url_medium'];

    public function workshop(): BelongsTo
    {
        return $this->belongsTo(Workshop::class);
    }
}
