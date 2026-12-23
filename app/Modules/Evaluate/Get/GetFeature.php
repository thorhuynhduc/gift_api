<?php

namespace App\Modules\Evaluate\Get;

use Core\Models\Evaluate;
use Core\Services\BaseFeatures;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class GetFeature extends BaseFeatures
{
    public function handle(GetRequest $request): LengthAwarePaginator
    {
        $relations = [];

        $query = Evaluate::query()->with($relations)->select('*');

        (new GetCriteria($request->query()))->apply($query);

        return $query
            ->orderBy('id')
            ->paginate($request->input('per_page', 100000));
    }
}
