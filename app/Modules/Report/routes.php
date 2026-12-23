<?php

// Định nghĩa routes cho module Report
use App\Modules\Report\GetFinanceReport\GetFinanceReportController;
use App\Modules\Report\GetNumberReport\GetNumberReportController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/reports/counts', GetNumberReportController::class);

    // Doanh số / thu / chi / lời lỗ theo tháng — biểu đồ ở Dashboard
    Route::get('/reports/finance', GetFinanceReportController::class);
});
