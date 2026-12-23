<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/**
 * TỰ ĐỘNG cập nhật giá + ẩn/hiện sản phẩm theo công thức bó hoa.
 *
 * 1. GIÁ — chỉ mẫu bật cờ `products.price_auto` (admin bật ở form sản phẩm hoặc
 *    màn Giá đề xuất): đủ dữ liệu → ghi giá đề xuất (log, source 'auto'). Mẫu
 *    không bật cờ không bao giờ bị đổi giá.
 *
 * 2. ẨN/HIỆN — luôn chạy với mọi mẫu (visibilityFor()):
 *    - có loài hoa hết hàng (`ingredients.in_stock = 0`) → tắt bán, `hidden_reason = out_of_stock`
 *    - thiếu giá loài hoa → tắt bán, `hidden_reason = missing_price` (chỉ mẫu bật
 *      `price_auto` — không tính được giá thì không bán giá cũ; mẫu khác chỉ GIỮ ẩn
 *      nếu đã bị tự ẩn)
 *    - hết lý do → tự bật bán lại
 *    Mẫu admin tự tắt bán (`hidden_reason` null) không bao giờ bị tự bật.
 *
 * afterChange() là điểm gọi chung: sửa/xoá loài hoa (giá, loại, dễ dập, còn/hết
 * hàng), sửa/tạo sản phẩm, đổi bậc công thợ, đổi công tắc tăng giá; thêm
 * `prices:sync-recipe` 06:00 hằng ngày.
 */
class RecipePriceSync
{
    public const HIDDEN_MISSING_PRICE = 'missing_price';

    public const HIDDEN_OUT_OF_STOCK = 'out_of_stock';

    /** Settings mà đổi thì giá gốc của mẫu tự động phải tính lại (giá đề xuất là giá khách trả). */
    public const PRICE_RAISE_TYPES = [PriceRaise::SETTING_TYPE, PriceRaise::PERCENT_ACTIVE_TYPE, PriceRaise::PERCENT_TYPE];

    /** Bật/tắt cờ giá tự động cho các mẫu. Vừa bật thì đồng bộ những mẫu đó ngay. */
    public static function setAuto(array $productIds, bool $on, ?int $userId = null): array
    {
        DB::table('products')->whereIn('id', $productIds)->whereNull('deleted_at')->update(['price_auto' => $on]);

        return self::afterChange($productIds, $userId);
    }

    /**
     * Gọi sau mọi thay đổi có thể ảnh hưởng giá/ẩn hiện. $productIds null = mọi sản phẩm.
     *
     * @return array{updated: int, hidden: int[], shown: int[]}
     */
    public static function afterChange(?array $productIds = null, ?int $userId = null): array
    {
        if ($productIds === []) {
            return ['updated' => 0, 'hidden' => [], 'shown' => []];
        }

        $rows = ProductSuggestedPrices::forProducts($productIds);
        $updated = 0;

        DB::transaction(function () use ($rows, $userId, &$updated) {
            foreach ($rows as $r) {
                if ($r['price_auto'] && $r['status'] === SuggestedPrice::STATUS_OK && self::writePrice($r, $userId, 'auto')) {
                    $updated++;
                }
            }
        });

        return ['updated' => $updated] + self::applyVisibility($rows);
    }

    /** @return array{hidden: int[], shown: int[]} */
    private static function applyVisibility(array $rows): array
    {
        $hidden = [];
        $shown = [];

        DB::transaction(function () use ($rows, &$hidden, &$shown) {
            foreach ($rows as $r) {
                // Chỉ mẫu giá tự động mới bị ẩn vì thiếu giá
                $v = self::visibilityFor($r, $r['price_auto']);
                if ($v === null) {
                    continue;
                }
                DB::table('products')->where('id', $r['product_id'])->update($v);
                if ($v['is_sellable']) {
                    $shown[] = $r['product_id'];
                } else {
                    $hidden[] = $r['product_id'];
                }
            }
        });

        return ['hidden' => $hidden, 'shown' => $shown];
    }

    /**
     * Hàm thuần: cần đổi `is_sellable` / `hidden_reason` của một dòng
     * (ProductSuggestedPrices) thế nào. null = giữ nguyên.
     *
     * @return array{is_sellable: int, hidden_reason: string|null}|null
     */
    public static function visibilityFor(array $r, bool $hideMissingPrice): ?array
    {
        $tuAn = ! $r['is_sellable'] && $r['hidden_reason'] !== null;

        $lyDo = null;
        if (! empty($r['out_of_stock'])) {
            $lyDo = self::HIDDEN_OUT_OF_STOCK;
        } elseif ($r['status'] === SuggestedPrice::STATUS_MISSING_PRICE && ($hideMissingPrice || $tuAn)) {
            // Mẫu giá tay: không ẩn thêm vì thiếu giá, nhưng mẫu đang tự ẩn
            // (vd vừa hết lý do "hết hàng") mà vẫn thiếu giá thì để ẩn tiếp
            $lyDo = self::HIDDEN_MISSING_PRICE;
        }

        if ($r['is_sellable']) {
            return $lyDo ? ['is_sellable' => 0, 'hidden_reason' => $lyDo] : null;
        }
        if (! $tuAn || $lyDo === $r['hidden_reason']) {
            return null;   // admin tự tắt bán, hoặc lý do không đổi
        }

        return $lyDo ? ['is_sellable' => 0, 'hidden_reason' => $lyDo] : ['is_sellable' => 1, 'hidden_reason' => null];
    }

    /**
     * Ghi giá đề xuất của một dòng (ProductSuggestedPrices) vào `products.price`
     * + log. Không chạm `updated_at`: danh sách "phổ biến" sắp theo cột này, đổi
     * giá hàng loạt sẽ xáo lại mặt tiền. Trả false nếu giá đã đúng.
     */
    public static function writePrice(array $r, ?int $userId, string $source): bool
    {
        if ($r['apply_base_price'] === $r['base_price']) {
            return false;
        }

        DB::table('products')->where('id', $r['product_id'])->update(['price' => $r['apply_base_price']]);
        DB::table('product_price_logs')->insert([
            'product_id' => $r['product_id'],
            'old_price' => $r['base_price'],
            'new_price' => $r['apply_base_price'],
            'old_sell_price' => $r['current_price'],
            'new_sell_price' => $r['apply_sell_price'],
            'suggested_price' => $r['suggested_price'],
            'source' => $source,
            'user_id' => $userId,
            'created_at' => now(),
        ]);

        return true;
    }

    /** Id các sản phẩm (chưa xoá) có dùng những nguyên liệu này. */
    public static function productIdsUsing(array $ingredientIds): array
    {
        return DB::table('product_ingredients')->whereIn('ingredient_id', $ingredientIds)
            ->distinct()->pluck('product_id')->map(fn ($v) => (int) $v)->all();
    }
}
