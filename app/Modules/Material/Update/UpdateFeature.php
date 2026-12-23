<?php

namespace App\Modules\Material\Update;

use Core\Models\Material;
use Core\Services\BaseFeatures;

class UpdateFeature extends BaseFeatures
{
    public function handle(UpdateRequest $request, $id)
    {
        $entity = Material::findOrFail($id);

        $entity->name = ! empty(request('name')) ? request('name') : $entity->name;

        // has() chứ không empty(): xoá trắng ô = bỏ bản dịch, website quay về tên tiếng Việt

        foreach (\Core\Enums\Language::columns(['name']) as $cot) {
            if (request()->has($cot)) {
                $entity->{$cot} = trim((string) request($cot)) ?: null;
            }
        }
        $entity->description = ! empty(request('description')) ? request('description') : $entity->description;
        $entity->status = ! empty(request('status')) ? request('status') : $entity->status;

        $entity->save();

        return $entity;
    }
}
