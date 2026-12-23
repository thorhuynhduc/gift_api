<?php

use App\Modules\Promo\Check\CheckController;
use App\Modules\Promo\Delete\DeleteController;
use App\Modules\Promo\Get\GetController;
use App\Modules\Promo\Store\StoreController;
use App\Modules\Promo\Update\UpdateController;
use Illuminate\Support\Facades\Route;

Route::get('/promos', GetController::class);

// Public — khách xem trước số tiền được giảm ở trang thanh toán.
// Chỉ tính toán, không ghi lượt dùng (lượt dùng ghi khi tạo đơn thành công).
Route::post('/promos/check', CheckController::class);

Route::middleware(['auth', 'verified'])->group(function () {
    Route::post('/promos', StoreController::class);
    Route::put('/promos/{id}', UpdateController::class);
    Route::delete('/promos/{id}', DeleteController::class);
});
