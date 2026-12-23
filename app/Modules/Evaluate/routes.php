<?php

// Định nghĩa routes cho module ForestEvent
use App\Modules\Evaluate\Delete\DeleteController;
use App\Modules\Evaluate\Detail\DetailController;
use App\Modules\Evaluate\Export\ExportController;
use App\Modules\Evaluate\Get\GetController;
use App\Modules\Evaluate\Store\StoreController;
use App\Modules\Evaluate\Update\UpdateController;
use Illuminate\Support\Facades\Route;

Route::get('/evaluates', GetController::class);
Route::post('/evaluates', StoreController::class);

Route::middleware(['auth', 'verified'])->group(function () {
    Route::post('evaluates/export', ExportController::class);
    Route::put('/evaluates/{id}', UpdateController::class);
    Route::Get('/evaluates/{id}', DetailController::class);
    Route::delete('/evaluates/{id}', DeleteController::class);
});
