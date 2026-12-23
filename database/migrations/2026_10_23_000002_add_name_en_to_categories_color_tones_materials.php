<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tên tiếng Anh cho danh mục, tông màu, chất liệu — website bản /en hiện cột này
 * (chip lọc, tiêu đề trang danh mục, thẻ sản phẩm), NULL = hiện tên tiếng Việt.
 * Slug trang /danh-muc/... vẫn sinh từ tên tiếng Việt ở cả hai bản để URL không đổi.
 * Nạp: php artisan i18n:import-en <bảng> database/data/name_en/<bảng>.json
 */
return new class extends Migration
{
    private const TABLES = ['categories', 'color_tones', 'materials'];

    public function up(): void
    {
        foreach (self::TABLES as $t) {
            Schema::table($t, function (Blueprint $table) {
                $table->string('name_en', 255)->nullable()->after('name');
            });
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $t) {
            Schema::table($t, function (Blueprint $table) {
                $table->dropColumn('name_en');
            });
        }
    }
};
