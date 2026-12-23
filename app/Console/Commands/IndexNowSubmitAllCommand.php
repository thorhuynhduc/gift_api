<?php

namespace App\Console\Commands;

use App\Services\IndexNow;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

/**
 * Gửi TOÀN BỘ URL trong sitemap website cho IndexNow (Bing, Yandex…).
 * Dùng lần đầu bật IndexNow hoặc sau khi đổi hàng loạt (đổi tiêu đề, thêm ngôn ngữ).
 *
 *   php artisan indexnow:submit-all
 */
class IndexNowSubmitAllCommand extends Command
{
    protected $signature = 'indexnow:submit-all {--dry : Chỉ đếm URL, không gửi}';

    protected $description = 'Gửi mọi URL trong sitemap.xml của website cho IndexNow';

    public function handle(IndexNow $indexNow): int
    {
        $xml = Http::timeout(60)->get(config('site.url').'/sitemap.xml')->body();
        preg_match_all('#<loc>([^<]+)</loc>#', $xml, $m);
        $urls = array_values(array_unique(array_map('html_entity_decode', $m[1])));
        $this->info('Sitemap có '.count($urls).' URL.');
        if (! $urls || $this->option('dry')) {
            return self::SUCCESS;
        }
        if (! $indexNow->enabled()) {
            $this->warn('IndexNow đang tắt (chỉ bật ở production hoặc INDEXNOW_ENABLED=true).');

            return self::FAILURE;
        }
        $codes = $indexNow->submit($urls);
        $this->info('Kết quả từng lô (200/202 = đã nhận): '.implode(', ', $codes));

        return collect($codes)->every(fn ($c) => in_array($c, [200, 202], true)) ? self::SUCCESS : self::FAILURE;
    }
}
