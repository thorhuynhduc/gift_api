<?php

namespace App\Modules\PriceSuggestion;

use App\Services\PriceRaise;
use App\Services\PricingConfig;
use App\Services\ProductSuggestedPrices;
use App\Services\RecipePriceSync;
use App\Services\SuggestedPrice;
use Illuminate\Support\Facades\DB;

class PriceSuggestionFeature
{
    /** Mọi sản phẩm kèm giá đề xuất + đếm theo trạng thái (admin lọc/phân trang ở client). */
    public function list(): array
    {
        $items = array_values(ProductSuggestedPrices::forProducts());

        $counts = ['ok' => 0, 'below' => 0, 'above' => 0, 'missing_price' => 0, 'no_recipe' => 0, 'out_of_stock' => 0, 'auto' => 0];
        foreach ($items as $i) {
            $counts[$i['status']] = ($counts[$i['status']] ?? 0) + 1;
            if (! empty($i['below_suggested'])) {
                $counts['below']++;
            }
            // Bán cao hơn đề xuất — bỏ mẫu giá tạm chưa nhập
            if ($i['status'] === SuggestedPrice::STATUS_OK && $i['has_price'] && $i['diff'] < 0) {
                $counts['above']++;
            }
            if ($i['out_of_stock']) {
                $counts['out_of_stock']++;
            }
            if ($i['price_auto']) {
                $counts['auto']++;
            }
        }

        return [
            'items' => $items,
            'counts' => $counts,
            'config' => PricingConfig::get(),
            // Phụ kiện tự cộng theo danh mục (giấy gói / giỏ / kệ…) — sửa bằng PUT category-accessories
            'categories' => DB::table('categories')->orderBy('id')
                ->get(['id', 'name', 'accessory_cost'])
                ->map(fn ($c) => ['id' => (int) $c->id, 'name' => $c->name, 'accessory_cost' => (int) $c->accessory_cost])
                ->all(),
            'price_raise' => ['tiers' => PriceRaise::active(), 'percent' => PriceRaise::percent()],
        ];
    }

    /**
     * Ghi giá đề xuất vào `products.price` cho các sản phẩm đã chọn. Giá đề xuất
     * TÍNH LẠI ở đây, không nhận số từ client. Sản phẩm thiếu dữ liệu hoặc đã
     * đúng giá thì bỏ qua. Không chạm `updated_at`: danh sách "phổ biến" sắp theo
     * cột này, áp hàng loạt sẽ xáo lại mặt tiền.
     */
    public function apply(array $productIds, ?int $userId): array
    {
        $rows = ProductSuggestedPrices::forProducts(array_values(array_unique($productIds)));
        $applied = [];
        $skipped = [];

        DB::transaction(function () use ($rows, $userId, &$applied, &$skipped) {
            foreach ($rows as $r) {
                if ($r['status'] !== SuggestedPrice::STATUS_OK) {
                    $skipped[] = ['product_id' => $r['product_id'], 'reason' => $r['status']];

                    continue;
                }
                if (! RecipePriceSync::writePrice($r, $userId, 'suggested')) {
                    $skipped[] = ['product_id' => $r['product_id'], 'reason' => 'unchanged'];

                    continue;
                }
                $applied[] = [
                    'product_id' => $r['product_id'],
                    'old_sell_price' => $r['current_price'],
                    'new_sell_price' => $r['apply_sell_price'],
                ];
            }
        });

        $missing = array_diff($productIds, array_keys($rows));
        foreach ($missing as $id) {
            $skipped[] = ['product_id' => $id, 'reason' => 'not_found'];
        }

        return ['applied' => $applied, 'skipped' => $skipped];
    }

    /** Bật/tắt giá tự động cho các mẫu. Bật thì đổi giá ngay theo đề xuất. */
    public function setAuto(array $productIds, bool $on, ?int $userId): array
    {
        return ['price_auto' => $on, 'sync' => RecipePriceSync::setAuto(array_values(array_unique($productIds)), $on, $userId)];
    }

    /** Lưu bậc công thợ rồi tính lại cả bảng (đổi giá các mẫu giá tự động). */
    public function setLaborTiers(array $tiers, ?int $userId): array
    {
        $luu = PricingConfig::setLaborTiers($tiers);

        return ['labor_tiers' => $luu, 'sync' => RecipePriceSync::afterChange(null, $userId)];
    }

    /** Lưu bậc markup rồi tính lại cả bảng (đổi giá các mẫu giá tự động). */
    public function setMarkupTiers(array $tiers, ?int $userId): array
    {
        $luu = PricingConfig::setMarkupTiers($tiers);

        return ['markup_tiers' => $luu, 'sync' => RecipePriceSync::afterChange(null, $userId)];
    }

    /** Lưu công thức A–F rồi tính lại cả bảng (đổi giá các mẫu giá tự động). */
    public function setFormula(array $input, ?int $userId): array
    {
        return ['config' => PricingConfig::setFormula($input), 'sync' => RecipePriceSync::afterChange(null, $userId)];
    }

    /** Lưu phụ kiện theo danh mục rồi tính lại cả bảng. */
    public function setCategoryAccessories(array $items, ?int $userId): array
    {
        DB::transaction(function () use ($items) {
            foreach ($items as $i) {
                DB::table('categories')->where('id', (int) $i['category_id'])
                    ->update(['accessory_cost' => (int) $i['accessory_cost']]);
            }
        });

        return ['sync' => RecipePriceSync::afterChange(null, $userId)];
    }

    public function logs(int $perPage, $productId = null)
    {
        $q = DB::table('product_price_logs as l')
            ->leftJoin('products as p', 'p.id', '=', 'l.product_id')
            ->leftJoin('users as u', 'u.id', '=', 'l.user_id')
            ->orderByDesc('l.id')
            ->select('l.*', 'p.name as product_name', 'u.name as user_name');
        if ($productId) {
            $q->where('l.product_id', (int) $productId);
        }

        return $q->paginate(max(1, min(200, $perPage)));
    }
}
