<?php

namespace App\Services;

use Core\Models\PaymentSetting;
use Illuminate\Support\Facades\DB;
use PayOS\PayOS;
use RuntimeException;

class PayOSService
{
    private ?PayOS $payOS = null;

    private function client(): PayOS
    {
        if ($this->payOS) {
            return $this->payOS;
        }

        $clientId = PaymentSetting::value('client_id', config('payos.client_id'));
        $apiKey = PaymentSetting::value('api_key', config('payos.api_key'));
        $checksum = PaymentSetting::value('checksum_key', config('payos.checksum_key'));

        if (empty($clientId) || empty($apiKey) || empty($checksum)) {
            throw new RuntimeException(__('Chưa cấu hình cổng thanh toán PayOS. Vui lòng liên hệ shop để được hỗ trợ.'));
        }

        return $this->payOS = new PayOS($clientId, $apiKey, $checksum);
    }

    /**
     * Sinh mã đơn gửi sang PayOS. KHÔNG dùng `orders.id` làm mã.
     *
     * PayOS giữ mã đơn vĩnh viễn ở phía họ, còn `orders.id` thì có thể lặp lại:
     * xoá sạch bảng orders (lệnh data:purge, hoặc truncate) là auto-increment về
     * lại 1, khách đặt đơn mới sẽ nhận id trùng với mã PayOS đã dùng, và PayOS
     * trả lỗi "Đơn thanh toán đã tồn tại" — khách không thanh toán được.
     * Đã gặp thật trên production ngày 28/07/2026.
     *
     * Mã là mốc thời gian tính bằng MILI-GIÂY (13 chữ số, thừa sức nằm trong
     * giới hạn số nguyên của PayOS). Thời gian chỉ đi tới nên mã không bao giờ
     * lặp lại, kể cả sau khi xoá sạch database.
     *
     * `$lastCode` chặn trùng khi hai đơn rơi vào cùng một mili-giây trong cùng
     * tiến trình — không có nó, vòng lặp sinh nhiều mã liên tiếp sẽ ra trùng
     * (đã kiểm chứng: 200 mã sinh liền nhau bị trùng ở bản dùng số ngẫu nhiên).
     * Truy vấn `payments` là chốt chặn cuối cho trường hợp nhiều tiến trình.
     */
    private static int $lastCode = 0;

    public function newOrderCode(): int
    {
        for ($i = 0; $i < 10; $i++) {
            $code = max((int) round(microtime(true) * 1000), self::$lastCode + 1);
            self::$lastCode = $code;

            // Mã PayOS dùng chung cho đơn hoa (payments) và đăng ký workshop
            if (! DB::table('payments')->where('order_code', $code)->exists()
                && ! DB::table('workshop_bookings')->where('order_code', $code)->exists()) {
                return $code;
            }
        }

        throw new RuntimeException(__('Không sinh được mã đơn thanh toán, vui lòng thử lại.'));
    }

    public function createPaymentLink(array $order): array
    {
        return $this->client()->createPaymentLink([
            'orderCode' => $order['order_code'],
            'amount' => $order['amount'],
            'description' => $order['description'],
            // Workshop truyền URL riêng (trang xác nhận đặt chỗ); đơn hoa dùng URL chung
            'returnUrl' => $order['return_url'] ?? PaymentSetting::value('return_url', config('payos.return_url')),
            'cancelUrl' => $order['cancel_url'] ?? PaymentSetting::value('cancel_url', config('payos.cancel_url')),
            'items' => $order['items'] ?? [],
        ] + (isset($order['expired_at']) ? ['expiredAt' => (int) $order['expired_at']] : []));
    }

    public function verifyWebhook(array $data): array
    {
        return $this->client()->verifyPaymentWebhookData($data);
    }

    /**
     * Đăng ký URL webhook với PayOS.
     *
     * PayOS CHỈ gọi về URL đã đăng ký. Từ 30/06/2026 tới 05/08/2026 code có sẵn
     * endpoint `/payments/webhook` nhưng chưa ai đăng ký URL, nên PayOS chưa gọi
     * lần nào (0 dòng log) — khách trả tiền xong mà đơn ở admin vẫn "chưa thanh
     * toán". Gọi hàm này sau khi đổi domain hoặc đổi cấu hình PayOS.
     *
     * PayOS gọi thử URL ngay trong lúc đăng ký; URL phải trả 200 thì mới nhận.
     */
    public function confirmWebhook(string $webhookUrl): string
    {
        return $this->client()->confirmWebhook($webhookUrl);
    }

    public function getPaymentInfo(int $orderCode): array
    {
        return $this->client()->getPaymentLinkInformation($orderCode);
    }

    public function cancelPayment(int $orderCode): array
    {
        return $this->client()->cancelPaymentLink($orderCode);
    }
}
