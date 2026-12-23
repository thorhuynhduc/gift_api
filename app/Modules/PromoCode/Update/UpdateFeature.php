<?php

namespace App\Modules\PromoCode\Update;

use App\Enums\ExceptionCode;
use App\Exceptions\BusinessException;
use Core\Models\PromoCode;
use Core\Services\BaseFeatures;

class UpdateFeature extends BaseFeatures
{
    /** Sửa được cả khi mã đã dùng — chỉ là ghi chú, không ảnh hưởng tiền đơn. */
    private array $safeFields = ['channel', 'issued_to', 'note'];

    private array $fields = [
        'code', 'discount_type', 'discount_value', 'max_discount',
        'channel', 'issued_to', 'note', 'status',
    ];

    public function handle(UpdateRequest $request, $id): PromoCode
    {
        /** @var PromoCode $entity */
        $entity = PromoCode::findOrFail($id);

        // Mã đã tiêu thì mức giảm của nó đã nằm trong tổng tiền của một đơn có
        // thật. Cho sửa sẽ khiến đơn cũ và mã hiển thị hai con số khác nhau, nên
        // chỉ mở phần ghi chú.
        $allowed = $entity->is_used ? $this->safeFields : $this->fields;

        $rejected = array_diff(array_keys($request->only($this->fields)), $allowed);

        throw_if(
            $entity->is_used && $rejected,
            BusinessException::class,
            'Mã "'.$entity->code.'" đã được sử dụng'.$this->orderRef($entity)
            .' nên không sửa được mức giảm hay tên mã. Chỉ sửa được ghi chú và người nhận.',
            ExceptionCode::PROMO_CODE_LOCKED
        );

        $entity->fill($request->only($allowed));
        $entity->save();

        return $entity;
    }

    /** Đơn có thể đã bị xoá (FK nullOnDelete) — khi đó đừng in ra "đơn #" trống trơn. */
    private function orderRef(PromoCode $promoCode): string
    {
        return $promoCode->used_order_id ? ' cho đơn #'.$promoCode->used_order_id : '';
    }
}
