<?php

namespace Database\Seeders;

use Core\Models\Promo;
use Core\Models\Setting;
use Illuminate\Database\Seeder;

class SiteContentSeeder extends Seeder
{
    public function run(): void
    {
        // Thông tin liên hệ để TẠM — chủ shop sửa lại trong admin (Cài đặt).
        // Các dòng chưa có thông tin thật để status = 0 (ẩn khỏi website).
        $settings = [
            ['type' => 'address', 'label' => 'Địa chỉ shop', 'value' => 'Đà Nẵng', 'icon' => 'map', 'sort_order' => 1, 'status' => 0],
            ['type' => 'hours', 'label' => 'Giờ mở cửa', 'value' => '07:00 — 21:00 (Thứ 2 – Chủ nhật)', 'icon' => 'clock', 'sort_order' => 2],
            ['type' => 'phone', 'label' => 'Hotline', 'value' => '0932452963', 'icon' => 'phone', 'sort_order' => 3, 'status' => 1],
            ['type' => 'email', 'label' => 'Email', 'value' => 'lienhe@gift.danang.vn', 'icon' => 'mail', 'sort_order' => 4, 'status' => 0],
        ];

        foreach ($settings as $s) {
            Setting::updateOrCreate(
                ['type' => $s['type'], 'value' => $s['value']],
                array_merge(['status' => 1], $s)
            );
        }

        $promos = [
            [
                'tag' => 'Đặt sớm Tết', 'stamp' => '★ HOT',
                'value_prefix' => '−', 'value' => '10', 'value_unit' => '%',
                'title' => 'Giảm 10% cho đơn quà Tết đặt trước ngày 15 tháng Chạp',
                'description' => 'Áp dụng cho mọi giỏ quà, hộp quà trong catalog. Nhập mã ở bước thanh toán.',
                'cta_text' => 'Chọn quà ngay', 'cta_link' => '/san-pham', 'code' => 'TETSOM10',
                'fine' => '* Không áp dụng cùng khuyến mãi khác',
                'variant' => 'sale', 'sort_order' => 1,
            ],
            [
                'tag' => 'Quà doanh nghiệp', 'stamp' => 'B2B',
                'value' => '15', 'value_unit' => '%',
                'title' => 'Đặt từ 20 phần quà — ưu đãi đến 15% + in thiệp logo miễn phí',
                'description' => 'Liên hệ để nhận báo giá theo ngân sách, giao tận nơi theo danh sách người nhận.',
                'cta_text' => 'Nhận báo giá', 'cta_link' => '/lien-he',
                'fine' => '* Áp dụng cho đơn doanh nghiệp',
                'variant' => 'member', 'sort_order' => 2,
            ],
        ];

        foreach ($promos as $p) {
            Promo::firstOrCreate(['title' => $p['title']], array_merge($p, ['status' => 1]));
        }
    }
}
