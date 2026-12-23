<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Biến bảng `promos` từ chỗ chỉ để HIỂN THỊ banner thành mã dùng được thật.
 *
 * Các cột cũ (value, value_prefix, value_unit) là chuỗi để in ra màn hình
 * ("20" + "%"), không tính toán được. Thêm cột có kiểu rõ ràng để backend
 * tính tiền, giữ nguyên cột cũ cho phần hiển thị.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('promos', function (Blueprint $table) {
            $table->string('discount_type', 16)->default('percent')->after('code');   // percent | fixed
            $table->decimal('discount_value', 12, 2)->default(0)->after('discount_type');
            $table->bigInteger('max_discount')->nullable()->after('discount_value');   // trần giảm, null = không giới hạn
            $table->tinyInteger('first_order_only')->default(1)->after('max_discount');
            $table->integer('per_phone_limit')->default(1)->after('first_order_only');
        });

        // Mã sẵn có HOADN20 vốn là mức giảm 20% đang hardcode trong checkout.
        // Điền giá trị tính toán được để nó chạy tiếp với cơ chế mới.
        DB::table('promos')->where('code', 'HOADN20')->update([
            'discount_type' => 'percent',
            'discount_value' => 20,
        ]);
    }

    public function down(): void
    {
        Schema::table('promos', function (Blueprint $table) {
            $table->dropColumn([
                'discount_type',
                'discount_value',
                'max_discount',
                'first_order_only',
                'per_phone_limit',
            ]);
        });
    }
};
