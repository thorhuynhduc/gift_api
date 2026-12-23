<?php

// Định nghĩa routes cho module Tracking
use App\Modules\Tracking\GetVisitStats\GetVisitStatsController;
use App\Modules\Tracking\RecordVisit\RecordVisitController;
use Illuminate\Support\Facades\Route;

// Public — frontend ghi nhận lượt xem trang
Route::post('/tracking/visit', RecordVisitController::class);

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/tracking/stats', GetVisitStatsController::class);
});
