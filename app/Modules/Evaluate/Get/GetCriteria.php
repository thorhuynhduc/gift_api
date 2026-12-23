<?php

namespace App\Modules\Evaluate\Get;

use Core\Criteria\Criteria;
use Illuminate\Database\Query\Builder;

class GetCriteria extends Criteria
{
    protected array $criteria
        = [
            'product_id',
        ];

    protected function criteriaProductId(\Illuminate\Database\Eloquent\Builder|Builder $query, $value): void
    {
        $query->where('product_id', $value);
    }
}
