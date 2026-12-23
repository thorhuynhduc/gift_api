<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Bảng size của sản phẩm (cây thông/tùng Noel) — xem App\Services\ProductSizes.
 * `order_items.size` = ảnh chụp size lúc đặt (tên, kích thước, phụ thu) để đơn cũ
 * vẫn đúng khi admin sửa/xoá size sau này.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->json('sizes')->nullable()->after('price');
        });
        Schema::table('order_items', function (Blueprint $table) {
            $table->json('size')->nullable()->after('name');
        });
    }

    public function down(): void
    {
        Schema::table('products', fn (Blueprint $table) => $table->dropColumn('sizes'));
        Schema::table('order_items', fn (Blueprint $table) => $table->dropColumn('size'));
    }
};
