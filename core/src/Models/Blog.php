<?php

namespace Core\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @method static create(array $array)
 * @method static findOrFail($id)
 * @method static where(string $string, mixed $value)
 */
class Blog extends Model
{
    use SoftDeletes;

    protected $table = 'blogs';

    protected $fillable
        = [
            'uuid', 'title', 'slug', 'excerpt', 'content', 'category', 'status', 'published_at',
            'meta_title', 'meta_description', 'keywords', 'faq',
        ];

    protected $casts = [
        'faq' => 'array',
    ];

    public function images(): HasMany
    {
        return $this->hasMany(BlogImage::class);
    }

    /** Bản dịch sang các ngôn ngữ khác (xem BlogTranslation). */
    public function translations(): HasMany
    {
        return $this->hasMany(BlogTranslation::class);
    }

    /**
     * Bản dịch của MỘT ngôn ngữ, đầy đủ cột — luôn eager load kèm điều kiện locale
     * (`with(['currentTranslation' => fn ($q) => $q->where('locale', $mã)])`). Dùng ở danh
     * sách để khỏi nạp nội dung mọi bản dịch chỉ để dựng `alternates`.
     */
    public function currentTranslation(): HasOne
    {
        return $this->hasOne(BlogTranslation::class);
    }
}
