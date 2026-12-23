<?php

namespace App\Services;

use Core\Enums\Language;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Báo URL mới/đổi cho IndexNow (Bing, Yandex…) để được thu thập ngay thay vì
 * chờ đọc sitemap. ChatGPT Search và Copilot dùng chỉ mục Bing.
 *
 * Gom URL trong suốt request/lệnh artisan rồi gửi MỘT lần lúc kết thúc
 * (app()->terminating, đăng ký ở AppServiceProvider) — lệnh sửa hàng loạt
 * như blogs:update-seo không bắn hàng trăm request.
 * Lỗi mạng chỉ ghi log, không bao giờ làm hỏng thao tác lưu.
 */
class IndexNow
{
    private const ENDPOINT = 'https://api.indexnow.org/indexnow';

    private const BATCH = 10000;

    /** @var array<string, true> */
    private array $urls = [];

    public function enabled(): bool
    {
        return (bool) config('site.indexnow_enabled') && config('site.indexnow_key');
    }

    /**
     * Thêm một đường dẫn tiếng Việt (vd /san-pham/12) kèm bản 6 ngôn ngữ (/en/san-pham/12…).
     * Chỉ dùng cho trang có cùng đường dẫn ở mọi ngôn ngữ (sản phẩm, danh mục).
     */
    public function addAllLocales(string $path): void
    {
        $this->add($path);
        foreach (Language::codes() as $code) {
            $this->add('/'.$code.$path);
        }
    }

    /** Thêm một đường dẫn đã đầy đủ tiền tố ngôn ngữ (vd /en/blogs/rose-meaning). */
    public function add(string $path): void
    {
        $this->urls[config('site.url').'/'.ltrim($path, '/')] = true;
    }

    /** Gửi các URL đã gom. Gọi lúc kết thúc request/lệnh. */
    public function flush(): void
    {
        if (! $this->urls) {
            return;
        }
        $urls = array_keys($this->urls);
        $this->urls = [];
        if ($this->enabled()) {
            $this->submit($urls);
        }
    }

    /**
     * Gửi danh sách URL tuyệt đối, chia lô 10.000 (giới hạn IndexNow).
     *
     * @param  list<string>  $urls
     * @return list<int> mã HTTP của từng lô (200/202 = nhận)
     */
    public function submit(array $urls): array
    {
        $host = parse_url(config('site.url'), PHP_URL_HOST);
        $key = config('site.indexnow_key');
        $codes = [];
        foreach (array_chunk(array_values(array_unique($urls)), self::BATCH) as $lo) {
            try {
                $res = Http::timeout(15)->acceptJson()->post(self::ENDPOINT, [
                    'host' => $host,
                    'key' => $key,
                    'keyLocation' => config('site.url').'/'.$key.'.txt',
                    'urlList' => $lo,
                ]);
                $codes[] = $res->status();
                if (! in_array($res->status(), [200, 202], true)) {
                    Log::warning('IndexNow từ chối', ['status' => $res->status(), 'body' => mb_substr($res->body(), 0, 300)]);
                }
            } catch (\Throwable $e) {
                $codes[] = 0;
                Log::warning('IndexNow lỗi mạng: '.$e->getMessage());
            }
        }

        return $codes;
    }
}
