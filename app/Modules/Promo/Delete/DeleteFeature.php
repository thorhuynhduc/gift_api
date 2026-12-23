<?php

namespace App\Modules\Promo\Delete;

use Core\Models\Promo;
use Core\Services\BaseFeatures;

class DeleteFeature extends BaseFeatures
{
    public function handle(DeleteRequest $request, $id): bool
    {
        return (bool) Promo::findOrFail($id)->delete();
    }
}
