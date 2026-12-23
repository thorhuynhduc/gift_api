<?php

namespace App\Modules\Payment\Settings;

use App\Enums\ExceptionCode;
use App\Exceptions\BusinessException;
use App\Services\PayOSService;
use Core\Http\Controllers\Controller;
use Core\Models\PaymentSetting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Đăng ký URL webhook với PayOS. Bấm một lần sau khi cấu hình xong, và bấm lại
 * mỗi khi đổi domain hoặc đổi cặp key PayOS.
 */
class ConfirmWebhookController extends Controller
{
    public function __construct(private PayOSService $payOS) {}

    public function __invoke(Request $request): JsonResponse
    {
        $url = trim((string) ($request->input('webhook_url')
            ?: PaymentSetting::value('webhook_url', config('payos.webhook_url'))));

        throw_if(
            $url === '',
            BusinessException::class,
            'Chưa có URL webhook để đăng ký.',
            ExceptionCode::BAD_REQUEST
        );

        throw_if(
            ! str_starts_with($url, 'https://'),
            BusinessException::class,
            'URL webhook phải là https, PayOS không nhận http.',
            ExceptionCode::BAD_REQUEST
        );

        try {
            // PayOS gọi thử URL này ngay trong lúc đăng ký. Lỗi ở đây gần như luôn
            // là URL sai hoặc endpoint không trả 200 — nói thẳng ra cho dễ sửa.
            $daDangKy = $this->payOS->confirmWebhook($url);
        } catch (\Throwable $e) {
            throw new BusinessException(
                'PayOS từ chối URL webhook: '.$e->getMessage(),
                ExceptionCode::BAD_REQUEST
            );
        }

        PaymentSetting::updateOrCreate(['key' => 'webhook_url'], ['value' => $url]);

        return $this->success([
            'webhook_url' => $daDangKy ?: $url,
            'message' => 'Đã đăng ký webhook với PayOS.',
        ]);
    }
}
