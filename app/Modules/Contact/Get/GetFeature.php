<?php

namespace App\Modules\Contact\Get;

use Core\Models\Contact;
use Core\Services\BaseFeatures;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class GetFeature extends BaseFeatures
{
    public function handle(GetRequest $request): LengthAwarePaginator
    {
        $query = Contact::query()->select('*')->with('images');

        (new GetCriteria($request->query()))->apply($query);

        return $query
            ->orderByDesc('id')
            ->paginate($request->input('per_page', 15));
    }
}
