<?php

// Định nghĩa routes cho module Ingredient
use App\Modules\Ingredient\Delete\DeleteController;
use App\Modules\Ingredient\Detail\DetailController;
use App\Modules\Ingredient\Get\GetController;
use App\Modules\Ingredient\Store\StoreController;
use App\Modules\Ingredient\Update\UpdateController;
use Illuminate\Support\Facades\Route;

Route::get('/ingredients', GetController::class);
Route::get('/ingredients/{id}', DetailController::class);

Route::middleware(['auth', 'verified'])->group(function () {
    Route::post('/ingredients', StoreController::class);
    Route::put('/ingredients/{id}', UpdateController::class);
    Route::delete('/ingredients/{id}', DeleteController::class);
});
