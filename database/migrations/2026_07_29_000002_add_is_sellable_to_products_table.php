<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Tách "đã sẵn sàng bán" khỏi "còn hàng".
 *
 * `is_sold` = hết hàng (có bán nhưng tạm hết). Cái đang thiếu là trạng thái
 * "sản phẩm này chưa chỉnh xong giá / danh mục, chưa cho khách thấy" — trước
 * đây không có nên mọi sản phẩm vừa tạo là lên web ngay, phải sửa trực tiếp
 * trên bản khách đang xem.
 *
 * Mặc định 0 (chưa thể bán) cho cả sản phẩm mới lẫn toàn bộ sản phẩm cũ, đúng
 * yêu cầu: rà lại từng sản phẩm rồi mới bật bán.
 *
 * ĐI KÈM cờ `settings` type='flag' bên dưới, và cờ đó BẬT sẵn: nếu không, ngay
 * khi deploy xong toàn bộ ~480 sản phẩm biến mất khỏi website.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->tinyInteger('is_sellable')->default(0)->after('is_sold');
            $table->index('is_sellable');
        });

        DB::table('settings')->updateOrInsert(
            ['type' => 'flag_show_unsellable'],
            [
                'label' => 'Hiển thị sản phẩm chưa thể bán trên website',
                // '1' = web vẫn hiện sản phẩm chưa bật bán. Bật sẵn để deploy
                // xong shop không bị trắng trang sản phẩm.
                'value' => '1',
                'sort_order' => 99,
                'status' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex(['is_sellable']);
            $table->dropColumn('is_sellable');
        });

        DB::table('settings')->where('type', 'flag_show_unsellable')->delete();
    }
};
