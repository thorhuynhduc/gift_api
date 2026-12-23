<?php

use App\Modules\PromoCode\Delete\DeleteController;
use App\Modules\PromoCode\Get\GetController;
use App\Modules\PromoCode\Store\StoreController;
use App\Modules\PromoCode\Update\UpdateController;
use Illuminate\Support\Facades\Route;

// Toàn bộ đều 🔒: đây là kho mã chưa phát, lộ ra là ai cũng dùng được.
// Khách kiểm tra mã qua `POST /promos/check` (chỉ trả lời đúng/sai cho MỘT mã).
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/promo-codes', GetController::class);
    Route::post('/promo-codes', StoreController::class);
    Route::put('/promo-codes/{id}', UpdateController::class);
    Route::delete('/promo-codes/{id}', DeleteController::class);
});
