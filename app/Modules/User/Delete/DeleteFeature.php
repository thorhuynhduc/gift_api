<?php

namespace App\Modules\User\Delete;

use Core\Models\User;
use Core\Services\BaseFeatures;

class DeleteFeature extends BaseFeatures
{
    public function handle(DeleteRequest $request, $id)
    {
        $entity = User::findOrFail($id);

        return $entity->delete();
    }
}
