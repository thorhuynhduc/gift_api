<?php

namespace App\Modules\Category\Update;

use Core\Models\Category;
use Core\Models\CategoryImage;
use Core\Services\BaseFeatures;

class UpdateFeature extends BaseFeatures
{
    public function handle(UpdateRequest $request, $id)
    {
        $entity = Category::findOrFail($id);

        $entity->name = ! empty(request('name')) ? request('name') : $entity->name;

        // has() chứ không empty(): xoá trắng ô = bỏ bản tiếng Anh, website quay về tiếng Việt
        foreach (\Core\Enums\Language::columns(['name', 'description']) as $field) {
            if (request()->has($field)) {
                $entity->{$field} = trim((string) request($field)) ?: null;
            }
        }
        $entity->description = ! empty(request('description')) ? request('description') : $entity->description;
        $entity->status = ! empty(request('status')) ? request('status') : $entity->status;

        $entity->save();

        if ($request->get('images')) {
            CategoryImage::where('category_id', $entity->id)->whereNotIn('uuid', $request->get('images'))->delete();

            foreach ($request->get('images') as $image) {
                if (! CategoryImage::where('uuid', $image)->where('category_id', $entity->id)->exists()) {
                    CategoryImage::where('uuid', $image)->update(['category_id' => $entity->id]);
                }
            }
        }

        return $entity;
    }
}
