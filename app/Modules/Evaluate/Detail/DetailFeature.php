<?php

namespace App\Modules\Evaluate\Detail;

use Core\Models\Evaluate;
use Core\Services\BaseFeatures;

class DetailFeature extends BaseFeatures
{
    public function handle(DetailRequest $request, $id)
    {
        return Evaluate::with(['product'])->where('id', $id)->firstOrFail();
    }
}
