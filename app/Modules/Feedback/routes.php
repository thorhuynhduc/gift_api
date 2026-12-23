<?php

use App\Modules\Feedback\Delete\DeleteController;
use App\Modules\Feedback\Get\GetController;
use App\Modules\Feedback\Store\StoreController;
use Illuminate\Support\Facades\Route;

Route::get('/feedbacks', GetController::class);

Route::middleware(['auth', 'verified'])->group(function () {
    Route::post('/feedbacks', StoreController::class);
    Route::delete('/feedbacks/{id}', DeleteController::class);
});
