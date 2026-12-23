<?php

namespace App\Modules\Product\Delete;

use Core\Models\Product;
use Core\Services\BaseFeatures;
use Illuminate\Support\Facades\DB;

class DeleteFeature extends BaseFeatures
{
    public function handle(DeleteRequest $request, $id)
    {
        $entity = Product::findOrFail($id);

        DB::table('category_product')->where('product_id', $entity->id)->delete();
        DB::table('product_tag')->where('product_id', $entity->id)->delete();

        return $entity->delete();
    }
}
