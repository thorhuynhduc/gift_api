<?php

namespace App\Modules\FlowerSource\Update;

use Core\Models\FlowerSource;
use Core\Http\Controllers\Controller;

class UpdateFeature extends Controller
{
    public function __invoke(UpdateRequest $request, $id)
    {
        $source = FlowerSource::findOrFail($id);
        $source->update($request->validated());
        return $this->success($source);
    }
}
