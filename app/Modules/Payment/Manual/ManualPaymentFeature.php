<?php

namespace App\Modules\Payment\Manual;

use App\Enums\ExceptionCode;
use App\Enums\OrderStatus;
use App\Exceptions\BusinessException;
use App\Services\ManualPayment;
use App\Services\PaymentReconciler;
use App\Services\TelegramService;
use Core\Models\PaymentSetting;
use Core\Services\BaseFeatures;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * Các bước của chuyển khoản thủ công — xem App\Services\ManualPayment.
 */
class ManualPaymentFeature extends BaseFeatures
{
    private const PROOF_DIR = 'payment-proofs';

    public function __construct(
        private PaymentReconciler $reconciler,
        private TelegramService $telegram
    ) {}

    /** Khách tải ảnh xác nhận đã chuyển tiền (được tải lại, ảnh sau thay ảnh trước). */
    public function uploadProof(string $uuid, UploadedFile $file): array
    {
        $order = DB::table('orders')->where('uuid', $uuid)->first();
        abort_if(! $order, 404);

        $p = DB::table('payments')->where('order_id', $order->id)->first();

        throw_if(
            ! $p || $p->method !== ManualPayment::METHOD
                || $order->order_status !== OrderStatus::PENDING_PAYMENT
                || ! in_array($p->status, ['PENDING', ManualPayment::STATUS_REVIEW], true),
            BusinessException::class,
            __('Đơn này không còn chờ chuyển khoản.'),
            ExceptionCode::BAD_REQUEST
        );

        $path = $file->storeAs(self::PROOF_DIR, Str::random(32).'.'.strtolower($file->getClientOriginalExtension() ?: 'jpg'));

        if ($p->proof_path && $p->proof_path !== $path) {
            Storage::delete($p->proof_path);
        }

        $lanDau = $p->status !== ManualPayment::STATUS_REVIEW;

        DB::table('payments')->where('id', $p->id)->update([
            'proof_path' => $path,
            'proof_uploaded_at' => now(),
            // REVIEW không bị orders:expire-pending dọn: khách đã báo chuyển,
            // việc còn lại là của admin.
            'status' => ManualPayment::STATUS_REVIEW,
            'updated_at' => now(),
        ]);

        $this->baoShop($order, $p, $lanDau);

        return ['status' => ManualPayment::STATUS_REVIEW, 'proof_uploaded_at' => now()->toIso8601String()];
    }

    /** Danh sách cho admin. $status: REVIEW (mặc định) | PENDING | PAID | REJECTED | EXPIRED | all */
    public function list(string $status): array
    {
        $q = DB::table('payments')
            ->join('orders', 'orders.id', '=', 'payments.order_id')
            ->where('payments.method', ManualPayment::METHOD)
            ->select(
                'payments.order_code', 'payments.amount', 'payments.status', 'payments.proof_uploaded_at',
                'payments.created_at', 'payments.expired_at', DB::raw('payments.proof_path IS NOT NULL as has_proof'),
                'orders.id as order_id', 'orders.uuid as order_uuid', 'orders.customer_name', 'orders.customer_phone',
                'orders.total_amount', 'orders.deposit_amount', 'orders.delivery_time', 'orders.order_status'
            )
            ->orderByDesc('payments.proof_uploaded_at')
            ->orderByDesc('payments.created_at');

        if ($status !== 'all') {
            $q->where('payments.status', $status);
        }

        return [
            'items' => $q->limit(200)->get(),
            'counts' => DB::table('payments')->where('method', ManualPayment::METHOD)
                ->select('status', DB::raw('count(*) as n'))->groupBy('status')->pluck('n', 'status'),
        ];
    }

    public function proofPath(string $orderCode): string
    {
        $path = DB::table('payments')->where('order_code', $orderCode)
            ->where('method', ManualPayment::METHOD)->value('proof_path');

        abort_if(! $path || ! Storage::exists($path), 404);

        return $path;
    }

    /** Admin đã thấy tiền về tài khoản → lên đơn (mời thợ, như đơn PayOS đã trả). */
    public function confirm(string $orderCode): array
    {
        $p = $this->dongThuCong($orderCode);

        throw_if(
            ! in_array($p->status, ['PENDING', ManualPayment::STATUS_REVIEW], true),
            BusinessException::class,
            'Khoản chuyển này đã được xử lý rồi ('.$p->status.').',
            ExceptionCode::BAD_REQUEST
        );

        $this->reconciler->markPaid($orderCode);

        return ['status' => 'PAID'];
    }

    /** Admin không thấy tiền → huỷ, nhả mã giảm giá; đơn nằm lại pending_payment (ẩn). */
    public function reject(string $orderCode): array
    {
        $p = $this->dongThuCong($orderCode);

        throw_if(
            ! in_array($p->status, ['PENDING', ManualPayment::STATUS_REVIEW], true),
            BusinessException::class,
            'Khoản chuyển này đã được xử lý rồi ('.$p->status.').',
            ExceptionCode::BAD_REQUEST
        );

        $this->reconciler->markCancelled($orderCode, 'REJECTED');

        return ['status' => 'REJECTED'];
    }

    public function settings(): array
    {
        return ManualPayment::config();
    }

    public function saveSettings(array $input): array
    {
        $map = [
            'enabled' => 'manual_enabled',
            'card_number' => 'manual_card_number',
            'card_holder' => 'manual_card_holder',
            'bank_name' => 'manual_bank_name',
            'note' => 'manual_note',
        ];
        foreach (\Core\Enums\Language::codes() as $l) {
            $map['note_'.$l] = 'manual_note_'.$l;
        }

        foreach ($map as $field => $key) {
            if (array_key_exists($field, $input)) {
                $value = $field === 'enabled' ? ($input[$field] ? '1' : '0') : trim((string) $input[$field]);
                PaymentSetting::updateOrCreate(['key' => $key], ['value' => $value]);
            }
        }

        return ManualPayment::config();
    }

    private function dongThuCong(string $orderCode): object
    {
        $p = DB::table('payments')->where('order_code', $orderCode)->where('method', ManualPayment::METHOD)->first();
        abort_if(! $p, 404);

        return $p;
    }

    /**
     * Báo nhóm Telegram của shop để có người kiểm tra tiền ngay — đơn hoa thường
     * giao gấp. Lỗi Telegram không được làm hỏng việc khách tải ảnh.
     */
    private function baoShop(object $order, object $p, bool $lanDau): void
    {
        try {
            $tien = number_format((int) $p->amount, 0, ',', '.').'₫';
            $text = ($lanDau ? '💳 Khách báo ĐÃ CHUYỂN KHOẢN' : '💳 Khách gửi lại ảnh chuyển khoản')
                ."\nĐơn #{$order->id} · {$order->customer_name} · {$order->customer_phone}"
                ."\nSố tiền cần nhận: {$tien} (mã {$p->order_code})"
                ."\n→ Kiểm tra tiền đã về thẻ rồi xác nhận ở admin › Chuyển khoản.";

            $this->telegram->sendToGroup($text);
        } catch (Throwable $e) {
            Log::warning('ManualPayment: không gửi được Telegram', ['error' => $e->getMessage()]);
        }
    }
}
