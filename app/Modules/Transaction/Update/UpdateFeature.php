<?php

namespace App\Modules\Transaction\Update;

use Core\Models\Transaction;
use Core\Services\BaseFeatures;

class UpdateFeature extends BaseFeatures
{
    public function handle(UpdateRequest $request, $id): Transaction
    {
        $entity = Transaction::findOrFail($id);
        $entity->fill($request->only(['type', 'amount', 'category', 'note', 'occurred_at']));
        $entity->save();

        return $entity;
    }
}
