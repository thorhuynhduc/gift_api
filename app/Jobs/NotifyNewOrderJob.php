<?php

namespace App\Jobs;

use App\Services\FloristDispatcher;
use App\Services\OrderPhotos;
use App\Services\TelegramService;
use Core\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Báo nhóm Telegram của shop mỗi khi có đơn THẬT (đơn website đã trả tiền, đơn
 * admin lúc tạo) — tin chữ + ảnh các mẫu khách đặt.
 *
 * Khác InviteFloristsJob: chạy cả khi đang tắt tự động mời thợ
 * (`flag_florist_auto_invite = 0`), để shop luôn biết có đơn mà không phải mở admin.
 * Dispatch cùng chỗ với InviteFloristsJob (PaymentReconciler + Order/Store).
 */
class NotifyNewOrderJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public array $backoff = [10, 60];

    public function __construct(private int $orderId) {}

    public function handle(TelegramService $telegram, FloristDispatcher $dispatcher, OrderPhotos $photos): void
    {
        $order = Order::find($this->orderId);

        if (! $order || ! $telegram->coCauHinh()) {
            return;
        }

        // Một đơn chỉ báo một lần: webhook + trang kết quả có thể cùng ghi nhận
        // thanh toán, job cũng có thể bị chạy lại.
        $khoa = 'tg-don-moi:'.$order->id;
        if (! Cache::add($khoa, 1, now()->addDays(7))) {
            return;
        }

        $tin = $dispatcher->soanTin($order, choTho: false)
            ."\n\n".'<a href="'.e(config('site.admin_url').'/orders/'.$order->id).'">Mở đơn trong admin</a>';

        if (! $telegram->sendToGroup($tin)) {
            // Nhả khoá để lần thử lại còn gửi được
            Cache::forget($khoa);
            throw new RuntimeException('Don #'.$order->id.': khong bao duoc nhom Telegram');
        }

        // Ảnh đi SAU tin chữ và không ném lỗi: thử lại cả job sẽ gửi tin chữ lần hai
        $anh = $photos->forOrder($order);
        if ($anh && ! $telegram->sendPhotos((string) $telegram->groupChatId(), $anh)) {
            Log::warning('NotifyNewOrderJob: gui anh that bai', ['order_id' => $order->id]);
        }
    }
}
