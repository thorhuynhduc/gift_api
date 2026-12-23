<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Jobs\InviteFloristsJob;
use App\Jobs\NotifyNewOrderJob;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Ghi nhận kết quả thanh toán vào `payments` + `orders`.
 *
 * Tách riêng vì có HAI đường dẫn tới đây và trước đây chỉ một đường có code:
 *   1. Webhook PayOS gọi về (`/payments/webhook`) — đường chính, nhưng chỉ chạy
 *      khi URL webhook đã được đăng ký với PayOS.
 *   2. Trang kết quả của khách hỏi trạng thái (`/payments/{code}/status`) — luôn
 *      chạy vì khách bị PayOS chuyển về đó sau khi trả tiền.
 *
 * Trước đây (2) chỉ hỏi PayOS rồi hiển thị cho khách mà KHÔNG ghi vào DB, còn
 * (1) thì chưa từng được gọi lần nào (webhook chưa đăng ký) → khách trả tiền
 * xong, web báo thành công, nhưng admin vẫn thấy "chưa thanh toán" và phải sửa
 * tay. Giữ logic ở một chỗ để hai đường không bao giờ lệch nhau nữa.
 */
class PaymentReconciler
{
    public function __construct(private PromoService $promos, private WorkshopBookingService $workshops) {}

    /**
     * Đánh dấu đã thu tiền cho một mã thanh toán PayOS.
     *
     * @return bool đã có thay đổi trong DB hay không (false = không tìm thấy đơn
     *              hoặc đơn đã ở đúng trạng thái rồi)
     */
    public function markPaid(int|string $orderCode): bool
    {
        // Mã PayOS của đăng ký workshop (không có dòng orders/payments) — xem WorkshopBookingService
        if ($this->workshops->handles($orderCode)) {
            return $this->workshops->markPaid($orderCode);
        }

        $order = $this->findOrder($orderCode);

        if (! $order) {
            Log::warning('PaymentReconciler: khong tim thay don', ['orderCode' => $orderCode]);

            return false;
        }

        // Đơn đặt cọc chỉ thanh toán một PHẦN. Nếu vẫn đánh dấu 'paid' thì nhân
        // viên tưởng đã thu đủ và giao hàng mà không đòi nốt phần còn lại.
        $isDeposit = (int) $order->deposit_amount > 0
            && (int) $order->deposit_amount < (int) $order->total_amount;

        $trangThai = $isDeposit ? 'prepaid' : 'paid';

        DB::table('payments')
            ->where('order_code', $orderCode)
            ->update(['status' => 'PAID', 'updated_at' => now()]);

        // Không hạ cấp trạng thái đã có: admin có thể đã tự tay đánh dấu 'paid'
        // cho đơn cọc sau khi khách trả nốt phần còn lại bằng tiền mặt.
        if ($order->payment_status === 'paid' || $order->payment_status === $trangThai) {
            // Vẫn phải cứu đơn còn kẹt ở 'pending_payment': webhook và endpoint
            // status có thể gọi so le, lần trước đã ghi payment_status rồi.
            $this->kichHoatDon($order);

            return false;
        }

        $capNhat = ['payment_status' => $trangThai, 'updated_at' => now()];

        // ĐÂY là lúc đơn website chính thức "lên": trước đó nó nằm ở
        // 'pending_payment' và bị ẩn khỏi admin/thống kê. Đơn admin lên tay
        // không ở trạng thái này nên không bị đụng.
        if ($order->order_status === OrderStatus::PENDING_PAYMENT) {
            $capNhat['order_status'] = OrderStatus::NEW;
        }

        DB::table('orders')
            ->where('id', $order->id)
            ->update($capNhat);

        Log::info('PaymentReconciler: da ghi nhan thanh toan', [
            'orderCode' => $orderCode,
            'order_id' => $order->id,
            'payment_status' => $trangThai,
        ]);

        // Mời thợ nhận đơn NGAY KHI tiền về, không phải lúc tạo đơn: đơn website
        // sinh ra ở `pending_payment` và khách có thể bỏ giữa đường, mời sớm là
        // thợ nhận toàn đơn ma. Nằm trong nhánh "vừa đổi trạng thái" nên webhook
        // và endpoint status gọi trùng cũng chỉ mời một lần.
        InviteFloristsJob::dispatch((int) $order->id);
        NotifyNewOrderJob::dispatch((int) $order->id);

        return true;
    }

    /**
     * Đánh dấu link thanh toán đã huỷ/hết hạn.
     *
     * Đơn website chưa trả tiền được CỐ Ý để nguyên ở `pending_payment` chứ
     * không đổi sang `cancelled`: đổi sang `cancelled` là nó hiện lại ở danh
     * sách đơn của admin — đúng cái đống rác mà trạng thái này sinh ra để tránh.
     * Đơn đã thành hình (admin lên tay, hoặc website đã thu tiền) thì không đụng
     * tới, huỷ đơn thật vẫn là việc của nhân viên.
     */
    public function markCancelled(int|string $orderCode, string $status = 'CANCELLED'): bool
    {
        if ($this->workshops->handles($orderCode)) {
            return $this->workshops->markCancelled($orderCode, $status);
        }

        $doi = DB::table('payments')
            ->where('order_code', $orderCode)
            // REVIEW = chuyển khoản thủ công khách đã báo chuyển, admin từ chối (ManualPayment)
            ->whereIn('status', ['PENDING', 'REVIEW'])
            ->update(['status' => $status, 'updated_at' => now()]) > 0;

        if (! $doi) {
            return false;
        }

        $order = $this->findOrder($orderCode);

        // Khách bỏ giữa chừng thì trả mã giảm giá lại cho họ — lượt dùng đã ghi
        // lúc tạo đơn để giữ chỗ, không nhả ra là khách gõ lại báo "đã dùng rồi".
        if ($order && $order->order_status === OrderStatus::PENDING_PAYMENT) {
            $this->promos->releaseForOrder((int) $order->id);

            Log::info('PaymentReconciler: don chua thanh toan bi huy', [
                'orderCode' => $orderCode,
                'order_id' => $order->id,
                'status' => $status,
            ]);
        }

        return true;
    }

    /**
     * Đẩy đơn website còn kẹt ở `pending_payment` lên `new` khi tiền đã về.
     * Dùng cho nhánh "payment_status đã đúng rồi" của markPaid().
     */
    private function kichHoatDon(object $order): void
    {
        if ($order->order_status !== OrderStatus::PENDING_PAYMENT) {
            return;
        }

        DB::table('orders')
            ->where('id', $order->id)
            ->where('order_status', OrderStatus::PENDING_PAYMENT)
            ->update(['order_status' => OrderStatus::NEW, 'updated_at' => now()]);

        InviteFloristsJob::dispatch((int) $order->id);
        NotifyNewOrderJob::dispatch((int) $order->id);
    }

    private function findOrder(int|string $orderCode): ?object
    {
        // Mã PayOS KHÔNG còn là orders.id (xem PayOSService::newOrderCode),
        // phải tra qua bảng payments. Fallback coi mã là orders.id để các link
        // tạo TRƯỚC thay đổi đó vẫn ghi nhận được — mã mới dài 13 chữ số nên
        // không đụng id thật.
        $orderId = DB::table('payments')->where('order_code', $orderCode)->value('order_id')
            ?? $orderCode;

        return DB::table('orders')->where('id', $orderId)->first();
    }
}
