<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Hoá đơn bán hàng (giấy tờ mua hàng cho khách lẻ, KHÔNG phải hoá đơn VAT).
 * Mỗi đơn tối đa một hoá đơn; số cấp ở lần xuất đầu và giữ nguyên khi in lại.
 * Số hiển thị = HD- + (id + 351) — xem Core\Models\Invoice::numberFor().
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->unique()->constrained('orders')->cascadeOnDelete();
            $table->string('number', 20)->nullable()->unique();
            $table->timestamp('issued_at');
            $table->string('issued_by')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoices');
    }
};
