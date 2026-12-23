<?php

namespace App\Modules\User\Get;

use Core\Models\User;
use Core\Services\BaseFeatures;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class GetFeature extends BaseFeatures
{
    public function handle(GetRequest $request): LengthAwarePaginator
    {
        $relations = ['images'];

        $query = User::query()->with($relations)->select('*');

        (new GetCriteria($request->query()))->apply($query);

        return $query
            ->orderBy('id')
            ->paginate($request->input('per_page', 100000));
    }
}
