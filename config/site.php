<?php

return [
    /*
     * Địa chỉ WEBSITE bán hàng (Nuxt), không phải API.
     *
     * `APP_URL` là địa chỉ API — dùng nó để
     * dựng link cho thợ hay cho khách là ra link chết. Giữ riêng ở đây.
     */
    'url' => rtrim((string) env('SITE_URL', 'http://localhost:3998'), '/'),

    /* Trang quản trị — link "Mở đơn trong admin" ở tin Telegram báo đơn mới. */
    'admin_url' => rtrim((string) env('ADMIN_URL', 'http://localhost:5176'), '/'),

    /*
     * IndexNow (Bing, Yandex, Seznam…): báo URL mới/đổi để được thu thập ngay.
     * ChatGPT Search và Copilot lấy kết quả từ Bing nên càng lên Bing sớm càng tốt.
     * Khoá KHÔNG bí mật: file fe/public/<khoá>.txt phải chứa đúng khoá này.
     * Chỉ bật ở production để máy dev không báo URL thật.
     */
    /*
     * Thông tin Giấy chứng nhận đăng ký hộ kinh doanh — in trên hoá đơn bán hàng.
     * Mã số HKD trùng số CCCD của chủ hộ: chỉ in trên hoá đơn gửi khách, KHÔNG
     * đưa lên website (footer web chỉ có tên, trụ sở, ngày & nơi cấp).
     */
    'business' => [
        'legal_name' => env('BUSINESS_LEGAL_NAME', ''),
        'reg_no' => env('BUSINESS_REG_NO', ''),
        'address' => env('BUSINESS_ADDRESS', ''),
    ],

    'indexnow_key' => env('INDEXNOW_KEY', ''),
    'indexnow_enabled' => (bool) env('INDEXNOW_ENABLED', env('APP_ENV') === 'production'),
];
