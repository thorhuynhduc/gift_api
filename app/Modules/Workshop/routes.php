<?php

use App\Modules\Workshop\WorkshopController;
use Illuminate\Support\Facades\Route;

// Workshop cắm hoa — xem App\Services\WorkshopBookingService
Route::get('/workshops', [WorkshopController::class, 'index']);
Route::get('/workshops/{slug}', [WorkshopController::class, 'show'])->where('slug', '[a-z0-9-]+');
Route::post('/workshops/{slug}/bookings', [WorkshopController::class, 'book'])
    ->where('slug', '[a-z0-9-]+')->middleware('throttle:10,1');
// Trang xác nhận của khách, tra theo uuid (không đoán được)
Route::get('/workshop-bookings/{uuid}', [WorkshopController::class, 'booking'])->whereUuid('uuid');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::post('/workshops', [WorkshopController::class, 'store']);
    Route::put('/workshops/{id}', [WorkshopController::class, 'update'])->whereNumber('id');
    Route::delete('/workshops/{id}', [WorkshopController::class, 'destroy'])->whereNumber('id');
    Route::get('/workshops/{id}/bookings', [WorkshopController::class, 'bookings'])->whereNumber('id');
    Route::post('/workshops/{id}/bookings/manual', [WorkshopController::class, 'addBooking'])->whereNumber('id');
    Route::put('/workshop-bookings/{bookingId}/check-in', [WorkshopController::class, 'checkIn'])->whereNumber('bookingId');
});
