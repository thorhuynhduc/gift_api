<?php

namespace App\Services;

use Core\Models\Category;
use Core\Models\Ingredient;
use Illuminate\Support\Collection;

/**
 * Trang "tính giá nhanh" (/tinh-gia-nhanh): công thức AI đọc từ ảnh → giá bán đề xuất.
 *
 * Công khai nên CHỈ trả tên + số lượng + giá bán đề xuất — không trả giá nhập từng loài,
 * hao hụt hay chi phí từng khoản (giá nhập không công khai, xem CLAUDE.md gotcha 32).
 * Loài kho chưa có hoặc chưa có giá không tính được: bỏ khỏi phép tính, báo rõ để người xem biết
 * giá chưa đủ (`partial`).
 */
class QuickPriceCalculator
{
    /**
     * @param  array<int, array{id:?int,name:string,quantity:int,unit:string,aliases?:string}>  $recipe
     * @return array{components: array<int, array{name:string,quantity:int,unit:string,is_new:bool}>, price: ?int, partial: bool, missing: string[]}
     */
    public static function price(array $recipe): array
    {
        $ids = array_values(array_filter(array_column($recipe, 'id')));
        $ings = $ids ? Ingredient::whereIn('id', $ids)->get()->keyBy('id') : collect();
        $accessory = (int) Category::where('name', 'Bó Hoa')->value('accessory_cost');

        return self::compute($recipe, $ings, PricingConfig::get(), $accessory);
    }

    /**
     * Hàm thuần (không đụng DB) để test.
     *
     * @param  Collection<int, Ingredient>  $ings  theo id
     */
    public static function compute(array $recipe, Collection $ings, array $cfg, int $categoryAccessory = 0): array
    {
        $components = [];
        $lines = [];
        $missing = [];

        foreach ($recipe as $r) {
            $ing = ! empty($r['id']) ? $ings->get($r['id']) : null;
            $components[] = ['name' => $r['name'], 'quantity' => (int) $r['quantity'], 'unit' => $r['unit'], 'is_new' => ! $ing];

            if (! $ing || (int) $ing->price <= 0) {
                $missing[] = $r['name'];

                continue;
            }
            $lines[] = [
                'name' => $ing->name,
                'price' => (int) $ing->price,
                'quantity' => (int) $r['quantity'],
                'kind' => $ing->kind ?? SuggestedPrice::KIND_FLOWER,
                'is_fragile' => (bool) $ing->is_fragile,
                'wastage_percent' => $ing->wastage_percent === null ? null : (int) $ing->wastage_percent,
                'is_container' => (bool) $ing->is_container,
            ];
        }

        $price = null;
        if ($lines) {
            $res = SuggestedPrice::calculate($lines, $cfg, ['category_accessory' => $categoryAccessory]);
            $price = $res['status'] === SuggestedPrice::STATUS_OK ? (int) $res['suggested_price'] : null;
        }

        return [
            'components' => $components,
            'price' => $price,
            'partial' => $price !== null && $missing !== [],
            'missing' => array_values(array_unique($missing)),
        ];
    }
}
