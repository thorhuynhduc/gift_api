<?php

// Định nghĩa routes cho module Material
use App\Modules\Material\Delete\DeleteController;
use App\Modules\Material\Detail\DetailController;
use App\Modules\Material\Get\GetController;
use App\Modules\Material\Store\StoreController;
use App\Modules\Material\Update\UpdateController;
use App\Modules\Material\UpdateStatus\UpdateStatusController;
use Illuminate\Support\Facades\Route;

Route::get('/materials', GetController::class);
Route::get('/materials/{id}', DetailController::class);

Route::middleware(['auth', 'verified'])->group(function () {
    Route::post('/materials', StoreController::class);
    Route::put('/materials/{id}', UpdateController::class);
    Route::patch('/materials/{id}/status', UpdateStatusController::class);
    Route::delete('/materials/{id}', DeleteController::class);
});
