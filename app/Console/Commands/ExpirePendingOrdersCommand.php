<?php

namespace App\Console\Commands;

use App\Enums\OrderStatus;
use App\Modules\Payment\PayPal\PayPalFeature;
use App\Services\PaymentReconciler;
use App\Services\PayPalService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Dọn các đơn website tạo ra rồi khách không trả tiền.
 *
 * Khách bấm "Huỷ" ở màn PayOS thì trang kết quả gọi `/payments/{code}/status`
 * và `PaymentReconciler::markCancelled` chạy ngay. Nhưng khách ĐÓNG TAB thì
 * không có ai gọi về cả: đơn nằm mãi ở `pending_payment` và mã giảm giá của
 * khách bị giữ chỗ vĩnh viễn — lần sau gõ lại mã đó báo "đã dùng rồi".
 *
 * Lệnh này đóng cái lỗ đó: link PayOS hết hạn thì coi như khách bỏ, nhả mã ra.
 * Đơn vẫn giữ nguyên trong DB (ẩn khỏi admin) để còn đối soát khi khách gọi hỏi.
 */
class ExpirePendingOrdersCommand extends Command
{
    protected $signature = 'orders:expire-pending {--hours=24 : Coi link không có hạn là hết hạn sau bấy nhiêu giờ}';

    protected $description = 'Nha ma giam gia cua cac don website chua thanh toan da qua han';

    public function handle(PaymentReconciler $reconciler, PayPalFeature $paypal): int
    {
        $gioCho = max(1, (int) $this->option('hours'));
        $hanMacDinh = now()->subHours($gioCho);

        $dong = DB::table('payments')
            ->join('orders', 'orders.id', '=', 'payments.order_id')
            ->where('payments.status', 'PENDING')
            ->where('orders.order_status', OrderStatus::PENDING_PAYMENT)
            ->where(function ($q) use ($hanMacDinh) {
                // `expired_at` là unix timestamp PayOS trả về; đơn cũ có thể null
                // nên phải có mốc dự phòng theo lúc tạo.
                $q->where('payments.expired_at', '<', now()->getTimestamp())
                    ->orWhere(function ($q2) use ($hanMacDinh) {
                        $q2->whereNull('payments.expired_at')
                            ->where('payments.created_at', '<', $hanMacDinh);
                    });
            })
            ->select('payments.*')
            ->get();

        $boQua = 0;
        foreach ($dong as $row) {
            // PayPal không có webhook: khách có thể đã bị trừ tiền mà capture
            // không có phản hồi. Hỏi PayPal TRƯỚC — đã thu thì ghi nhận đơn, không
            // hỏi được thì để giờ sau thử lại, tuyệt đối không cho hết hạn mù.
            if ($row->method === PayPalService::METHOD && $row->provider_order_id) {
                try {
                    $kq = $paypal->doiSoat($row, thuNeuDaDuyet: false);
                } catch (Throwable $e) {
                    Log::warning('expire-pending: khong doi soat duoc PayPal', ['order_code' => $row->order_code, 'error' => $e->getMessage()]);
                    $kq = PayPalFeature::UNKNOWN;
                }

                if ($kq === PayPalFeature::PAID || $kq === PayPalFeature::UNKNOWN) {
                    $boQua++;

                    continue;
                }
            }

            $reconciler->markCancelled($row->order_code, 'EXPIRED');
        }

        $this->info('Da xu ly '.($dong->count() - $boQua).' don qua han'.($boQua ? ", bo qua {$boQua} don PayPal (da tra / chua hoi duoc)" : '').'.');

        return self::SUCCESS;
    }
}
