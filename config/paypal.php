<?php

/*
 * PayPal Checkout (Orders API v2) — thanh toán quốc tế bằng tài khoản PayPal
 * hoặc thẻ Visa/Mastercard qua PayPal. Xem App\Services\PayPalService.
 *
 * Secret KHÔNG để trong code: đặt PAYPAL_CLIENT_ID / PAYPAL_SECRET trong .env.
 * Thiếu một trong hai thì PayPal tự ẩn khỏi trang thanh toán.
 */
return [
    'client_id' => env('PAYPAL_CLIENT_ID'),
    'secret' => env('PAYPAL_SECRET'),
    // sandbox = tiền giả để thử; live = tiền thật
    'mode' => env('PAYPAL_MODE', 'sandbox') === 'live' ? 'live' : 'sandbox',

    /*
     * Phí PayPal thu của SHOP — khách trả thêm đúng phần này để shop nhận về
     * đủ số VNĐ của đơn (hoà vốn, không lời). Công thức ở PayPalService::quote():
     *   USD khách trả = (VNĐ ÷ usd_rate ÷ (1 − fx_fee) + fee_fixed) ÷ (1 − fee_percent)
     * Số mặc định theo biểu phí PayPal Việt Nam cho giao dịch thương mại quốc tế
     * (paypal.com/vn/webapps/mpp/merchant-fees) — PayPal đổi biểu phí thì sửa .env.
     */
    // Phí giao dịch quốc tế: 4,4% số tiền nhận
    'fee_percent' => (float) env('PAYPAL_FEE_PERCENT', 0.044),
    // Phí cố định mỗi giao dịch nhận bằng USD
    'fee_fixed' => (float) env('PAYPAL_FEE_FIXED', 0.30),
    // Phí đổi USD → VNĐ khi rút tiền (~4%) + chênh lệch giữa tỷ giá bán
    // Vietcombank (usd_rate) và tỷ giá PayPal dùng (~0,5%)
    'fx_fee' => (float) env('PAYPAL_FX_FEE', 0.045),

    // Khách có bấy nhiêu giờ để trả; quá hạn orders:expire-pending nhả mã giảm giá
    'hold_hours' => (int) env('PAYPAL_HOLD_HOURS', 6),
];
