<?php

use App\Modules\Shipping\Quote\QuoteController;
use App\Modules\Shipping\Suggest\SuggestController;
use Illuminate\Support\Facades\Route;

// Public — trang thanh toán gợi ý địa chỉ và báo phí ship theo km.
// Mỗi lần gọi có thể tốn transaction Vietmap (đã cache theo địa chỉ, có trần
// VIETMAP_DAILY_LIMIT/ngày) nên giới hạn thêm theo IP để chặn người spam:
// - suggest: 60 lượt/phút — khách gõ một địa chỉ cỡ 5–10 lượt
// - quote:   20 lượt/phút — đủ cho khách thử vài địa chỉ
Route::get('/shipping/suggest', SuggestController::class)->middleware('throttle:60,1');
Route::post('/shipping/quote', QuoteController::class)->middleware('throttle:20,1');
