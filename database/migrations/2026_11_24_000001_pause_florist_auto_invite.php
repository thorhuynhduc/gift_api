<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Tạm ngừng TỰ ĐỘNG mời thợ qua Telegram khi có đơn mới (InviteFloristsJob bỏ qua khi giá trị = '0').
 * Nút "Mời lại" của admin vẫn dùng được. Bật lại: UPDATE settings SET value = '1' WHERE type = 'flag_florist_auto_invite'.
 * Tiền tố `flag_` để GET /settings công khai không trả ra.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::table('settings')->where('type', 'flag_florist_auto_invite')->exists()) {
            return;
        }
        DB::table('settings')->insert([
            'type' => 'flag_florist_auto_invite',
            'label' => 'Tự động mời thợ khi có đơn mới (1 = bật, 0 = tạm tắt)',
            'value' => '0',
            'icon' => null,
            'sort_order' => 99,
            'status' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('settings')->where('type', 'flag_florist_auto_invite')->delete();
    }
};
