<?php

// Định nghĩa routes cho module Species
use App\Modules\Product\AiAnalyze\AiAnalyzeController;
use App\Modules\Product\AiAnalyzeResult\AiAnalyzeResultController;
use App\Modules\Product\AiRecipe\AiRecipeController;
use App\Modules\Product\Delete\DeleteController;
use App\Modules\Product\Detail\DetailController;
use App\Modules\Product\Export\ExportController;
use App\Modules\Product\Get\GetController;
use App\Modules\Product\GetTag\GetTagController;
use App\Modules\Product\Store\StoreController;
use App\Modules\Product\StorePublic\StorePublicController;
use App\Modules\Product\Update\UpdateController;
use Illuminate\Support\Facades\Route;

Route::get('/products', GetController::class);
Route::get('/products-tags', GetTagController::class);

// Public — trang /hoa cho thợ tạo sản phẩm (không cần login)
Route::post('/products/public', StorePublicController::class);

Route::Get('/products/{id}', DetailController::class);

Route::middleware(['auth', 'verified'])->group(function () {
    Route::post('/products', StoreController::class);
    Route::post('products/export', ExportController::class);
    Route::put('/products/{id}', UpdateController::class);
    Route::delete('/products/{id}', DeleteController::class);
    // Duyệt đề xuất công thức của AI (apply | dismiss)
    Route::post('/products/{id}/ai-recipe', AiRecipeController::class);
    // Nút "Phân tích bằng AI" ở form sản phẩm: chạy nền, hỏi kết quả theo token
    Route::post('/product-ai-analyses', AiAnalyzeController::class)->middleware('throttle:10,1');
    Route::get('/product-ai-analyses/{token}', AiAnalyzeResultController::class);
});
