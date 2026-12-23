<?php

use App\Modules\PriceSuggestion\PriceSuggestionController;
use Illuminate\Support\Facades\Route;

// Giá bán đề xuất từ công thức bó hoa (App\Services\SuggestedPrice) — chỉ admin.
// Không đặt dưới /products/... để khỏi đụng route GET /products/{id}.
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/price-suggestions', [PriceSuggestionController::class, 'index']);
    Route::post('/price-suggestions/apply', [PriceSuggestionController::class, 'apply']);
    Route::put('/price-suggestions/labor-tiers', [PriceSuggestionController::class, 'laborTiers']);
    Route::put('/price-suggestions/markup-tiers', [PriceSuggestionController::class, 'markupTiers']);
    Route::put('/price-suggestions/formula', [PriceSuggestionController::class, 'formula']);
    Route::put('/price-suggestions/category-accessories', [PriceSuggestionController::class, 'categoryAccessories']);
    Route::put('/price-suggestions/auto', [PriceSuggestionController::class, 'auto']);
    Route::get('/price-suggestions/logs', [PriceSuggestionController::class, 'logs']);
});
