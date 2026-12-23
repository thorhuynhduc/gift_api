<?php

namespace App\Jobs;

use App\Services\FloristDispatcher;
use Core\Models\Order;
use Core\Models\Setting;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/**
 * Bắn Telegram mời thợ nhận đơn.
 *
 * Đưa vào queue chứ không gọi thẳng trong request: mỗi thợ khớp là một lượt gọi
 * HTTP sang Telegram, cộng dồn vào lúc khách vừa thanh toán xong sẽ làm trang
 * kết quả quay lâu. Và nếu Telegram chết thì không được kéo theo lỗi thanh toán.
 */
class InviteFloristsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /** Telegram lỗi mạng thì thử lại, nhưng đừng thử mãi. */
    public int $tries = 3;

    public array $backoff = [10, 60];

    public function __construct(private int $orderId) {}

    /** Công tắc tự động mời thợ (settings `flag_florist_auto_invite`): '0' = tạm tắt; chưa có dòng = bật. */
    public const AUTO_INVITE_FLAG = 'flag_florist_auto_invite';

    public function handle(FloristDispatcher $dispatcher): void
    {
        if ((string) Setting::query()->where('type', self::AUTO_INVITE_FLAG)->value('value') === '0') {
            Log::info('InviteFloristsJob: tạm ngừng tự động mời thợ, bỏ qua đơn '.$this->orderId);

            return;
        }

        $order = Order::find($this->orderId);

        if (! $order) {
            Log::warning('InviteFloristsJob: don khong ton tai', ['order_id' => $this->orderId]);

            return;
        }

        $dispatcher->moiNhanDon($order);
    }
}
