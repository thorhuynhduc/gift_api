<?php

namespace App\Modules\Order\FloristLink;

use Core\Models\Order;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Lấy (tạo nếu chưa có) link xem đơn cho thợ: {site}/don-tho/<token>.
 * `rotate` = đổi token mới, link cũ hết dùng (lỡ gửi nhầm người).
 */
class FloristLinkFeature
{
    public function handle(int $orderId, bool $rotate): array
    {
        $order = Order::findOrFail($orderId)->makeVisible('florist_view_token');
        $token = $order->florist_view_token;

        if (! $token || $rotate) {
            // Ghi có điều kiện: hai admin bấm cùng lúc thì người sau đọc lại token
            // người trước vừa tạo, không đè nhau (trừ khi chủ động đổi link)
            $moi = $this->tokenMoi();
            $q = DB::table('orders')->where('id', $order->id);
            if (! $rotate) {
                $q->whereNull('florist_view_token');
            }
            $q->update(['florist_view_token' => $moi]);
            $token = DB::table('orders')->where('id', $order->id)->value('florist_view_token');
        }

        return ['token' => $token, 'url' => config('site.url').'/don-tho/'.$token];
    }

    private function tokenMoi(): string
    {
        do {
            $token = Str::random(40);
        } while (DB::table('orders')->where('florist_view_token', $token)->exists());

        return $token;
    }
}
