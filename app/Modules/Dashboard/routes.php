<?php

// Định nghĩa routes cho module Dashboard
use App\Modules\Dashboard\QuantityCalculation\QuantityCalculationController;

Route::middleware(['auth', 'verified'])->group(function () {
    Route::post('dashboard/quantity-calculation', QuantityCalculationController::class);
});
