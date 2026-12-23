<?php

namespace App\Modules\Transaction\Get;

use Core\Models\Transaction;
use Core\Services\BaseFeatures;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class GetFeature extends BaseFeatures
{
    public function handle(GetRequest $request): LengthAwarePaginator
    {
        $query = Transaction::query()->select('transactions.*');

        (new GetCriteria($request->query()))->apply($query);

        return $query->orderByDesc('occurred_at')->orderByDesc('id')
            ->paginate($request->input('per_page', 20));
    }
}
