<?php

use App\Modules\Payment\Get\GetPaymentStatusController;
use App\Modules\Payment\Manual\ManualPaymentController;
use App\Modules\Payment\PayPal\PayPalController;
use App\Modules\Payment\Settings\ConfirmWebhookController;
use App\Modules\Payment\Settings\GetSettingsController;
use App\Modules\Payment\Settings\UpdateSettingsController;
use App\Modules\Payment\Store\CreatePaymentLinkController;
use App\Modules\Payment\Store\HandlePaymentWebhookController;
use Illuminate\Support\Facades\Route;

Route::post('/payments/create', CreatePaymentLinkController::class);

// Chuyển khoản thủ công (ManualPayment). Public: website hỏi có bật không, và
// khách tải ảnh xác nhận theo UUID đơn (không đoán được).
Route::get('/payments/methods', [ManualPaymentController::class, 'methods']);
Route::post('/orders/track/{uuid}/payment-proof', [ManualPaymentController::class, 'uploadProof'])
    ->middleware('throttle:10,1');
Route::get('/payments/{orderCode}/status', GetPaymentStatusController::class);

// PayPal (thẻ quốc tế) trên trang đơn hàng của khách — xem App\Services\PayPalService
Route::middleware('throttle:20,1')->group(function () {
    Route::post('/orders/track/{uuid}/paypal/order', [PayPalController::class, 'createOrder']);
    Route::post('/orders/track/{uuid}/paypal/capture', [PayPalController::class, 'capture']);
});

// Webhook không cần auth
Route::post('/payments/webhook', HandlePaymentWebhookController::class);

// Cấu hình PayOS (chỉ admin)
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/payment-settings', GetSettingsController::class);
    Route::put('/payment-settings', UpdateSettingsController::class);
    // Đăng ký URL webhook với PayOS — không đăng ký thì PayOS không gọi về,
    // đơn trả tiền xong vẫn nằm "chưa thanh toán" ở admin.
    Route::post('/payment-settings/webhook', ConfirmWebhookController::class);

    // Chuyển khoản thủ công: cấu hình thẻ + duyệt khoản chuyển
    Route::get('/payment-settings/manual', [ManualPaymentController::class, 'settings']);
    Route::put('/payment-settings/manual', [ManualPaymentController::class, 'saveSettings']);
    Route::get('/payments/manual', [ManualPaymentController::class, 'index']);
    Route::get('/payments/manual/{orderCode}/proof', [ManualPaymentController::class, 'proof']);
    Route::post('/payments/manual/{orderCode}/confirm', [ManualPaymentController::class, 'confirm']);
    Route::post('/payments/manual/{orderCode}/reject', [ManualPaymentController::class, 'reject']);
});
