<?php

namespace App\Console\Commands;

use Core\Models\WorkshopBooking;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Đánh dấu `expired` các lượt đăng ký workshop quá hạn giữ chỗ mà chưa trả tiền.
 * Chỉ để danh sách gọn — số chỗ còn lại đã tự bỏ qua lượt hết hạn
 * (WorkshopBookingService::seatsTaken). Chừa 10 phút cho webhook PayOS về muộn;
 * về muộn hơn nữa thì markPaid() vẫn nhận (expired → paid).
 */
class ExpireWorkshopHoldsCommand extends Command
{
    protected $signature = 'workshops:expire-holds';

    protected $description = 'Danh dau het han cac luot dang ky workshop chua thanh toan';

    public function handle(): int
    {
        $n = DB::table('workshop_bookings')
            ->where('status', WorkshopBooking::STATUS_PENDING)
            ->where('hold_until', '<', now()->subMinutes(10))
            ->update(['status' => WorkshopBooking::STATUS_EXPIRED, 'updated_at' => now()]);

        $this->info("Het han {$n} luot.");

        return self::SUCCESS;
    }
}
