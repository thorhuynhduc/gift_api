<?php

namespace App\Modules\Product\AiAnalyzeResult;

use App\Enums\ExceptionCode;
use App\Exceptions\BusinessException;
use App\Jobs\AnalyzeProductJob;
use Core\Services\BaseFeatures;
use Illuminate\Support\Facades\Cache;

/** Kết quả AI đọc ảnh: {status: pending|done|failed, result?, error?}. Chỉ người bấm mới xem được. */
class AiAnalyzeResultFeature extends BaseFeatures
{
    public function handle(string $token): array
    {
        $data = Cache::get(AnalyzeProductJob::key($token));
        throw_if(! is_array($data) || ($data['user_id'] ?? null) !== (int) auth()->id(), BusinessException::class, 'Phân tích không còn (đã hết hạn) — bấm phân tích lại.', ExceptionCode::BAD_REQUEST);

        unset($data['user_id']);

        return $data;
    }
}
