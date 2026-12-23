<?php

namespace App\Modules\Setting\RefreshUsdRate;

use App\Enums\ExceptionCode;
use App\Exceptions\BusinessException;
use App\Services\UsdRateService;
use Core\Models\Setting;
use Core\Services\BaseFeatures;

/**
 * Nút "Cập nhật ngay" ở admin — chạy luôn bước lệnh `rates:update-usd` làm mỗi
 * sáng, kể cả khi đang tắt tự cập nhật (admin bấm tức là muốn lấy số mới).
 */
class RefreshUsdRateFeature extends BaseFeatures
{
    public function __construct(protected UsdRateService $service) {}

    public function handle(): Setting
    {
        if ($this->service->refresh() === null) {
            throw new BusinessException(
                'Không lấy được tỷ giá từ Vietcombank lẫn nguồn dự phòng, thử lại sau',
                ExceptionCode::BAD_REQUEST
            );
        }

        return Setting::query()->where('type', UsdRateService::RATE_TYPE)->firstOrFail();
    }
}
