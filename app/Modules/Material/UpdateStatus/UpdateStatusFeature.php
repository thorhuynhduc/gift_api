<?php

namespace App\Modules\Material\UpdateStatus;

use Core\Models\Material;
use Core\Services\BaseFeatures;

class UpdateStatusFeature extends BaseFeatures
{
    public function handle(UpdateStatusRequest $request, $id): mixed
    {
        $entity = Material::findOrFail($id);

        return $entity->update(['status' => $request->get('status')]);
    }
}
