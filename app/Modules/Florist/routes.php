<?php

// Thợ cắm hoa — chỉ admin. Trang của thợ nằm ở module FloristOrder (theo token).
use App\Modules\Florist\Delete\DeleteController;
use App\Modules\Florist\Detail\DetailController;
use App\Modules\Florist\Get\GetController;
use App\Modules\Florist\ResendInvite\ResendInviteController;
use App\Modules\Florist\Store\StoreController;
use App\Modules\Florist\Update\UpdateController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/florists', GetController::class);
    Route::get('/florists/{id}', DetailController::class);
    Route::post('/florists', StoreController::class);
    Route::put('/florists/{id}', UpdateController::class);
    Route::delete('/florists/{id}', DeleteController::class);

    // Mời lại thợ cho một đơn (đơn chưa ai nhận, hoặc vừa thêm thợ mới).
    Route::post('/orders/{id}/invite-florists', ResendInviteController::class);
});
