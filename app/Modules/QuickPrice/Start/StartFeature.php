<?php

namespace App\Modules\QuickPrice\Start;

use App\Enums\ExceptionCode;
use App\Exceptions\BusinessException;
use App\Jobs\QuickPriceJob;
use Core\Services\BaseFeatures;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Imagick\Driver;
use Intervention\Image\ImageManager;

/**
 * Trang /tinh-gia-nhanh KHÔNG đăng nhập nên mỗi lượt là một lần gọi DeepSeek tốn tiền:
 * ngoài throttle theo IP ở route còn trần tổng số lượt mỗi ngày (services.quick_price.daily_limit).
 * Ảnh thu nhỏ còn 1600px rồi để ở tmp/quick-price/ cho DeepSeek tải qua /media, job xoá ngay khi xong.
 */
class StartFeature extends BaseFeatures
{
    public function handle(StartRequest $request): array
    {
        $key = 'quick-price:day:'.now()->format('Ymd');
        Cache::add($key, 0, now()->endOfDay());
        throw_if(
            Cache::increment($key) > (int) config('services.quick_price.daily_limit', 300),
            BusinessException::class, 'Hôm nay đã hết lượt tính giá nhanh, thử lại vào ngày mai.', ExceptionCode::BAD_REQUEST, Response::HTTP_TOO_MANY_REQUESTS
        );

        $path = 'tmp/quick-price/'.Str::random(32).'.jpg';
        if (! Storage::directoryExists('tmp/quick-price')) {
            Storage::makeDirectory('tmp/quick-price');
        }
        (new ImageManager(new Driver))->read($request->file('image')->path())
            ->scaleDown(width: 1600)
            ->save(storage_path('app/private/'.$path), quality: 80);

        $token = (string) Str::uuid();
        Cache::put(QuickPriceJob::key($token), ['status' => 'pending'], QuickPriceJob::TTL);
        QuickPriceJob::dispatch($token, $path, rtrim((string) config('app.url'), '/').'/api/v1/media/'.$path);

        return ['token' => $token, 'status' => 'pending'];
    }
}
