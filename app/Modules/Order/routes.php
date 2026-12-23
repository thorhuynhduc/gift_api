<?php

use App\Modules\Order\Delete\DeleteController;
use App\Modules\Order\Detail\DetailController;
use App\Modules\Order\FloristLink\FloristLinkController;
use App\Modules\Order\Get\GetController;
use App\Modules\Order\Invoice\InvoiceController;
use App\Modules\Order\Store\StoreController;
use App\Modules\Order\StoreCustom\StoreCustomController;
use App\Modules\Order\Track\TrackController;
use App\Modules\Order\Update\UpdateController;
use App\Modules\Order\UpdateInfo\UpdateInfoController;
use App\Modules\Order\UpdateStatus\UpdateStatusController;
use Illuminate\Support\Facades\Route;

// Public — trang /len-don cho admin lên đơn custom (không cần login)
Route::post('/orders/custom', StoreCustomController::class);

// Public — khách theo dõi đơn hàng qua link riêng (uuid không đoán được)
Route::get('/orders/track/{uuid}', TrackController::class);

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/orders', GetController::class);
    // Đặt TRƯỚC các route có tham số khác để không bị nuốt; admin mở trang chi
    // tiết đơn bằng link riêng nên cần lấy được đơn lẻ, không qua danh sách.
    Route::get('/orders/{id}', DetailController::class)->whereNumber('id');
    Route::post('/orders', StoreController::class);
    Route::put('/orders/{id}', UpdateController::class);
    Route::patch('/orders/{id}/status', UpdateStatusController::class);
    // Sửa thông tin nhận hàng, KHÔNG đụng tiền và sản phẩm — xem UpdateInfoFeature
    Route::patch('/orders/{id}/info', UpdateInfoController::class);
    Route::delete('/orders/{id}', DeleteController::class);
    // Hoá đơn bán hàng: cấp số ở lần đầu (HD-000352…), xem InvoiceFeature
    Route::post('/orders/{id}/invoice', InvoiceController::class)->whereNumber('id');
    // Link xem đơn cho thợ (/don-tho/<token>): tạo lần đầu, `rotate` = đổi link mới
    Route::post('/orders/{id}/florist-link', FloristLinkController::class)->whereNumber('id');
});
