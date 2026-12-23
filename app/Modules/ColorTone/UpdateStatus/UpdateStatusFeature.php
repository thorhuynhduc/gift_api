<?php

namespace App\Modules\ColorTone\UpdateStatus;

use Core\Models\ColorTone;
use Core\Services\BaseFeatures;

class UpdateStatusFeature extends BaseFeatures
{
    public function handle(UpdateStatusRequest $request, $id): mixed
    {
        $entity = ColorTone::findOrFail($id);

        return $entity->update(['status' => $request->get('status')]);
    }
}
