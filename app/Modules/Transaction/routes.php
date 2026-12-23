<?php

use App\Modules\Transaction\Delete\DeleteController;
use App\Modules\Transaction\Export\ExportController;
use App\Modules\Transaction\Get\GetController;
use App\Modules\Transaction\Store\StoreController;
use App\Modules\Transaction\Summary\SummaryController;
use App\Modules\Transaction\Update\UpdateController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/transactions', GetController::class);
    Route::get('/transactions/summary', SummaryController::class);
    Route::get('/transactions/export', ExportController::class);
    Route::post('/transactions', StoreController::class);
    Route::put('/transactions/{id}', UpdateController::class);
    Route::delete('/transactions/{id}', DeleteController::class);
});
