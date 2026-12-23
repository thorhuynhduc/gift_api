<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Thời gian đặt trước riêng cho từng mẫu.
 *
 * Có những bó phải đặt hoa từ nước ngoài về nên cần nhiều ngày hơn mức chung
 * (`settings.order_lead_days`). NULL = mẫu bình thường, theo mức chung — cố ý
 * dùng NULL chứ không phải 0, vì 0 là một lựa chọn hợp lệ ("mẫu này giao được
 * trong ngày dù mức chung yêu cầu đặt trước").
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->unsignedTinyInteger('lead_days')->nullable()->after('is_sellable');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('lead_days');
        });
    }
};
