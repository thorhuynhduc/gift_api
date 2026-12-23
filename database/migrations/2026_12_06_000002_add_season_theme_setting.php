<?php

use App\Services\SeasonTheme;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Giao diện mùa lễ (App\Services\SeasonTheme):
 * - `settings.value` từ varchar(255) lên TEXT — dòng `season_theme` là JSON có câu
 *   thông báo 2 ngôn ngữ × 2 theme, vượt 255 ký tự.
 * - Tạo sẵn dòng `season_theme` ở trạng thái TẮT, admin bật ở "Cài đặt website".
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            $table->text('value')->change();
        });

        if (! DB::table('settings')->where('type', SeasonTheme::TYPE)->exists()) {
            DB::table('settings')->insert([
                'type' => SeasonTheme::TYPE,
                'label' => 'Giao diện mùa lễ',
                'value' => json_encode(SeasonTheme::macDinh(), JSON_UNESCAPED_UNICODE),
                'sort_order' => 93,
                'status' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('settings')->where('type', SeasonTheme::TYPE)->delete();
        Schema::table('settings', function (Blueprint $table) {
            $table->string('value')->change();
        });
    }
};
