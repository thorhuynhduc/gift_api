<?php

namespace App\Modules\Ingredient\Delete;

use App\Services\RecipePriceSync;
use Core\Models\Ingredient;
use Core\Services\BaseFeatures;

class DeleteFeature extends BaseFeatures
{
    public function handle(DeleteRequest $request, $id)
    {
        $entity = Ingredient::findOrFail($id);
        $sanPham = RecipePriceSync::productIdsUsing([$entity->id]);
        $ok = $entity->delete();

        // Công thức còn trỏ tới loài đã xoá = thiếu giá → các mẫu đó bị tắt bán khi đang bật
        // tự cập nhật; loài đã xoá không còn tính "hết hàng" → mẫu tự ẩn vì nó được xét lại
        RecipePriceSync::afterChange($sanPham, auth()->id());

        return $ok;
    }
}
