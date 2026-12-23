<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Cho phép một lượt dùng mã đến từ `promo_codes` (mã riêng, dùng 1 lần) chứ
 * không chỉ từ `promos` (thẻ ưu đãi dùng chung).
 *
 * `promo_id` thành nullable: mã riêng không thuộc thẻ ưu đãi nào. Unique index
 * cũ (promo_id, customer_phone) vẫn giữ nguyên và vẫn đúng — MySQL coi các giá
 * trị NULL là khác nhau, nên các dòng mã riêng (promo_id = NULL) không đụng
 * nhau, trong khi thẻ ưu đãi dùng chung vẫn bị chặn dùng lại theo số điện thoại.
 * Việc chặn dùng lại của mã riêng nằm ở `promo_codes.used_at`.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('promo_redemptions', function (Blueprint $table) {
            $table->dropForeign(['promo_id']);
        });

        Schema::table('promo_redemptions', function (Blueprint $table) {
            $table->unsignedBigInteger('promo_id')->nullable()->change();
        });

        Schema::table('promo_redemptions', function (Blueprint $table) {
            $table->foreign('promo_id')->references('id')->on('promos')->cascadeOnDelete();

            $table->foreignId('promo_code_id')->nullable()->after('promo_id')
                ->constrained('promo_codes')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('promo_redemptions', function (Blueprint $table) {
            $table->dropForeign(['promo_code_id']);
            $table->dropColumn('promo_code_id');
        });

        Schema::table('promo_redemptions', function (Blueprint $table) {
            $table->dropForeign(['promo_id']);
        });

        Schema::table('promo_redemptions', function (Blueprint $table) {
            $table->unsignedBigInteger('promo_id')->nullable(false)->change();
        });

        Schema::table('promo_redemptions', function (Blueprint $table) {
            $table->foreign('promo_id')->references('id')->on('promos')->cascadeOnDelete();
        });
    }
};
