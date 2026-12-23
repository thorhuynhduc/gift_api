<?php

namespace App\Modules\Category\Delete;

use Core\Models\Category;
use Core\Services\BaseFeatures;
use Illuminate\Support\Facades\DB;

class DeleteFeature extends BaseFeatures
{
    public function handle(DeleteRequest $request, $id)
    {
        $entity = Category::findOrFail($id);

        DB::table('category_product')->where('category_id', $entity->id)->delete();

        return $entity->delete();
    }
}
