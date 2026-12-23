<?php

namespace App\Modules\Transaction\Delete;

use Core\Models\Transaction;
use Core\Services\BaseFeatures;

class DeleteFeature extends BaseFeatures
{
    public function handle(DeleteRequest $request, $id): bool
    {
        return (bool)Transaction::findOrFail($id)->delete();
    }
}
