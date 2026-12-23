<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Cho `path_thumbnail` / `path_medium` được để trống.
 *
 * Hai cột này đang NOT NULL vì trước giờ mọi file đều là ảnh và đều được resize.
 * Video thì không có bản thu nhỏ (máy chủ không có ffmpeg) — để null cho đúng
 * sự thật, thay vì nhét đường dẫn video vào rồi client lấy đó làm <img src>.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE product_images MODIFY path_thumbnail VARCHAR(255) NULL');
        DB::statement('ALTER TABLE product_images MODIFY path_medium VARCHAR(255) NULL');
    }

    public function down(): void
    {
        // Không đảo ngược: quay lại NOT NULL sẽ hỏng nếu đã có video trong bảng.
    }
};
