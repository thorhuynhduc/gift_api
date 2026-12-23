<?php

namespace Core\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Buổi workshop cắm hoa. `starts_at` lưu UTC; số chỗ còn lại tính ở
 * App\Services\WorkshopBookingService::seatsTaken().
 */
class Workshop extends Model
{
    use \Core\Models\Concerns\Translatable;

    /** Trường có cột dịch <field>_<mã> (en, ko, zh, ru, ja, es). */
    public const TRANSLATABLE = ['title', 'summary', 'description', 'takeaway'];

    use SoftDeletes;

    public const STATUS_DRAFT = 'draft';

    public const STATUS_OPEN = 'open';

    public const STATUS_CLOSED = 'closed';

    public const STATUSES = [self::STATUS_DRAFT, self::STATUS_OPEN, self::STATUS_CLOSED];

    protected $table = 'workshops';

    protected $fillable = [
        'uuid', 'slug', 'title', 'title_en', 'summary', 'summary_en', 'description', 'description_en',
        'takeaway', 'takeaway_en', 'location', 'starts_at', 'duration_minutes', 'price', 'capacity', 'status',
    ];

    protected $casts = [
        'starts_at' => 'datetime',
        'price' => 'integer',
        'capacity' => 'integer',
        'duration_minutes' => 'integer',
    ];

    public function images(): HasMany
    {
        return $this->hasMany(WorkshopImage::class)->where('is_banner', false)->orderBy('id');
    }

    /** Ảnh nền phía sau tấm vé (không có thì website lấy ảnh đầu tiên). */
    public function banner(): HasOne
    {
        return $this->hasOne(WorkshopImage::class)->where('is_banner', true)->latestOfMany();
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(WorkshopBooking::class);
    }
}
