<?php

namespace App\Modules\User\Export;

use Core\Criteria\Criteria;
use Illuminate\Database\Query\Builder;

class ExportCriteria extends Criteria
{
    protected array $criteria
        = [
            'name',
            'email',
            'phone',
            'age',
        ];

    protected function criteriaName(\Illuminate\Database\Eloquent\Builder|Builder $query, $value): void
    {
        $query->where('name', 'LIKE', "%$value%");
    }

    protected function criteriaEmail(\Illuminate\Database\Eloquent\Builder|Builder $query, $value): void
    {
        $query->where('email', 'LIKE', "%$value%");
    }

    protected function criteriaPhone(\Illuminate\Database\Eloquent\Builder|Builder $query, $value): void
    {
        $query->where('phone', 'LIKE', "%$value%");
    }

    protected function criteriaAge(\Illuminate\Database\Eloquent\Builder|Builder $query, $value): void
    {
        $query->where('age', $value);
    }
}
