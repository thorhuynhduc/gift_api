<?php

namespace App\Modules\Florist\Detail;

use Core\Models\Florist;
use Core\Services\BaseFeatures;

class DetailFeature extends BaseFeatures
{
    public function handle(DetailRequest $request, $id)
    {
        return Florist::with(['categories:id,name', 'materials:id,name'])
            ->where('id', $id)
            ->firstOrFail();
    }
}
