<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ShiftScheduleController;
use App\Http\Controllers\SitemapController;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/sitemap.xml', SitemapController::class);

// Module Sắp xếp ca trực
Route::get('/shift-schedule', [ShiftScheduleController::class, 'index'])->name('shift.schedule');
