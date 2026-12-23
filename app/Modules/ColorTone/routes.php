<?php

// Định nghĩa routes cho module ColorTone
use App\Modules\ColorTone\Delete\DeleteController;
use App\Modules\ColorTone\Detail\DetailController;
use App\Modules\ColorTone\Get\GetController;
use App\Modules\ColorTone\Store\StoreController;
use App\Modules\ColorTone\Update\UpdateController;
use App\Modules\ColorTone\UpdateStatus\UpdateStatusController;
use Illuminate\Support\Facades\Route;

Route::get('/color-tones', GetController::class);
Route::get('/color-tones/{id}', DetailController::class);

Route::middleware(['auth', 'verified'])->group(function () {
    Route::post('/color-tones', StoreController::class);
    Route::put('/color-tones/{id}', UpdateController::class);
    Route::patch('/color-tones/{id}/status', UpdateStatusController::class);
    Route::delete('/color-tones/{id}', DeleteController::class);
});
