<?php

// Định nghĩa routes cho module Notification

use App\Modules\Notification\GetMyNotification\GetMyNotificationController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/my-notifications', GetMyNotificationController::class);
});
