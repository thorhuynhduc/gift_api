<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->text('note')->nullable()->after('created_by');
        });

        Schema::table('order_items', function (Blueprint $table) {
            // Đơn custom: dòng hoa nhập tay (không gắn product)
            $table->string('name')->nullable()->after('product_id');
            $table->unsignedBigInteger('product_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('note');
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->dropColumn('name');
            // Không khôi phục NOT NULL cho product_id để tránh lỗi nếu đã có đơn custom
        });
    }
};
