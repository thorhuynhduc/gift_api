<?php

use App\Modules\Blog\Delete\DeleteController;
use App\Modules\Blog\Detail\DetailController;
use App\Modules\Blog\Get\GetController;
use App\Modules\Blog\Image\ImageController;
use App\Modules\Blog\Store\StoreController;
use App\Modules\Blog\Update\UpdateController;
use Illuminate\Support\Facades\Route;

Route::get('/blogs', GetController::class);
Route::get('/blog-image/{uuid}', ImageController::class);
Route::get('/blogs/{slug}', DetailController::class);

Route::middleware(['auth', 'verified'])->group(function () {
    Route::post('/blogs', StoreController::class);
    Route::put('/blogs/{id}', UpdateController::class);
    Route::delete('/blogs/{id}', DeleteController::class);
});
