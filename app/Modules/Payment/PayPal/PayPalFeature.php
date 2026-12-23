<?php

namespace App\Modules\Payment\PayPal;

use App\Enums\ExceptionCode;
use App\Enums\OrderStatus;
use App\Exceptions\BusinessException;
use App\Services\PaymentReconciler;
use App\Services\PayPalService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Hai bước PayPal trên trang đơn hàng của khách (theo UUID đơn — không đoán
 * được, giống tải ảnh chuyển khoản). Xem App\Services\PayPalService.
 *
 * Nguyên tắc chống trừ tiền hai lần / mất đơn đã trả: dòng `payments` đã có
 * đơn PayPal (`provider_order_id`) thì PHẢI hỏi PayPal đơn đó trước khi tạo
 * đơn mới hoặc cho hết hạn — xem doiSoat().
 */
class PayPalFeature
{
    /** Kết quả doiSoat() */
    public const PAID = 'PAID';          // đã thu đủ, đã ghi nhận

    public const OPEN = 'OPEN';          // chắc chắn chưa thu tiền

    public const UNKNOWN = 'UNKNOWN';    // không hỏi được PayPal — chưa biết

    public const MISMATCH = 'MISMATCH';  // PayPal đã thu nhưng sai số tiền/mã — cần người xem

    public function __construct(private PayPalService $paypal, private PaymentReconciler $reconciler) {}

    /**
     * Tạo đơn PayPal với số USD đã chốt lúc đặt hàng.
     *
     * Trả `{status: 'PAID'}` thay cho `{id}` khi đơn PayPal trước đó hoá ra đã
     * thu tiền (lần trước capture không có phản hồi) — website tải lại đơn.
     */
    public function createOrder(string $uuid): array
    {
        [$order, $p] = $this->choThanhToan($uuid);

        if ($p->provider_order_id) {
            $kq = $this->doiSoat($p, thuNeuDaDuyet: true);

            if ($kq === self::PAID) {
                return ['status' => self::PAID];
            }

            throw_if(
                $kq === self::UNKNOWN,
                BusinessException::class,
                __('Chưa kiểm tra được giao dịch PayPal trước đó, vui lòng thử lại sau ít phút.'),
                ExceptionCode::BAD_REQUEST
            );

            throw_if(
                $kq === self::MISMATCH,
                BusinessException::class,
                __('Giao dịch PayPal của đơn này cần shop kiểm tra, vui lòng nhắn shop qua Zalo/WhatsApp.'),
                ExceptionCode::BAD_REQUEST
            );
        }

        $id = $this->paypal->createOrder($p, $order);

        DB::table('payments')->where('id', $p->id)->update(['provider_order_id' => $id, 'updated_at' => now()]);

        return ['id' => $id, 'status' => 'CREATED'];
    }

    /** Capture sau khi khách duyệt trên PayPal. Chỉ ghi nhận khi khớp đúng số tiền. */
    public function capture(string $uuid, string $paypalOrderId): array
    {
        $order = DB::table('orders')->where('uuid', $uuid)->first();
        abort_if(! $order, 404);
        $p = DB::table('payments')->where('order_id', $order->id)->first();

        // Đã ghi nhận rồi (bấm 2 lần / tải lại trang) → trả luôn
        if ($p && $p->method === PayPalService::METHOD && $p->status === 'PAID') {
            return ['status' => self::PAID];
        }

        [$order, $p] = $this->choThanhToan($uuid);

        // Chỉ capture đúng đơn PayPal mà server đã tạo cho dòng payments này
        throw_if(
            ! $p->provider_order_id || ! hash_equals((string) $p->provider_order_id, $paypalOrderId),
            BusinessException::class,
            __('Phiên thanh toán PayPal không khớp, vui lòng tải lại trang và thử lại.'),
            ExceptionCode::BAD_REQUEST
        );

        $ket = $this->paypal->capture($paypalOrderId);
        $captureId = $this->paypal->verifiedCaptureId($ket, $p);

        if (! $captureId) {
            // INSTRUMENT_DECLINED: thẻ bị từ chối → khách chọn cách khác trên PayPal.
            // NETWORK: chưa biết đã trừ tiền chưa — lần bấm sau createOrder() sẽ đối soát.
            return ['status' => 'FAILED', 'issue' => $ket['issue'] ?? ($ket['status'] ?? null)];
        }

        $this->ghiNhan($p, $captureId);

        return ['status' => self::PAID];
    }

    /**
     * Hỏi PayPal về đơn PayPal đã tạo cho dòng `payments` này.
     *
     * - Đã thu đủ đúng số tiền → ghi nhận (markPaid) → PAID.
     * - Khách đã duyệt nhưng server chưa kịp capture: `thuNeuDaDuyet` = true
     *   (khách đang bấm trả lại) thì capture luôn đơn đó thay vì tạo đơn mới;
     *   false (lệnh dọn đơn hết hạn) thì bỏ — PayPal tự huỷ, không mất tiền.
     * - Không hỏi được → UNKNOWN: người gọi KHÔNG được tạo đơn mới hay cho hết hạn.
     */
    public function doiSoat(object $p, bool $thuNeuDaDuyet): string
    {
        $don = $this->paypal->getOrder((string) $p->provider_order_id);
        $trangThai = $don['status'] ?? 'UNKNOWN';

        if ($trangThai === 'APPROVED' && $thuNeuDaDuyet) {
            $don = $this->paypal->capture((string) $p->provider_order_id);
            $trangThai = $don['status'] ?? 'UNKNOWN';
        }

        if ($trangThai === 'COMPLETED') {
            $captureId = $this->paypal->verifiedCaptureId($don, $p);
            if (! $captureId) {
                Log::error('PayPal: don da thu tien nhung khong khop, can kiem tra tay', [
                    'order_code' => $p->order_code, 'pp' => $p->provider_order_id,
                ]);

                return self::MISMATCH;
            }
            $this->ghiNhan($p, $captureId);

            return self::PAID;
        }

        return $trangThai === 'UNKNOWN' ? self::UNKNOWN : self::OPEN;
    }

    private function ghiNhan(object $p, string $captureId): void
    {
        DB::table('payments')->where('id', $p->id)->update(['provider_capture_id' => $captureId, 'updated_at' => now()]);

        // Điểm DUY NHẤT đưa đơn website lên 'new' (CLAUDE.md gotcha 25)
        $this->reconciler->markPaid($p->order_code);
    }

    /** @return array{0: object, 1: object} */
    private function choThanhToan(string $uuid): array
    {
        throw_if(! PayPalService::configured(), BusinessException::class, __('PayPal hiện không khả dụng.'), ExceptionCode::BAD_REQUEST);

        $order = DB::table('orders')->where('uuid', $uuid)->first();
        abort_if(! $order, 404);

        $p = DB::table('payments')->where('order_id', $order->id)->first();

        throw_if(
            ! $p || $p->method !== PayPalService::METHOD
                || $order->order_status !== OrderStatus::PENDING_PAYMENT
                || $p->status !== 'PENDING'
                || (float) $p->charged_amount <= 0,
            BusinessException::class,
            __('Đơn này không còn chờ thanh toán PayPal.'),
            ExceptionCode::BAD_REQUEST
        );

        return [$order, $p];
    }
}
