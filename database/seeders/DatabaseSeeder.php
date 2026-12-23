<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed cho shop quà Tết: 1 admin, danh mục, thông tin liên hệ + ưu đãi,
     * 30 sản phẩm quà Tết mẫu (kèm ảnh, tag) và 3 bài blog. Không có đơn hàng mẫu.
     */
    public function run(): void
    {
        $this->call([
            AdminSeeder::class,
            CategorySeeder::class,
            SiteContentSeeder::class,
            ProductSeeder::class,
            BlogSeeder::class,
        ]);
    }
}
