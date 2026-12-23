<?php

// Định nghĩa routes cho module PatrolReport
use App\Modules\Contact\Delete\DeleteController;
use App\Modules\Contact\Detail\DetailController;
use App\Modules\Contact\Export\ExportController;
use App\Modules\Contact\Get\GetController;
use App\Modules\Contact\Store\StoreController;
use App\Modules\Contact\Update\UpdateController;
use Illuminate\Support\Facades\Route;

// Public và mỗi lượt gửi bắn mail + Telegram nên giới hạn theo IP (limiter `contact`).
Route::post('/contacts', StoreController::class)->middleware('throttle:contact');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/contacts', GetController::class);
    Route::post('contacts/export', ExportController::class);
    Route::put('/contacts/{id}', UpdateController::class);
    Route::Get('/contacts/{id}', DetailController::class);
    Route::delete('/contacts/{id}', DeleteController::class);
});
