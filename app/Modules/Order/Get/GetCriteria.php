<?php

namespace App\Modules\Order\Get;

use Carbon\Carbon;
use Core\Criteria\Criteria;
use Core\Models\Order;
use Illuminate\Database\Query\Builder;

class GetCriteria extends Criteria
{
    protected array $criteria = [
        'customer_name',
        'customer_phone',
        'product_name',
        'order_status',
        'payment_status',
        'start_date',
        'end_date',
        'delivery_date',
        'delivery_from',
        'delivery_to',
        'urgent',
    ];

    /**
     * Khoảng ngày giao (lịch đặt hoa ở admin lấy nguyên một tháng một lần).
     *
     * Ngày gửi lên là ngày theo lịch VN; cột `delivery_time` lưu UTC nên phải
     * quy đổi hai đầu mốc, không thì đơn giao 7h sáng VN rơi sang ngày hôm
     * trước và biến mất khỏi ô lịch của nó.
     */
    protected function criteriaDeliveryFrom(\Illuminate\Database\Eloquent\Builder|Builder $query, $value): void
    {
        $query->where('delivery_time', '>=', $this->mocVn($value)->startOfDay()->setTimezone($this->tzApp()));
    }

    protected function criteriaDeliveryTo(\Illuminate\Database\Eloquent\Builder|Builder $query, $value): void
    {
        $query->where('delivery_time', '<=', $this->mocVn($value)->endOfDay()->setTimezone($this->tzApp()));
    }

    /**
     * Ngày VN → Carbon ở múi giờ VN. Phải cắt đầu/cuối ngày TRƯỚC rồi mới đổi
     * múi giờ; đổi trước rồi mới `startOfDay()` là cắt theo ngày UTC, lệch 7h.
     */
    private function mocVn(string $value): Carbon
    {
        return Carbon::parse($value, 'Asia/Ho_Chi_Minh');
    }

    private function tzApp(): string
    {
        return config('app.timezone', 'UTC');
    }

    protected function criteriaUrgent(\Illuminate\Database\Eloquent\Builder|Builder $query, $value): void
    {
        if (! $value) {
            return;
        }

        $query->whereIn('order_status', Order::ACTIVE_STATUSES)
            ->where('delivery_time', '<=', now()->addHours(12));
    }

    protected function criteriaProductName(\Illuminate\Database\Eloquent\Builder|Builder $query, $value): void
    {
        $query->whereHas('orderItems.product', function ($q) use ($value) {
            $q->where('name', 'LIKE', "%$value%");
        });
    }

    protected function criteriaCustomerName(\Illuminate\Database\Eloquent\Builder|Builder $query, $value): void
    {
        $query->where('customer_name', 'LIKE', "%$value%");
    }

    protected function criteriaCustomerPhone(\Illuminate\Database\Eloquent\Builder|Builder $query, $value): void
    {
        $query->where('customer_phone', 'LIKE', "%$value%");
    }

    protected function criteriaOrderStatus(\Illuminate\Database\Eloquent\Builder|Builder $query, $value): void
    {
        $query->where('order_status', $value);
    }

    protected function criteriaPaymentStatus(\Illuminate\Database\Eloquent\Builder|Builder $query, $value): void
    {
        $query->where('payment_status', $value);
    }

    protected function criteriaStartDate(\Illuminate\Database\Eloquent\Builder|Builder $query, $value): void
    {
        $query->whereDate('created_at', '>=', $value);
    }

    protected function criteriaEndDate(\Illuminate\Database\Eloquent\Builder|Builder $query, $value): void
    {
        $query->whereDate('created_at', '<=', $value);
    }

    protected function criteriaDeliveryDate(\Illuminate\Database\Eloquent\Builder|Builder $query, $value): void
    {
        // $value là ngày theo lịch VN (từ input date của admin) — quy đổi ranh giới ngày sang
        // timezone luu tru cua app (UTC) truoc khi loc, tranh lech ngay gan nua dem.
        $appTz = config('app.timezone', 'UTC');
        $start = Carbon::parse($value, 'Asia/Ho_Chi_Minh')->startOfDay()->setTimezone($appTz);
        $end = Carbon::parse($value, 'Asia/Ho_Chi_Minh')->endOfDay()->setTimezone($appTz);

        $query->whereBetween('delivery_time', [$start, $end]);
    }
}
