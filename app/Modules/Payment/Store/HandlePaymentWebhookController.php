<?php

namespace App\Modules\Payment\Store;

use App\Services\PaymentReconciler;
use App\Services\PayOSService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class HandlePaymentWebhookController
{
    public function __construct(
        private PayOSService $payOS,
        private PaymentReconciler $reconciler
    ) {}

    public function __invoke(Request $request): JsonResponse
    {
        Log::info('PayOS webhook payload', $request->all());

        try {
            // PayOS gọi thử URL này ngay lúc đăng ký webhook (confirmWebhook) với
            // một payload mẫu orderCode = 123. Phải trả 200 thì họ mới chấp nhận
            // URL, nên đừng để nó rơi vào nhánh lỗi.
            // SDK v2: verifyPaymentWebhookData trả về MẢNG data đã xác thực chữ ký
            $webhookData = (array) $this->payOS->verifyWebhook($request->all());
            Log::info('PayOS webhook verified', $webhookData);

            $orderCode = $webhookData['orderCode'] ?? null;
            $paid = ($webhookData['code'] ?? $request->input('code')) === '00';

            if ($orderCode && $paid) {
                $this->reconciler->markPaid($orderCode);
            }

            return response()->json(['success' => true]);

        } catch (\Exception $e) {
            Log::error('PayOS webhook error: '.$e->getMessage());

            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
            ], 400);
        }
    }
}
