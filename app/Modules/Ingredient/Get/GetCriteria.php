<?php

namespace App\Modules\Ingredient\Get;

use App\Services\SuggestedPrice;
use Core\Criteria\Criteria;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Query\Builder;

/**
 * Lọc danh sách loài hoa (màn Loài hoa ở admin). Giá trị rỗng = không lọc.
 * Cờ có/không dùng '1' / '0'.
 */
class GetCriteria extends Criteria
{
    protected array $criteria
        = [
            'name',
            'status',
            'kind',                  // hoa | la | phu_kien
            'in_stock',              // 1 còn hàng · 0 hết hàng
            'has_price',             // 1 đã có giá · 0 chưa có giá (giá 0 / trống)
            'is_fragile',            // 1 dễ dập · 0 không
            'is_container',          // 1 vỏ đựng · 0 không
            'wastage',               // custom = đặt hao hụt riêng · default = dùng mặc định
            'used',                  // 1 đang có trong công thức mẫu nào đó · 0 chưa mẫu nào dùng
            'has_image',             // 1 đã có ảnh · 0 chưa có ảnh
            'flower_source_id',      // filter by flower source
            'days_since_update_gt',  // updated > X days ago
            'days_since_update_lt',  // updated ≤ X days ago
            'never_updated',         // 1 chưa cập nhật lần nào
            'days_since_update',     // 'never' = chưa cập nhật · số N = đã quá N ngày chưa cập nhật
        ];

    private static function rong($value): bool
    {
        return $value === '' || $value === null;
    }

    protected function criteriaName(EloquentBuilder|Builder $query, $value): void
    {
        if (! self::rong($value)) {
            $query->where('name', 'LIKE', "%$value%");
        }
    }

    protected function criteriaStatus(EloquentBuilder|Builder $query, $value): void
    {
        if (! self::rong($value)) {
            $query->where('status', 'LIKE', "%$value%");
        }
    }

    protected function criteriaKind(EloquentBuilder|Builder $query, $value): void
    {
        if (in_array($value, SuggestedPrice::KINDS, true)) {
            $query->where('kind', $value);
        }
    }

    protected function criteriaInStock(EloquentBuilder|Builder $query, $value): void
    {
        if (! self::rong($value)) {
            $query->where('in_stock', (int) (bool) $value);
        }
    }

    protected function criteriaHasPrice(EloquentBuilder|Builder $query, $value): void
    {
        if (self::rong($value)) {
            return;
        }
        $value ? $query->where('price', '>', 0)
            : $query->where(fn ($q) => $q->whereNull('price')->orWhere('price', '<=', 0));
    }

    protected function criteriaIsFragile(EloquentBuilder|Builder $query, $value): void
    {
        if (! self::rong($value)) {
            $query->where('is_fragile', (int) (bool) $value);
        }
    }

    protected function criteriaIsContainer(EloquentBuilder|Builder $query, $value): void
    {
        if (! self::rong($value)) {
            $query->where('is_container', (int) (bool) $value);
        }
    }

    protected function criteriaWastage(EloquentBuilder|Builder $query, $value): void
    {
        if ($value === 'custom') {
            $query->whereNotNull('wastage_percent');
        } elseif ($value === 'default') {
            $query->whereNull('wastage_percent');
        }
    }

    protected function criteriaHasImage(EloquentBuilder|Builder $query, $value): void
    {
        if (self::rong($value)) {
            return;
        }
        $anh = fn ($q) => $q->selectRaw('1')->from('ingredient_images as ii')
            ->whereColumn('ii.ingredient_id', 'ingredients.id');
        $value ? $query->whereExists($anh) : $query->whereNotExists($anh);
    }

    protected function criteriaUsed(EloquentBuilder|Builder $query, $value): void
    {
        if (self::rong($value)) {
            return;
        }
        $dung = fn ($q) => $q->selectRaw('1')->from('product_ingredients as pi')
            ->join('products as p', 'p.id', '=', 'pi.product_id')
            ->whereNull('p.deleted_at')
            ->whereColumn('pi.ingredient_id', 'ingredients.id');
        $value ? $query->whereExists($dung) : $query->whereNotExists($dung);
    }

    protected function criteriaFlowerSourceId(EloquentBuilder|Builder $query, $value): void
    {
        if (! self::rong($value)) {
            $query->where('flower_source_id', (int) $value);
        }
    }

    protected function criteriaDaysSinceUpdateGt(EloquentBuilder|Builder $query, $value): void
    {
        if (self::rong($value)) {
            return;
        }
        $query->whereNotNull('last_updated_at')
            ->whereRaw('TIMESTAMPDIFF(DAY, last_updated_at, NOW()) > ?', [(int) $value]);
    }

    protected function criteriaDaysSinceUpdateLt(EloquentBuilder|Builder $query, $value): void
    {
        if (self::rong($value)) {
            return;
        }
        $query->whereNotNull('last_updated_at')
            ->whereRaw('TIMESTAMPDIFF(DAY, last_updated_at, NOW()) <= ?', [(int) $value]);
    }

    protected function criteriaNeverUpdated(EloquentBuilder|Builder $query, $value): void
    {
        if (! self::rong($value) && $value) {
            $query->whereNull('last_updated_at');
        }
    }

    protected function criteriaDaysSinceUpdate(EloquentBuilder|Builder $query, $value): void
    {
        if (self::rong($value)) {
            return;
        }
        if ($value === 'never') {
            $query->whereNull('last_updated_at');

            return;
        }
        $query->whereNotNull('last_updated_at')
            ->whereRaw('TIMESTAMPDIFF(DAY, last_updated_at, NOW()) > ?', [(int) $value]);
    }
}
