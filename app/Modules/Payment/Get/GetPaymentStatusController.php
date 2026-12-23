<?php

namespace App\Modules\Payment\Get;

use App\Services\PaymentReconciler;
use App\Services\PayPalService;
use App\Services\PayOSService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class GetPaymentStatusController
{
    public function __construct(
        private PayOSService $payOS,
        private PaymentReconciler $reconciler
    ) {}

    public function __invoke(int $orderCode): JsonResponse
    {
        // PayPal không đi qua PayOS: trạng thái do capture ghi thẳng vào DB
        $p = DB::table('payments')->where('order_code', $orderCode)->first(['method', 'status']);
        if ($p && $p->method === PayPalService::METHOD) {
            return response()->json(['status' => $p->status, 'order_code' => $orderCode]);
        }

        $info = $this->payOS->getPaymentInfo($orderCode);
        $status = strtoupper((string) ($info['status'] ?? ''));

        // Ghi luôn vào DB chứ không chỉ trả về cho khách xem. Đây là đường chắc
        // chắn chạy sau khi khách trả tiền (PayOS chuyển khách về returnUrl →
        // trang kết quả gọi endpoint này), nên nó là lưới an toàn cho trường hợp
        // webhook chưa đăng ký hoặc gọi hỏng. Trạng thái lấy từ PayOS bằng
        // client_id/api_key của shop, không phải từ query string của khách.
        if ($status === 'PAID') {
            $this->reconciler->markPaid($orderCode);
        } elseif ($status === 'CANCELLED' || $status === 'EXPIRED') {
            $this->reconciler->markCancelled($orderCode, $status);
        }

        return response()->json([
            'status' => $info['status'],
            'order_code' => $orderCode,
        ]);
    }
}
