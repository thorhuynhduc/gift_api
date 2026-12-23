<?php

namespace App\Modules\Transaction\Store;

use Core\Models\Transaction;
use Core\Services\BaseFeatures;

class StoreFeature extends BaseFeatures
{
    public function handle(StoreRequest $request): Transaction
    {
        return Transaction::create([
            'type'        => $request->input('type'),
            'amount'      => $request->input('amount'),
            'category'    => $request->input('category'),
            'note'        => $request->input('note'),
            'occurred_at' => $request->input('occurred_at'),
            'created_by'  => optional($request->user())->name ?? 'Admin',
        ]);
    }
}
