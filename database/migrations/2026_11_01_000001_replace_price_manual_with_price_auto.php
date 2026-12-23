<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Tự cập nhật giá theo công thức chuyển từ công tắc CHUNG (settings
 * `flag_price_auto_recipe` + `price_manual` để loại trừ từng mẫu) sang cờ RIÊNG
 * từng mẫu: `price_auto = 1` → giá mẫu này luôn bằng giá đề xuất
 * (App\Services\RecipePriceSync). Mặc định 0 — mẫu nào bật mới tự đổi giá.
 *
 * Giữ nguyên hành vi cũ: đang bật công tắc chung thì mẫu không giữ giá tay thành
 * price_auto = 1; đang tắt thì mọi mẫu 0.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->boolean('price_auto')->default(false)->after('price');
        });

        $batChung = (string) DB::table('settings')->where('type', 'flag_price_auto_recipe')->value('value') === '1';
        if ($batChung) {
            DB::table('products')->where('price_manual', false)->update(['price_auto' => true]);
        }

        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('price_manual');
        });
        DB::table('settings')->where('type', 'flag_price_auto_recipe')->delete();
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->boolean('price_manual')->default(false)->after('price');
        });

        // Có mẫu đang bật thì bật lại công tắc chung, mẫu không bật thành giữ giá tay
        $coMauTuDong = DB::table('products')->where('price_auto', true)->exists();
        if ($coMauTuDong) {
            DB::table('products')->where('price_auto', false)->update(['price_manual' => true]);
        }
        DB::table('settings')->updateOrInsert(
            ['type' => 'flag_price_auto_recipe'],
            ['label' => 'Tự cập nhật giá theo công thức', 'value' => $coMauTuDong ? '1' : '0']
        );

        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('price_auto');
        });
    }
};
