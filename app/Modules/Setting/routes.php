<?php

use App\Modules\Setting\Delete\DeleteController;
use App\Modules\Setting\Get\GetController;
use App\Modules\Setting\RefreshUsdRate\RefreshUsdRateController;
use App\Modules\Setting\Store\StoreController;
use App\Modules\Setting\Update\UpdateController;
use Illuminate\Support\Facades\Route;

Route::get('/settings', GetController::class);

Route::middleware(['auth', 'verified'])->group(function () {
    Route::post('/settings', StoreController::class);
    Route::post('/settings/usd-rate/refresh', RefreshUsdRateController::class);
    Route::put('/settings/{id}', UpdateController::class);
    Route::delete('/settings/{id}', DeleteController::class);
});
