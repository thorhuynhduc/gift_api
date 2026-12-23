<?php

namespace App\Modules\Evaluate\Export;

use Core\Criteria\Criteria;
use Illuminate\Database\Query\Builder;

class ExportCriteria extends Criteria
{
    protected array $criteria
        = [
            'description',
        ];

    protected function criteriaDescription(\Illuminate\Database\Eloquent\Builder|Builder $query, $value): void
    {
        $query->where('description', 'LIKE', "%$value%");
    }
}
