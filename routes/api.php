<?php

use Illuminate\Support\Facades\Route;


Route::get('/', function () {
    return app()->version();
});

Route::get('health', function () {
    return response()->json(true);
});

// Module Sắp xếp ca trực
Route::get('shift-schedule', [\App\Http\Controllers\ShiftScheduleController::class, 'api']);
