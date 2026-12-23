<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Link xem đơn cho thợ (/don-tho/<token> ở website): MỘT link chung mỗi đơn, shop
 * tự gửi cho thợ qua Zalo/Telegram. Khác `order_florist_offers.token` (mỗi đơn ×
 * thợ một token, kèm nút nhận đơn). Tạo khi admin bấm lần đầu, đổi được nếu lỡ gửi nhầm.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('florist_view_token', 40)->nullable()->unique()->after('uuid');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropUnique(['florist_view_token']);
            $table->dropColumn('florist_view_token');
        });
    }
};
