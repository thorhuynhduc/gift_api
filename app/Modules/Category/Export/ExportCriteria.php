<?php

namespace App\Modules\Category\Export;

use Core\Criteria\Criteria;
use Illuminate\Database\Query\Builder;

class ExportCriteria extends Criteria
{
    protected array $criteria
        = [
            'name',
            'address',
            'status',
            'type',
        ];

    protected function criteriaName(\Illuminate\Database\Eloquent\Builder|Builder $query, $value): void
    {
        $query->where('name', 'LIKE', "%$value%");
    }

    protected function criteriaAddress(\Illuminate\Database\Eloquent\Builder|Builder $query, $value): void
    {
        $query->where('address', 'LIKE', "%$value%");
    }

    protected function criteriaStatus(\Illuminate\Database\Eloquent\Builder|Builder $query, $value): void
    {
        $query->where('status', 'LIKE', "%$value%");
    }

    protected function criteriaType(\Illuminate\Database\Eloquent\Builder|Builder $query, $value): void
    {
        $query->where('type', 'LIKE', "%$value%");
    }
}
