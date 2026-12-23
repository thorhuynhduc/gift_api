<?php

namespace App\Modules\ColorTone\Detail;

use Core\Models\ColorTone;
use Core\Services\BaseFeatures;

class DetailFeature extends BaseFeatures
{
    public function handle(DetailRequest $request, $id)
    {
        return ColorTone::where('id', $id)->firstOrFail();
    }
}
