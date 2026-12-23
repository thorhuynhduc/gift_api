<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Giới hạn TỔNG số lượt dùng của một thẻ ưu đãi.
 *
 * `per_phone_limit` chỉ chặn từng số điện thoại; chưa có cách nào nói "chương
 * trình này chỉ phát 20 suất rồi thôi". Chủ shop cần đúng cái đó cho mã giảm
 * 20% dành cho khách đặt lần đầu.
 *
 * null = không giới hạn, giữ nguyên hành vi cũ cho các thẻ khác.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('promos', function (Blueprint $table) {
            $table->integer('max_redemptions')->nullable()->after('per_phone_limit');
        });

        // Chốt 20 suất cho mã đang chạy, theo yêu cầu 30/07/2026
        DB::table('promos')->where('code', 'HOADN20')->update(['max_redemptions' => 20]);
    }

    public function down(): void
    {
        Schema::table('promos', function (Blueprint $table) {
            $table->dropColumn('max_redemptions');
        });
    }
};
