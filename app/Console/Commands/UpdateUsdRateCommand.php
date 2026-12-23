<?php

namespace App\Console\Commands;

use App\Services\UsdRateService;
use Illuminate\Console\Command;

/**
 * Cập nhật tỷ giá USD cho giá quy đổi ở website /en — xem UsdRateService.
 * Chạy mỗi sáng theo lịch ở routes/console.php.
 */
class UpdateUsdRateCommand extends Command
{
    protected $signature = 'rates:update-usd {--force : Chay ca khi admin da tat tu cap nhat}';

    protected $description = 'Lay ty gia USD (Vietcombank, du phong open.er-api) ghi vao settings.usd_rate';

    public function handle(UsdRateService $service): int
    {
        if (! $this->option('force') && ! UsdRateService::autoEnabled()) {
            $this->info('Admin đang tắt tự cập nhật tỷ giá — bỏ qua.');

            return self::SUCCESS;
        }

        $kq = $service->refresh();

        if ($kq === null) {
            $this->error('Không lấy được tỷ giá từ nguồn nào, giữ nguyên số cũ.');

            return self::FAILURE;
        }

        $this->info("Tỷ giá USD = {$kq['rate']} ({$kq['source']})");

        return self::SUCCESS;
    }
}
