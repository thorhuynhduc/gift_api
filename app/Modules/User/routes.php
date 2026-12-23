<?php

// Định nghĩa routes cho module User
use App\Modules\User\ChangePassword\ChangePasswordController;
use App\Modules\User\Delete\DeleteController;
use App\Modules\User\Export\ExportController;
use App\Modules\User\Get\GetController;
use App\Modules\User\GetDetail\GetDetailController;
use App\Modules\User\GetInfo\GetInfoController;
use App\Modules\User\SendVerificationEmail\SendVerificationEmailController;
use App\Modules\User\SetPassword\SetPasswordController;
use App\Modules\User\Store\StoreController;
use App\Modules\User\Update\UpdateController;
use App\Modules\User\UpdateNotification\UpdateNotificationController;
use App\Modules\User\VerifiedEmail\VerifiedEmailController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->group(function () {
    Route::get('users', GetController::class);
    Route::get('user/info', GetInfoController::class);
    Route::post('user/export', ExportController::class);
    Route::post('user', StoreController::class);
    Route::get('user/{id}', GetDetailController::class);
    Route::put('user/{id}', UpdateController::class);
    Route::patch('user/{id}', UpdateNotificationController::class);
    Route::post('user/verify', SendVerificationEmailController::class);
    Route::post('user/change-password', ChangePasswordController::class);
    // Admin đặt mật khẩu hộ user, KHÔNG cần mật khẩu cũ — khác change-password
    // (user tự đổi và phải nhập đúng mật khẩu hiện tại).
    Route::post('user/{id}/set-password', SetPasswordController::class);
    Route::delete('/user/{id}', DeleteController::class);
});

Route::get('user/verify/{id}/{hash}', VerifiedEmailController::class)->name('verification.verify');
