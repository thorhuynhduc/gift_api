<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Vị trí ghim của mẫu ở hàng "nổi bật" trang chủ. NULL = không ghim.
 *
 * Trước đây trang chủ xin `ordering=popularity`, mà cái tên đó thực chất là
 * `ORDER BY updated_at DESC` — nên mỗi lần admin sửa một lô sản phẩm là mặt
 * tiền tự xáo lại theo thứ tự sửa (21/08/2026 sửa 43 mẫu kệ hoa khai trương →
 * 6/12 thẻ đầu trang chủ thành kệ hoa khai trương). Cột này để chủ shop tự chốt
 * mẫu nào đứng đâu, không phụ thuộc thao tác sửa.
 *
 * Số nhỏ đứng trước. Không ép duy nhất: trùng số thì chốt tiếp bằng id, chủ shop
 * đánh số thoải mái (10, 20, 30…) để chèn thêm mà không phải đánh lại cả dãy.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->unsignedSmallInteger('featured_order')->nullable()->after('lead_days');
            $table->index('featured_order');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex(['featured_order']);
            $table->dropColumn('featured_order');
        });
    }
};
