<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Thẻ ưu đãi tự động áp, khách không phải gõ mã.
 *
 * Ưu đãi cho khách đặt lần đầu vốn đã xét theo số điện thoại rồi, nên bắt khách
 * gõ đúng chữ "HOADN20" chỉ làm mất khách: ai không thấy banner là mất ưu đãi,
 * còn nhân viên lên đơn hộ thì quên nhập.
 *
 * 0 = như cũ, phải gõ mã. Chỉ bật cho thẻ nào thật sự muốn tự động.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('promos', function (Blueprint $table) {
            $table->tinyInteger('auto_apply')->default(0)->after('max_redemptions');
        });

        DB::table('promos')->where('code', 'HOADN20')->update(['auto_apply' => 1]);
    }

    public function down(): void
    {
        Schema::table('promos', function (Blueprint $table) {
            $table->dropColumn('auto_apply');
        });
    }
};
