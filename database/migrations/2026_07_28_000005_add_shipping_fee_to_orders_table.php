<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tách phí giao ra khỏi `total_amount`.
 *
 * Trước đây website không thu phí ship nên không cần cột này. Nay đơn dưới
 * 500.000₫ bị tính 25.000₫ phí giao, mà `total_amount` thì gộp cả tiền hoa lẫn
 * phí giao — không tách ra thì admin không biết đơn đã thu ship hay chưa, và
 * đối soát doanh thu hoa sẽ bị lệch.
 *
 * Đơn cũ để 0: đúng với thực tế vì trước đây mọi đơn đều miễn phí giao.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->bigInteger('shipping_fee')->default(0)->after('deposit_amount');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('shipping_fee');
        });
    }
};
