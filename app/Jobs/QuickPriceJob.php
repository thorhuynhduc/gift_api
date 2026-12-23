<?php

namespace App\Jobs;

use App\Services\ProductAiAssistant;
use App\Services\QuickPriceCalculator;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * Chạy nền việc đọc ảnh cho trang /tinh-gia-nhanh. Ảnh tạm (tmp/quick-price/) bị xoá ngay khi
 * xong — kể cả khi lỗi — vì ảnh khách gửi lên không cần giữ lại.
 */
class QuickPriceJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 1;

    public int $timeout = 300;

    public const TTL = 1800;

    public static function key(string $token): string
    {
        return 'quick-price:'.$token;
    }

    public function __construct(private string $token, private string $path, private string $imageUrl)
    {
        $this->onQueue('ai');
    }

    public function handle(ProductAiAssistant $assistant): void
    {
        try {
            $recipe = $assistant->recipeOnly($this->imageUrl);
            Cache::put(self::key($this->token), ['status' => 'done', 'result' => QuickPriceCalculator::price($recipe)], self::TTL);
        } catch (\Throwable $e) {
            Log::warning('QuickPriceJob loi: '.$e->getMessage());
            Cache::put(self::key($this->token), ['status' => 'failed', 'error' => 'Không đọc được ảnh này, thử ảnh khác hoặc chụp rõ hơn.'], self::TTL);
        } finally {
            Storage::delete($this->path);
        }
    }

    public function failed(\Throwable $e): void
    {
        Storage::delete($this->path);
        Cache::put(self::key($this->token), ['status' => 'failed', 'error' => 'Quá thời gian phân tích, thử lại sau.'], self::TTL);
    }
}
