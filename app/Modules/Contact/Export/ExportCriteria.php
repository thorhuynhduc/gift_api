<?php

namespace App\Modules\Contact\Export;

use Core\Criteria\Criteria;
use Illuminate\Database\Query\Builder;

class ExportCriteria extends Criteria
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
