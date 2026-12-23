<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tự cập nhật giá theo công thức (App\Services\RecipePriceSync):
 * - price_manual: 1 = giữ giá admin nhập tay, tự cập nhật bỏ qua mẫu này
 * - hidden_reason: 'missing_price' = bị TỰ ĐỘNG tắt bán vì nguyên liệu chưa có
 *   giá; đủ giá thì tự bật bán lại. Mẫu admin tự tắt (null) không bao giờ tự bật.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->boolean('price_manual')->default(false)->after('price');
            $table->string('hidden_reason', 30)->nullable()->after('is_sellable');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['price_manual', 'hidden_reason']);
        });
    }
};
