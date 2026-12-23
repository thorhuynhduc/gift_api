<?php

namespace App\Console\Commands;

use App\Services\RecipePriceSync;
use Illuminate\Console\Command;

/**
 * Đồng bộ giá (mẫu bật `price_auto`) + ẩn/hiện mọi sản phẩm theo công thức — xem
 * RecipePriceSync. Schedule hằng ngày; sửa loài hoa đã tự đồng bộ ngay, lệnh này là lưới an toàn.
 */
class SyncRecipePricesCommand extends Command
{
    protected $signature = 'prices:sync-recipe';

    protected $description = 'Cap nhat gia san pham theo cong thuc bo hoa';

    public function handle(): int
    {
        $r = RecipePriceSync::afterChange();
        $this->info("Doi gia {$r['updated']} mau · tat ban ".count($r['hidden']).' · bat ban lai '.count($r['shown']));

        return self::SUCCESS;
    }
}
