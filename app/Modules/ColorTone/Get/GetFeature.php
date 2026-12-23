<?php

namespace App\Modules\ColorTone\Get;

use Core\Models\ColorTone;
use Core\Services\BaseFeatures;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class GetFeature extends BaseFeatures
{
    public function handle(GetRequest $request): LengthAwarePaginator
    {
        $query = ColorTone::query()->select('*');

        (new GetCriteria($request->query()))->apply($query);

        return $query
            ->orderByDesc('id')
            ->paginate($request->input('per_page', 100000));
    }
}
