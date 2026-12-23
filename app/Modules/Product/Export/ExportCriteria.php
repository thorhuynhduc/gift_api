<?php

namespace App\Modules\Product\Export;

use Core\Criteria\Criteria;
use Illuminate\Database\Query\Builder;

class ExportCriteria extends Criteria
{
    protected array $criteria
        = [
            'name',
            'description',
            'status',
            'type',
            'protection_level',
        ];

    protected function criteriaName(\Illuminate\Database\Eloquent\Builder|Builder $query, $value): void
    {
        $query->where('name', 'LIKE', "%$value%");
    }

    protected function criteriaDescription(\Illuminate\Database\Eloquent\Builder|Builder $query, $value): void
    {
        $query->where('description', 'LIKE', "%$value%");
    }

    protected function criteriaType(\Illuminate\Database\Eloquent\Builder|Builder $query, $value): void
    {
        $query->where('type', 'LIKE', "%$value%");
    }

    protected function criteriaStatus(\Illuminate\Database\Eloquent\Builder|Builder $query, $value): void
    {
        $query->where('status', 'LIKE', "%$value%");
    }

    protected function criteriaProtectionLevel(\Illuminate\Database\Eloquent\Builder|Builder $query, $value): void
    {
        $query->where('protection_level', 'LIKE', "%$value%");
    }
}
