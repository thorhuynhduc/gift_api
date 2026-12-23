<?php

namespace Core\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    protected $table = 'orders';

    /*
     * Link xem đơn của thợ (/don-tho/<token>) — chỉ admin thấy (Order/Detail gọi
     * makeVisible). Ẩn mặc định để không lọt ra response nào có cả model đơn.
     */
    protected $hidden = ['florist_view_token'];

    protected $fillable = [
        'uuid',
        'customer_name',
        'customer_phone',
        'delivery_address',
        'delivery_place_id',
        'delivery_distance_km',
        'delivery_time',
        'order_status',
        'payment_status',
        'created_by',
        'florist_id',
        'assigned_at',
        'total_amount',
        'deposit_amount',
        'shipping_fee',
        'bouquet_quantity',
        'note',
        'card_message',
    ];

    protected $casts = [
        'delivery_time' => 'datetime',
        'assigned_at' => 'datetime',
        'total_amount' => 'decimal:2',
        'deposit_amount' => 'decimal:2',
        'shipping_fee' => 'integer',
        'delivery_distance_km' => 'float',
        'bouquet_quantity' => 'integer',
    ];

    protected $appends = ['urgency', 'next_action', 'remaining_amount', 'paid_amount'];

    public const ACTIVE_STATUSES = ['new', 'confirmed', 'assigned', 'preparing', 'delivering'];

    /**
     * Mức độ khẩn của đơn dựa trên thời gian giao (chỉ tính đơn đang xử lý):
     * overdue = quá giờ giao, urgent = còn <= 3h, soon = còn <= 12h, none = còn lại.
     */
    public function getUrgencyAttribute(): string
    {
        if (! in_array($this->order_status, self::ACTIVE_STATUSES) || empty($this->delivery_time)) {
            return 'none';
        }

        $hoursLeft = ($this->delivery_time->getTimestamp() - now()->getTimestamp()) / 3600;

        if ($hoursLeft < 0) {
            return 'overdue';
        }
        if ($hoursLeft <= 3) {
            return 'urgent';
        }
        if ($hoursLeft <= 12) {
            return 'soon';
        }

        return 'none';
    }

    /**
     * Gợi ý "việc cần làm" tiếp theo cho đơn (để nhắc nhân viên/florist).
     */
    public function getNextActionAttribute(): ?string
    {
        return [
            'new' => 'Cần xác nhận đơn',
            'confirmed' => 'Cần gán florist',
            'assigned' => 'Báo florist bắt đầu làm hoa',
            'preparing' => 'Chụp ảnh duyệt & chuẩn bị giao',
            'delivering' => 'Theo dõi giao hàng',
        ][$this->order_status] ?? null;
    }

    /**
     * Số tiền còn phải thu của khách.
     *
     * `payment_status = paid` là đã thu đủ, bất kể `deposit_amount` ghi bao
     * nhiêu: cột đó chỉ lưu khoản khách ứng trước lúc đặt, không phải tổng số
     * tiền đã nhận. Trước đây trừ thuần nên đơn cọc dù đã thu nốt vẫn hiện
     * "còn phải thu" ở admin lẫn trang tra cứu của khách.
     */
    public function getRemainingAmountAttribute(): float
    {
        if ($this->payment_status === 'paid') {
            return 0;
        }

        return max(0, (float) $this->total_amount - (float) $this->deposit_amount);
    }

    /**
     * Số tiền khách đã thực trả — đối xứng với `remaining_amount`.
     *
     * `deposit_amount` KHÔNG phải con số này: nó chỉ ghi khoản ứng trước lúc
     * đặt và không đổi khi khách trả nốt. Đơn 800k ứng 400k rồi chuyển đủ, admin
     * bấm "đã thanh toán" thì trang tra cứu vẫn khoe "đã ứng trước 400.000₫" —
     * khách tưởng shop chưa ghi nhận nốt 400k kia.
     *
     * Giữ nguyên `deposit_amount` trong DB vì đó là dữ liệu có thật (đối chiếu
     * sổ quỹ, biết đơn nào từng cọc); chỉ tính lại con số để hiển thị.
     */
    public function getPaidAmountAttribute(): float
    {
        if ($this->payment_status === 'paid') {
            return (float) $this->total_amount;
        }

        return min((float) $this->deposit_amount, (float) $this->total_amount);
    }

    /**
     * Lượt dùng mã giảm giá gắn với đơn này (nếu khách có nhập mã lúc đặt).
     * hasOne vì mỗi đơn chỉ áp được một mã.
     */
    public function promoRedemption(): HasOne
    {
        return $this->hasOne(PromoRedemption::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(OrderImage::class);
    }

    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'order_items')
            ->withPivot(['quantity', 'unit_price', 'subtotal'])
            ->withTimestamps();
    }

    /** Thợ đang nhận đơn. null = chưa ai nhận. */
    public function florist(): BelongsTo
    {
        return $this->belongsTo(Florist::class);
    }

    /** Các phiếu mời đã bắn cho thợ — giữ lại để biết đã mời ai, ai nhận. */
    public function floristOffers(): HasMany
    {
        return $this->hasMany(OrderFloristOffer::class);
    }
}
