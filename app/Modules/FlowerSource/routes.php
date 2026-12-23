<?php

use Illuminate\Support\Facades\Route;
use App\Modules\FlowerSource\Get\GetFlowerSourcesFeature;
use App\Modules\FlowerSource\Store\StoreFeature;
use App\Modules\FlowerSource\Update\UpdateFeature;
use App\Modules\FlowerSource\Delete\DeleteFeature;

Route::get('flower-sources', GetFlowerSourcesFeature::class);
Route::middleware(['auth:api', 'verified'])->group(function () {
    Route::post('flower-sources', StoreFeature::class);
    Route::put('flower-sources/{id}', UpdateFeature::class);
    Route::delete('flower-sources/{id}', DeleteFeature::class);
});
