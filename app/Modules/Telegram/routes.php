<?php

use App\Modules\Telegram\Settings\GetSettingsController;
use App\Modules\Telegram\Settings\RegisterWebhookController;
use App\Modules\Telegram\Settings\UpdateSettingsController;
use App\Modules\Telegram\Webhook\HandleUpdateController;
use Illuminate\Support\Facades\Route;

/*
 * Telegram gọi vào đây. KHÔNG auth được (Telegram không gửi Bearer), nên chặn
 * bằng `secret_token`: chuỗi bí mật khai lúc setWebhook, Telegram gửi lại ở
 * header X-Telegram-Bot-Api-Secret-Token mỗi lần gọi. Controller so header đó.
 */
Route::post('/telegram/webhook', HandleUpdateController::class);

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/telegram-settings', GetSettingsController::class);
    Route::put('/telegram-settings', UpdateSettingsController::class);
    Route::post('/telegram-settings/webhook', RegisterWebhookController::class);
});
