<?php

namespace App\Modules\Florist\Get;

use Core\Criteria\Criteria;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Query\Builder;

class GetCriteria extends Criteria
{
    protected array $criteria
        = [
            'search',
            'status',
            'category_id',
            'material_id',
        ];

    protected function criteriaSearch(EloquentBuilder|Builder $query, $value): void
    {
        $query->where(function ($q) use ($value) {
            $q->where('name', 'LIKE', "%$value%")
                ->orWhere('phone', 'LIKE', "%$value%");
        });
    }

    protected function criteriaStatus(EloquentBuilder|Builder $query, $value): void
    {
        $query->where('status', $value);
    }

    protected function criteriaCategoryId(EloquentBuilder|Builder $query, $value): void
    {
        $query->whereHas('categories', fn ($q) => $q->whereIn('categories.id', explode(',', (string) $value)));
    }

    protected function criteriaMaterialId(EloquentBuilder|Builder $query, $value): void
    {
        $query->whereHas('materials', fn ($q) => $q->whereIn('materials.id', explode(',', (string) $value)));
    }
}
