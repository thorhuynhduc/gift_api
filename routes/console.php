<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote')->hourly();

// Đơn website khách bấm thanh toán rồi đóng tab không ai báo về, phải tự dọn —
// xem ExpirePendingOrdersCommand.
Schedule::command('orders:expire-pending')->hourly();

// Tỷ giá USD cho giá quy đổi ở website /en — xem UsdRateService. Admin tắt tự
// cập nhật thì lệnh tự bỏ qua.
Schedule::command('rates:update-usd')->dailyAt('08:00')->timezone('Asia/Ho_Chi_Minh');

// Giá sản phẩm theo công thức bó hoa + ẩn/hiện mẫu theo còn/hết hàng loài hoa —
// lưới an toàn hằng ngày (sửa loài hoa đã tự đồng bộ ngay). Công tắc giá tắt thì
// chỉ ẩn/hiện, không đổi giá — xem RecipePriceSync.
Schedule::command('prices:sync-recipe')->dailyAt('06:00')->timezone('Asia/Ho_Chi_Minh');

// Đăng ký workshop chưa trả tiền quá hạn giữ chỗ → expired (chỉ cho gọn danh sách)
Schedule::command('workshops:expire-holds')->everyFifteenMinutes();
