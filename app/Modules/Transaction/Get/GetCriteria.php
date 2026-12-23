<?php

namespace App\Modules\Transaction\Get;

use Core\Criteria\Criteria;
use Illuminate\Database\Query\Builder;

class GetCriteria extends Criteria
{
    protected array $criteria = ['type', 'from', 'to', 'year', 'month', 'search'];

    protected function criteriaType(\Illuminate\Database\Eloquent\Builder|Builder $query, $value): void
    {
        $query->where('transactions.type', $value);
    }

    protected function criteriaFrom(\Illuminate\Database\Eloquent\Builder|Builder $query, $value): void
    {
        $this->queryDateFrom($query, 'occurred_at', $value);
    }

    protected function criteriaTo(\Illuminate\Database\Eloquent\Builder|Builder $query, $value): void
    {
        $this->queryDateTo($query, 'occurred_at', $value);
    }

    protected function criteriaYear(\Illuminate\Database\Eloquent\Builder|Builder $query, $value): void
    {
        $query->whereYear('transactions.occurred_at', $value);
    }

    protected function criteriaMonth(\Illuminate\Database\Eloquent\Builder|Builder $query, $value): void
    {
        $query->whereMonth('transactions.occurred_at', $value);
    }

    protected function criteriaSearch(\Illuminate\Database\Eloquent\Builder|Builder $query, $value): void
    {
        $query->where(function ($q) use ($value) {
            $q->where('transactions.note', 'like', "%$value%")
                ->orWhere('transactions.category', 'like', "%$value%");
        });
    }
}
