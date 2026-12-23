<?php

// Định nghĩa routes cho module Auth
use App\Modules\Auth\ForgotPassword\ForgotPasswordController;
use App\Modules\Auth\Login\LoginController;
use App\Modules\Auth\Register\RegisterController;
use App\Modules\Auth\ResetPassword\ResetPasswordController;
use Illuminate\Support\Facades\Route;

Route::post('auth/register', RegisterController::class);
Route::post('auth/login', LoginController::class);
Route::post('auth/forgot-password', ForgotPasswordController::class);
Route::post('auth/reset-password', ResetPasswordController::class)->name('password.reset');
