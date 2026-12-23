<?php

namespace App\Modules\FlowerSource\Delete;

use Core\Models\FlowerSource;
use Core\Http\Controllers\Controller;

class DeleteFeature extends Controller
{
    public function __invoke($id)
    {
        $source = FlowerSource::findOrFail($id);
        $source->delete();
        return response()->noContent();
    }
}
