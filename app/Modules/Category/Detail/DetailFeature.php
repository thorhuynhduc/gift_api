<?php

namespace App\Modules\Category\Detail;

use Core\Models\Category;
use Core\Services\BaseFeatures;

class DetailFeature extends BaseFeatures
{
    public function handle(DetailRequest $request, $id)
    {
        return Category::with(['images'])->where('id', $id)->firstOrFail();
    }
}
