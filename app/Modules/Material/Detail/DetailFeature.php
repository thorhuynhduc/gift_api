<?php

namespace App\Modules\Material\Detail;

use Core\Models\Material;
use Core\Services\BaseFeatures;

class DetailFeature extends BaseFeatures
{
    public function handle(DetailRequest $request, $id)
    {
        return Material::where('id', $id)->firstOrFail();
    }
}
