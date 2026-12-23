<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * PayPal thu bằng USD (PayPal không nhận VND với tài khoản nước ngoài trả vào
 * tài khoản Việt Nam). `amount` vẫn là số VNĐ của đơn; số tiền THẬT SỰ thu
 * nằm ở charged_amount/charged_currency, CHỐT lúc tạo đơn — không bao giờ lấy
 * số từ trình duyệt gửi lên.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->string('charged_currency', 3)->nullable()->after('amount');
            $table->decimal('charged_amount', 12, 2)->nullable()->after('charged_currency');
            // Phần trong charged_amount là phí PayPal khách trả thêm (để hiện rõ cho khách)
            $table->decimal('charged_fee', 12, 2)->nullable()->after('charged_amount');
            $table->string('provider_order_id', 64)->nullable()->after('charged_fee');
            $table->string('provider_capture_id', 64)->nullable()->after('provider_order_id');
            $table->index('provider_order_id');
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropIndex(['provider_order_id']);
            $table->dropColumn(['charged_currency', 'charged_amount', 'charged_fee', 'provider_order_id', 'provider_capture_id']);
        });
    }
};
