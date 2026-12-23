<?php

// Định nghĩa routes cho module ForestArea
use App\Modules\Category\Delete\DeleteController;
use App\Modules\Category\Detail\DetailController;
use App\Modules\Category\Export\ExportController;
use App\Modules\Category\Get\GetController;
use App\Modules\Category\Store\StoreController;
use App\Modules\Category\Update\UpdateController;
use App\Modules\Category\UpdateStatus\UpdateStatusController;
use Illuminate\Support\Facades\Route;

Route::get('/categories', GetController::class);
Route::get('/categories/{id}', DetailController::class);

Route::middleware(['auth', 'verified'])->group(function () {
    Route::post('/categories', StoreController::class);
    Route::post('categories/export', ExportController::class);
    Route::put('/categories/{id}', UpdateController::class);
    Route::patch('/categories/{id}/status', UpdateStatusController::class);
    Route::delete('/categories/{id}', DeleteController::class);
});
