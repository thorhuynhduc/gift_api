<?php

namespace Core\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Bản dịch một bài blog sang MỘT ngôn ngữ (`locale` ∈ Core\Enums\Language::codes()).
 * Tiếng Việt không có dòng ở đây — bản gốc nằm ở `blogs`.
 */
class BlogTranslation extends Model
{
    protected $table = 'blog_translations';

    protected $fillable = [
        'blog_id', 'locale', 'title', 'slug', 'excerpt', 'content',
        'meta_title', 'meta_description', 'keywords', 'faq',
    ];

    protected $casts = [
        'faq' => 'array',
    ];

    public function blog(): BelongsTo
    {
        return $this->belongsTo(Blog::class);
    }
}
