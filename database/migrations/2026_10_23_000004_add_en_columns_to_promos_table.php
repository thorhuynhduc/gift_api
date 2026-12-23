<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Bản tiếng Anh của thẻ ưu đãi ở trang chủ (website /en). NULL = hiện tiếng Việt.
 * Chỉ các cột chữ; value/value_unit/value_strike là số và ký hiệu nên dùng chung.
 * Nạp: php artisan i18n:import-en promos <file> --field=<cột> (khoá theo title tiếng Việt)
 */
return new class extends Migration
{
    private array $cot = ['tag', 'stamp', 'title', 'description', 'cta_text', 'fine'];

    public function up(): void
    {
        Schema::table('promos', function (Blueprint $table) {
            foreach ($this->cot as $c) {
                $table->text($c.'_en')->nullable()->after($c);
            }
        });
    }

    public function down(): void
    {
        Schema::table('promos', function (Blueprint $table) {
            $table->dropColumn(array_map(fn ($c) => $c.'_en', $this->cot));
        });
    }
};
