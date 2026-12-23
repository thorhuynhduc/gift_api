<?php

namespace App\Modules\Material\Get;

use Core\Models\Material;
use Core\Services\BaseFeatures;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class GetFeature extends BaseFeatures
{
    public function handle(GetRequest $request): LengthAwarePaginator
    {
        $query = Material::query()->select('*');

        (new GetCriteria($request->query()))->apply($query);

        return $query
            ->orderByDesc('id')
            ->paginate($request->input('per_page', 100000));
    }
}
