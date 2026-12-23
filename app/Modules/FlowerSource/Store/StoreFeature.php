<?php

namespace App\Modules\FlowerSource\Store;

use Core\Models\FlowerSource;
use Core\Http\Controllers\Controller;

class StoreFeature extends Controller
{
    public function __invoke(StoreRequest $request)
    {
        $source = FlowerSource::create($request->validated());
        return $this->success($source, 201);
    }
}
