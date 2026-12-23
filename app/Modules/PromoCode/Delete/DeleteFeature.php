<?php

namespace App\Modules\PromoCode\Delete;

use App\Enums\ExceptionCode;
use App\Exceptions\BusinessException;
use Core\Models\PromoCode;
use Core\Services\BaseFeatures;

class DeleteFeature extends BaseFeatures
{
    public function handle(DeleteRequest $request, $id): bool
    {
        /** @var PromoCode $entity */
        $entity = PromoCode::findOrFail($id);

        // Xoá mã đã dùng là xoá luôn dấu vết "đơn này được giảm nhờ mã nào",
        // trong khi đơn thì vẫn còn. Muốn dọn danh sách thì tắt (status = 0).
        throw_if(
            $entity->is_used,
            BusinessException::class,
            'Mã "'.$entity->code.'" đã được sử dụng'.$this->orderRef($entity)
            .' nên không xoá được. Muốn ẩn khỏi danh sách thì tắt mã.',
            ExceptionCode::PROMO_CODE_LOCKED
        );

        return (bool) $entity->delete();
    }

    /** Đơn có thể đã bị xoá (FK nullOnDelete) — khi đó đừng in ra "đơn #" trống trơn. */
    private function orderRef(PromoCode $promoCode): string
    {
        return $promoCode->used_order_id ? ' cho đơn #'.$promoCode->used_order_id : '';
    }
}
