<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Bó / giỏ hoa gói phức tạp (giấy công chúa, nhiều lớp… tốn giấy và công).
 * Bật thì giá đề xuất cộng thêm `complex_wrap_cost` (admin đặt ở màn Giá đề xuất).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->boolean('complex_wrap')->default(false)->after('price_auto');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('complex_wrap');
        });
    }
};
