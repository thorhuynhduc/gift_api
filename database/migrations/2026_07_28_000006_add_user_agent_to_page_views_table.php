<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Lưu lại User-Agent gốc của mỗi lượt truy cập.
 *
 * Trước đây chỉ lưu kết quả đã suy ra (`is_bot`, `browser`, `device`, `os`) chứ
 * không giữ chuỗi gốc. Hậu quả: khi phát hiện bộ lọc bot nhận nhầm (khách vào
 * từ Zalo bị coi là bot), KHÔNG có cách nào tính lại dữ liệu cũ — chuỗi để đối
 * chiếu đã mất. Giữ lại chuỗi gốc thì lần sau chỉ cần chạy lại phép phân loại.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('page_views', function (Blueprint $table) {
            $table->string('user_agent', 512)->nullable()->after('os');
        });
    }

    public function down(): void
    {
        Schema::table('page_views', function (Blueprint $table) {
            $table->dropColumn('user_agent');
        });
    }
};
