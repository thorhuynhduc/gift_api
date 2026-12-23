<?php

namespace App\Modules\Payment\Store;

use App\Services\PayOSService;
use Illuminate\Support\Facades\DB;

class CreatePaymentLinkFeature
{
    public function __construct(private PayOSService $payOS) {}

    public function handle(array $data): array
    {
        $result = $this->payOS->createPaymentLink([
            // Mã riêng cho PayOS, KHÔNG dùng order_id — xem PayOSService::newOrderCode()
            'order_code' => $this->payOS->newOrderCode(),
            'amount' => $data['amount'],
            'description' => $data['description'],
            'items' => $data['items'] ?? [],
        ]);

        // Lưu payment record
        DB::table('payments')->updateOrInsert(
            ['order_id' => $data['order_id']],
            [
                'order_code' => $result['orderCode'],
                'amount' => $data['amount'],
                'status' => 'PENDING',
                'checkout_url' => $result['checkoutUrl'],
                'qr_code' => $result['qrCode'],
                'expired_at' => $result['expiredAt'] ?? null,
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );

        return [
            'success' => true,
            'checkout_url' => $result['checkoutUrl'],
            'qr_code' => $result['qrCode'],
            'order_code' => $result['orderCode'],
            'expired_at' => $result['expiredAt'] ?? null,
        ];
    }
}
