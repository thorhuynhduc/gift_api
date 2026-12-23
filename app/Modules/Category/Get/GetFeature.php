<?php

namespace App\Modules\Category\Get;

use Core\Models\Category;
use Core\Services\BaseFeatures;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class GetFeature extends BaseFeatures
{
    public function handle(GetRequest $request): LengthAwarePaginator
    {
        $relations = ['images'];

        $query = Category::query()->with($relations)->select('*');

        (new GetCriteria($request->query()))->apply($query);

        return $query
            ->orderByDesc('id')
            ->paginate($request->input('per_page', 100000));
    }
}
