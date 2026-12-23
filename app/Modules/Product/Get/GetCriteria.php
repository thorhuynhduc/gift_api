<?php

namespace App\Modules\Product\Get;

use Core\Criteria\Criteria;
use Illuminate\Database\Query\Builder;

class GetCriteria extends Criteria
{
    /**
     * `is_sellable` lọc theo diện bán: `1` đang bán, `0` chưa bán.
     *
     * Gửi `0` vẫn lọc được — `Criteria::filterParam()` chỉ loại giá trị `null`,
     * không loại chuỗi `"0"`. Bộ lọc này độc lập với việc ẩn hàng chưa bán khỏi
     * website: chỗ đó nằm ở `GetFeature` khi `available=1`, và hai điều kiện AND
     * với nhau nên khách gửi kèm `is_sellable=0` cũng không moi ra được gì.
     */
    protected array $criteria
        = [
            'name',
            'short_description',
            'description',
            'additional_information',
            'status',
            'price',
            'is_sale',
            'is_new',
            'is_sold',
            'is_sellable',
            // Giá tự động theo giá đề xuất: `1` đang bật, `0` giá tay (admin lọc ở danh sách sản phẩm)
            'price_auto',
            // Gói phức tạp: `1` bật, `0` không
            'complex_wrap',
            'material_id',
        ];

    /** Lọc theo chất liệu: một id, hoặc nhiều id ngăn bởi dấu phẩy ("2,3"). */
    protected function criteriaMaterialId(\Illuminate\Database\Eloquent\Builder|Builder $query, $value): void
    {
        $ids = array_filter(array_map('intval', explode(',', (string) $value)));

        if ($ids) {
            $query->whereIn('products.material_id', $ids);
        }
    }

    protected function criteriaName(\Illuminate\Database\Eloquent\Builder|Builder $query, $value): void
    {
        $query->where('name', 'LIKE', "%$value%");
    }

    protected function criteriaDescription(\Illuminate\Database\Eloquent\Builder|Builder $query, $value): void
    {
        $query->where('description', 'LIKE', "%$value%");
    }

    protected function criteriaType(\Illuminate\Database\Eloquent\Builder|Builder $query, $value): void
    {
        $query->where('type', 'LIKE', "%$value%");
    }

    protected function criteriaStatus(\Illuminate\Database\Eloquent\Builder|Builder $query, $value): void
    {
        $query->where('status', 'LIKE', "%$value%");
    }

    protected function criteriaProtectionLevel(\Illuminate\Database\Eloquent\Builder|Builder $query, $value): void
    {
        $query->where('protection_level', 'LIKE', "%$value%");
    }
}
