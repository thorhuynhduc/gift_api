<?php

namespace Database\Seeders;

use Core\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    /**
     * Danh mục quà Tết mặc định. Ảnh danh mục thêm trong admin.
     */
    public function run(): void
    {
        $categories = [
            ['name' => 'Giỏ Quà Tết', 'name_en' => 'Tet Gift Baskets',
                'description' => 'Giỏ quà Tết sang trọng: rượu, bánh mứt, hạt dinh dưỡng, đặc sản — tặng gia đình, đối tác.',
                'description_en' => 'Elegant Tet gift baskets with wine, sweets, nuts and local specialties.'],
            ['name' => 'Hộp Quà Tết', 'name_en' => 'Tet Gift Boxes',
                'description' => 'Hộp quà Tết thiết kế đẹp, gọn gàng, phù hợp biếu tặng và gửi đi xa.',
                'description_en' => 'Beautifully designed Tet gift boxes, perfect for giving and shipping.'],
            ['name' => 'Quà Tết Doanh Nghiệp', 'name_en' => 'Corporate Tet Gifts',
                'description' => 'Quà Tết số lượng lớn cho doanh nghiệp, in logo, giao tận nơi theo danh sách.',
                'description_en' => 'Bulk Tet gifts for companies with logo printing and list delivery.'],
            ['name' => 'Bánh Mứt Kẹo Tết', 'name_en' => 'Tet Sweets & Candies',
                'description' => 'Bánh, mứt, kẹo truyền thống cho mâm cỗ và bàn tiếp khách ngày Tết.',
                'description_en' => 'Traditional Tet cakes, candied fruits and sweets.'],
            ['name' => 'Rượu & Trà', 'name_en' => 'Wine & Tea',
                'description' => 'Rượu vang, trà thượng hạng — món quà ý nghĩa đầu xuân.',
                'description_en' => 'Fine wines and premium teas for the new year.'],
            ['name' => 'Đặc Sản Vùng Miền', 'name_en' => 'Regional Specialties',
                'description' => 'Đặc sản Đà Nẵng, miền Trung và các vùng miền làm quà Tết.',
                'description_en' => 'Specialties from Da Nang, Central Vietnam and other regions.'],
        ];

        foreach ($categories as $data) {
            Category::firstOrCreate(['name' => $data['name']], $data + ['status' => 'active']);
        }

        $this->command->info('CategorySeeder: đã tạo '.count($categories).' danh mục quà Tết.');
    }
}
