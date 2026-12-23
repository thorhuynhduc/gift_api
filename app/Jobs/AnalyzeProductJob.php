<?php

namespace App\Jobs;

use App\Exceptions\DeepSeekUnavailableException;
use App\Services\ProductAiAssistant;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * Chạy nền việc AI đọc ảnh cho form sản phẩm (mất 1–2 phút, vượt timeout proxy của admin).
 * Kết quả để ở cache theo token; form hỏi lại qua GET /product-ai-analyses/{token}.
 */
class AnalyzeProductJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 1;

    public int $timeout = 600;

    public const TTL = 3600;

    public static function key(string $token): string
    {
        return 'product-ai:'.$token;
    }

    public function __construct(private string $token, private int $userId, private string $imageUrl)
    {
        $this->onQueue('ai');
    }

    public function handle(ProductAiAssistant $assistant): void
    {
        try {
            $result = $assistant->run($this->imageUrl);
            $this->put(['status' => 'done', 'result' => $result]);
        } catch (DeepSeekUnavailableException $e) {
            Log::warning('AnalyzeProductJob: '.$e->getMessage());
            $this->put(['status' => 'failed', 'error' => $e->getMessage()]);
        } catch (\Throwable $e) {
            Log::warning('AnalyzeProductJob loi: '.$e->getMessage());
            $this->put(['status' => 'failed', 'error' => 'AI không phân tích được ảnh này, thử lại hoặc dùng ảnh khác.']);
        }
    }

    public function failed(\Throwable $e): void
    {
        $this->put(['status' => 'failed', 'error' => 'Quá thời gian phân tích, thử lại sau.']);
    }

    private function put(array $data): void
    {
        Cache::put(self::key($this->token), ['user_id' => $this->userId] + $data, self::TTL);
    }
}
