<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Cho phép "ảnh sản phẩm" là video.
 *
 * Video không đi qua Intervention Image nên không có bản thumbnail/medium —
 * `path_thumbnail` và `path_medium` sẽ trống. Cờ này để client biết mà render
 * thẻ <video> thay vì <img>, và để chỗ nào cần một tấm ảnh (thẻ sản phẩm,
 * og:image, ảnh trong giỏ) biết đường bỏ qua.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('product_images', function (Blueprint $table) {
            $table->tinyInteger('is_video')->default(0)->after('extension');
        });
    }

    public function down(): void
    {
        Schema::table('product_images', function (Blueprint $table) {
            $table->dropColumn('is_video');
        });
    }
};
