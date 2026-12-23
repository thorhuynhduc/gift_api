<?php

namespace App\Modules\Evaluate\Delete;

use Core\Models\Evaluate;
use Core\Services\BaseFeatures;

class DeleteFeature extends BaseFeatures
{
    public function handle(DeleteRequest $request, $id)
    {
        $entity = Evaluate::findOrFail($id);

        return $entity->delete();
    }
}
