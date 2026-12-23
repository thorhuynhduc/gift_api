<?php

namespace App\Modules\ColorTone\Get;

use Core\Criteria\Criteria;
use Illuminate\Database\Query\Builder;

class GetCriteria extends Criteria
{
    protected array $criteria
        = [
            'name',
            'description',
            'status',
        ];

    protected function criteriaName(\Illuminate\Database\Eloquent\Builder|Builder $query, $value): void
    {
        $query->where('name', 'LIKE', "%$value%");
    }

    protected function criteriaDescription(\Illuminate\Database\Eloquent\Builder|Builder $query, $value): void
    {
        $query->where('description', 'LIKE', "%$value%");
    }

    protected function criteriaStatus(\Illuminate\Database\Eloquent\Builder|Builder $query, $value): void
    {
        $query->where('status', $value);
    }
}
