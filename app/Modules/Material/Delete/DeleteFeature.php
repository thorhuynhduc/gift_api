<?php

namespace App\Modules\Material\Delete;

use Core\Models\Material;
use Core\Models\Product;
use Core\Services\BaseFeatures;

class DeleteFeature extends BaseFeatures
{
    public function handle(DeleteRequest $request, $id)
    {
        $entity = Material::findOrFail($id);

        // Mỗi sản phẩm chỉ một chất liệu nên không có bảng trung gian: gỡ chất
        // liệu khỏi sản phẩm đang dùng, để lại id treo thì trang sản phẩm sẽ
        // hiện chất liệu rỗng mà không ai hiểu vì sao.
        Product::query()->where('material_id', $entity->id)->update(['material_id' => null]);

        return $entity->delete();
    }
}
