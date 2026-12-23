<?php

use App\Modules\QuickPrice\Calculate\CalculateController;
use App\Modules\QuickPrice\Ingredients\IngredientsController;
use App\Modules\QuickPrice\Result\ResultController;
use App\Modules\QuickPrice\Start\StartController;
use Illuminate\Support\Facades\Route;

// Công khai (trang /tinh-gia-nhanh không đăng nhập) — giới hạn theo IP, xem StartFeature
Route::post('quick-price', StartController::class)->middleware('throttle:30,60');
// Tính lại giá từ thành phần đã sửa (không gọi AI) + gợi ý tên loài — phải khai trước {token}
Route::post('quick-price/calculate', CalculateController::class)->middleware('throttle:120,1');
Route::get('quick-price/ingredients', IngredientsController::class)->middleware('throttle:60,1');
Route::get('quick-price/{token}', ResultController::class)->middleware('throttle:300,1');
