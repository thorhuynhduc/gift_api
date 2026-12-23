<?php

namespace App\Modules\QuickPrice\Result;

use App\Enums\ExceptionCode;
use App\Exceptions\BusinessException;
use App\Jobs\QuickPriceJob;
use Core\Services\BaseFeatures;
use Illuminate\Support\Facades\Cache;

/** {status: pending|done|failed, result?, error?} — token là uuid ngẫu nhiên, hết hạn sau 30 phút. */
class ResultFeature extends BaseFeatures
{
    public function handle(string $token): array
    {
        $data = Cache::get(QuickPriceJob::key($token));
        throw_if(! is_array($data), BusinessException::class, 'Kết quả đã hết hạn, hãy tải ảnh lên lại.', ExceptionCode::BAD_REQUEST);

        return $data;
    }
}
