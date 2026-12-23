<?php

/*
 * Trang của thợ. KHÔNG có middleware auth: thợ không có tài khoản admin.
 * Bảo vệ bằng token 40 ký tự random trong URL, mỗi (đơn, thợ) một token riêng
 * — xem OrderFloristOffer::newToken(). Token vừa xác định đơn vừa xác định
 * người đang xem, nên bấm "nhận đơn" là biết ai nhận.
 */

use App\Modules\FloristOrder\Claim\ClaimController;
use App\Modules\FloristOrder\Decline\DeclineController;
use App\Modules\FloristOrder\Detail\DetailController;
use App\Modules\FloristOrder\UpdateStatus\UpdateStatusController;
use App\Modules\FloristOrder\View\ViewController;
use Illuminate\Support\Facades\Route;

Route::get('/florist-orders/{token}', DetailController::class);
Route::post('/florist-orders/{token}/claim', ClaimController::class);
Route::post('/florist-orders/{token}/decline', DeclineController::class);
Route::patch('/florist-orders/{token}/status', UpdateStatusController::class);

// Link xem đơn chung cho thợ (/don-tho/<token>), không có tiền/tình trạng/nút nhận đơn.
// Token = orders.florist_view_token, admin tạo ở POST /orders/{id}/florist-link
Route::get('/florist-view/{token}', ViewController::class)->middleware('throttle:60,1');
