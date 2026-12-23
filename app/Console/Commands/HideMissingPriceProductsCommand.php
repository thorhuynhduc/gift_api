<?php

namespace App\Console\Commands;

use App\Services\ProductSuggestedPrices;
use App\Services\RecipePriceSync;
use App\Services\SuggestedPrice;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Tắt bán (`is_sellable = 0`) các sản phẩm đang bán mà công thức có nguyên liệu
 * giá 0 / đã bị xoá — tức giá đề xuất ra "chưa đủ dữ liệu giá". Ghi danh sách id
 * vào storage/app/private/hidden-missing-price/<thời điểm>.json để `--restore` bật lại
 * đúng những sản phẩm đó (không đụng sản phẩm admin tự tắt từ trước).
 *
 * Mẫu bị ẩn được đánh dấu `hidden_reason = missing_price`: khi bật tự cập nhật giá
 * (RecipePriceSync) và loài hoa có giá, mẫu tự bật bán lại. Hoàn tác tay: --restore.
 * Không chạm `updated_at` (xem PriceSuggestionFeature::apply).
 */
class HideMissingPriceProductsCommand extends Command
{
    protected $signature = 'products:hide-missing-price
        {--dry-run : Chỉ in danh sách, không sửa}
        {--restore= : Bật bán lại theo file backup (đường dẫn trong storage/app)}';

    protected $description = 'Tat ban san pham co nguyen lieu chua co gia';

    public function handle(): int
    {
        if ($file = $this->option('restore')) {
            $ids = json_decode(Storage::get($file) ?? '[]', true)['product_ids'] ?? [];
            $n = DB::table('products')->whereIn('id', $ids)->update(['is_sellable' => 1, 'hidden_reason' => null]);
            $this->info("Da bat ban lai {$n} san pham theo {$file}.");

            return self::SUCCESS;
        }

        $rows = array_filter(
            ProductSuggestedPrices::forProducts(),
            fn ($r) => $r['status'] === SuggestedPrice::STATUS_MISSING_PRICE && $r['is_sellable'] === 1
        );

        $this->table(['id', 'ten', 'thieu gia'], array_map(
            fn ($r) => [$r['product_id'], mb_strimwidth($r['name'], 0, 40, '…'), implode(', ', $r['missing'])],
            $rows
        ));
        $this->info(count($rows).' san pham dang ban co nguyen lieu chua co gia.');

        if ($this->option('dry-run') || ! $rows) {
            return self::SUCCESS;
        }

        $ids = array_keys($rows);
        $path = 'hidden-missing-price/'.now()->format('Y-m-d_His').'.json';
        Storage::put($path, json_encode(['product_ids' => $ids, 'at' => now()->toIso8601String()]));
        // hidden_reason: đủ giá thì tự cập nhật (RecipePriceSync) bật bán lại
        DB::table('products')->whereIn('id', $ids)->update(['is_sellable' => 0, 'hidden_reason' => RecipePriceSync::HIDDEN_MISSING_PRICE]);
        $this->info('Da tat ban '.count($ids)." san pham. Hoan tac: php artisan products:hide-missing-price --restore={$path}");

        return self::SUCCESS;
    }
}
