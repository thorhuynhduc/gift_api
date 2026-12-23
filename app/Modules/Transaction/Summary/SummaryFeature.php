<?php

namespace App\Modules\Transaction\Summary;

use App\Modules\Transaction\Get\GetCriteria;
use App\Modules\Transaction\Get\GetRequest;
use Core\Models\Transaction;
use Core\Services\BaseFeatures;

class SummaryFeature extends BaseFeatures
{
    public function handle(GetRequest $request): array
    {
        $query = Transaction::query();
        (new GetCriteria($request->query()))->apply($query);

        $income  = (int)(clone $query)->where('type', 'income')->sum('amount');
        $expense = (int)(clone $query)->where('type', 'expense')->sum('amount');

        return [
            'income'  => $income,
            'expense' => $expense,
            'balance' => $income - $expense,
            'count'   => (clone $query)->count(),
        ];
    }
}
