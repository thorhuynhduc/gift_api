<?php

namespace App\Modules\Product\AiAnalyze;

use App\Enums\ExceptionCode;
use App\Exceptions\BusinessException;
use App\Jobs\AnalyzeProductJob;
use Core\Models\ProductImage;
use Core\Services\BaseFeatures;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Bắt đầu cho AI đọc ảnh của form sản phẩm. Ảnh tra theo uuid đã upload (không nhận URL từ
 * client) để không ai bắt DeepSeek tải link tuỳ ý. Chạy nền, trả token để hỏi kết quả.
 */
class AiAnalyzeFeature extends BaseFeatures
{
    public function handle(AiAnalyzeRequest $request): array
    {
        $image = ProductImage::where('uuid', $request->input('image_uuid'))->where('is_video', 0)->first();
        throw_if(! $image || ! $image->url, BusinessException::class, 'Không tìm thấy ảnh để phân tích — hãy tải ảnh lên xong rồi thử lại.', ExceptionCode::BAD_REQUEST);

        $token = (string) Str::uuid();
        $userId = (int) auth()->id();
        Cache::put(AnalyzeProductJob::key($token), ['user_id' => $userId, 'status' => 'pending'], AnalyzeProductJob::TTL);
        AnalyzeProductJob::dispatch($token, $userId, $image->url);

        return ['token' => $token, 'status' => 'pending'];
    }
}
