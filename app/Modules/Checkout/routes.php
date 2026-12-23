<?php

use App\Modules\Checkout\Store\StoreController;
use Illuminate\Support\Facades\Route;

Route::post('/checkout', StoreController::class);
