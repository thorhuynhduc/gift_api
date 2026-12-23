<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    // Gợi ý địa chỉ + tính km giao hàng (App\Services\VietmapService). Key chỉ nằm
    // ở server — website gọi gợi ý qua GET /shipping/suggest. Xem docs/VIETMAP.md.
    'vietmap' => [
        'api_key' => env('VIETMAP_API_KEY'),
        'origin' => env('VIETMAP_ORIGIN', 'K325/54/77 Hùng Vương, Thanh Khê, Đà Nẵng'),
        'origin_latlng' => env('VIETMAP_ORIGIN_LATLNG'),
        'vehicle' => env('VIETMAP_VEHICLE', 'motorcycle'),
        'daily_limit' => (int) env('VIETMAP_DAILY_LIMIT', 2000),
    ],

    // Nút "Phân tích bằng AI" ở form sản phẩm (App\Services\ProductAiAssistant). `model`/`url`
    // đổi được bằng env vì DeepSeek đổi tên model nhận ảnh khá thường xuyên.
    'deepseek' => [
        'api_key' => env('DEEPSEEK_API_KEY'),
        'url' => env('DEEPSEEK_URL', 'https://api.deepseek.com/chat/completions'),
        'model' => env('DEEPSEEK_MODEL', 'deepseek-flash'),
        // Chế độ "suy nghĩ": bật thì mỗi ảnh mất ~95 giây (đo 23/11), tắt còn 3–12 giây mà kết quả đọc ảnh tương đương
        'thinking' => (bool) env('DEEPSEEK_THINKING', false),
    ],

    // Trang /tinh-gia-nhanh công khai: trần tổng số lượt đọc ảnh mỗi ngày (mỗi lượt = một lần gọi DeepSeek)
    'quick_price' => [
        'daily_limit' => (int) env('QUICK_PRICE_DAILY_LIMIT', 300),
    ],

    'resend' => [
        'key' => env('RESEND_KEY'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

];
