<?php

/*
 * Tham số tính GIÁ BÁN ĐỀ XUẤT từ công thức bó hoa — App\Services\SuggestedPrice.
 * Đổi số ở đây (rồi `php artisan config:clear` nếu prod đang cache config), không
 * sửa trong logic. Tiền tính bằng đồng; hệ số viết theo PHẦN TRĂM (110 = ×1,10)
 * để cả phép tính chạy bằng số nguyên, không lệch làm tròn kiểu 496.624,99.
 *
 * Công thức A–F: xem App\Services\SuggestedPrice. Hao hụt riêng từng loài ở cột
 * `ingredients.wastage_percent` (null = dùng `wastage_percent` / `fragile_wastage_percent`
 * dưới đây), phụ kiện tự cộng theo danh mục ở `categories.accessory_cost`.
 *
 * Hoa nào là "dễ dập" do cột `ingredients.is_fragile` quyết định (admin tích ở form
 * nguyên liệu). `fragile_keywords` chỉ dùng để ĐOÁN lúc migrate và lúc tạo nguyên
 * liệu mới chưa chọn.
 */
return [
    // Hệ số hao hụt (%) cho hoa/lá thường và hoa dễ dập
    'wastage_percent' => 110,
    'fragile_wastage_percent' => 115,

    // Từ khoá đoán hoa dễ dập (so khớp tên, không phân biệt hoa thường, bỏ dấu)
    'fragile_keywords' => ['tulip', 'lan ho diep', 'cam tu cau', 'hoa ly', 'calla', 'peony', 'hoa mau don'],

    // Từ khoá đoán phụ kiện (nguyên từ, bỏ dấu) và lá (tên bắt đầu bằng)
    'accessory_keywords' => ['vali', 'gio', 'hop', 'banh', 'gau', 'tho bong', 'thu bong'],
    'leaf_keywords' => ['la'],

    // Công thợ theo giá_hoa_hao_hụt: [mức dưới (tính cả mốc), công]. Xét từ trên xuống.
    'labor_tiers' => [
        [1_000_000, 300_000],
        [700_000, 250_000],
        [500_000, 200_000],
        [300_000, 150_000],
        [0, 100_000],
    ],

    // ---- Các số dưới đây là MẶC ĐỊNH; admin sửa ở màn Giá đề xuất (PricingConfig) ----

    // D: túi + thiệp. Giấy gói giờ nằm ở phụ kiện theo danh mục (categories.accessory_cost)
    'bag_card_cost' => 30_000,

    // Hệ số nhân từng khoản A (hoa) · B (công thợ) · C (phụ kiện) · D (túi + thiệp), % — 100 = giữ nguyên
    'multipliers' => ['a' => 100, 'b' => 100, 'c' => 100, 'd' => 100],

    // E: phí nền tảng, F: markup — % CỘNG THÊM trên chi phí. giá = chi phí × (100% + E + F).
    // Mặc định 0 + 25 = ×1,25, đúng bằng "hệ số vận hành 125%" cũ.
    'platform_percent' => 0,
    // F khi admin CHƯA đặt bậc markup (settings `flag_pricing_markup_tiers`) — coi như một bậc từ 0₫
    'markup_percent' => 25,

    // Phí gói phức tạp (giấy công chúa, nhiều lớp…) cộng vào C của mẫu bật `products.complex_wrap`
    'complex_wrap_cost' => 50_000,

    // Làm tròn LÊN bội số này
    'round_to' => 10_000,
];
