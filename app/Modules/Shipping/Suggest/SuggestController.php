<?php

namespace App\Modules\Shipping\Suggest;

use App\Services\VietmapService;
use Core\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

/**
 * Gợi ý địa chỉ cho ô nhập ở /thanh-toan — server gọi Vietmap thay trình duyệt để
 * key không lộ ra ngoài, và cache theo chữ khách gõ. Trả [] khi chưa cấu hình key
 * hoặc Vietmap lỗi: website khi đó là ô nhập thường.
 */
class SuggestController extends Controller
{
    public function __invoke(SuggestRequest $request, VietmapService $vietmap): JsonResponse
    {
        return $this->success($vietmap->suggest((string) $request->input('text')));
    }
}
