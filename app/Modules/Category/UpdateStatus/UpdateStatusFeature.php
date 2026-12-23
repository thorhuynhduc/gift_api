<?php

namespace App\Modules\Category\UpdateStatus;

use Core\Models\Category;
use Core\Services\BaseFeatures;

class UpdateStatusFeature extends BaseFeatures
{
    public function handle(UpdateStatusRequest $request, $id): mixed
    {
        $ForestArea = Category::findOrFail($id);

        return $ForestArea->update(['status' => $request->get('status')]);
    }
}
