<?php

namespace App\Modules\Contact\Get;

use Core\Criteria\Criteria;
use Illuminate\Database\Query\Builder;

class GetCriteria extends Criteria
{
    protected array $criteria
        = [
            'note',
        ];

    protected function criteriaNote(\Illuminate\Database\Eloquent\Builder|Builder $query, $value): void
    {
        $query->where('note', 'LIKE', "%$value%");
    }
}
