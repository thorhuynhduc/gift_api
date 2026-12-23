<?php

namespace App\Modules\Evaluate\Update;

use Core\Models\Evaluate;
use Core\Services\BaseFeatures;

class UpdateFeature extends BaseFeatures
{
    public function handle(UpdateRequest $request, $id)
    {
        $entity = Evaluate::findOrFail($id);

        foreach (['name', 'email', 'evaluate', 'rating'] as $field) {
            if ($request->has($field)) {
                $entity->$field = request($field);
            }
        }

        $entity->save();

        return $entity;
    }
}
