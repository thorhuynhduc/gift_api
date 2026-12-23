<?php

namespace App\Modules\PromoCode\Get;

use Core\Criteria\Criteria;
use Illuminate\Database\Query\Builder;

class GetCriteria extends Criteria
{
    protected array $criteria = [
        'code',
        'channel',
        'issued_to',
        'used',
        'status',
    ];

    /** Ô tìm kiếm chung: gõ mã hoặc tên khách được phát mã đều ra. */
    protected function criteriaCode(\Illuminate\Database\Eloquent\Builder|Builder $query, $value): void
    {
        $query->where(function ($q) use ($value) {
            $q->where('code', 'LIKE', "%$value%")
                ->orWhere('issued_to', 'LIKE', "%$value%");
        });
    }

    protected function criteriaIssuedTo(\Illuminate\Database\Eloquent\Builder|Builder $query, $value): void
    {
        $query->where('issued_to', 'LIKE', "%$value%");
    }

    /** used=1 → mã đã tiêu, used=0 → mã còn dùng được. */
    protected function criteriaUsed(\Illuminate\Database\Eloquent\Builder|Builder $query, $value): void
    {
        (int) $value === 1
            ? $query->whereNotNull('used_at')
            : $query->whereNull('used_at');
    }
}
