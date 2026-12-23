<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Thêm cột dịch tiếng Hàn / Trung / Nga / Nhật / Tây Ban Nha (ko, zh, ru, ja, es)
 * cạnh các cột `_en` đã có — cùng quy tắc: NULL = website hiện bản tiếng Việt.
 * Nạp hàng loạt: php artisan i18n:import <mã> <bảng> <file> (xem CLAUDE.md gotcha 30).
 */
return new class extends Migration
{
    private const LANGS = ['ko', 'zh', 'ru', 'ja', 'es'];

    /** bảng => [trường => kiểu cột]; cột mới đặt ngay sau cột `<trường>_en`. */
    private const COLUMNS = [
        'products' => ['name' => 'string', 'short_description' => 'text', 'description' => 'text'],
        'categories' => ['name' => 'string', 'description' => 'text'],
        'color_tones' => ['name' => 'string'],
        'materials' => ['name' => 'string'],
        'tags' => ['name' => 'string'],
        'promos' => [
            'tag' => 'text', 'stamp' => 'text', 'title' => 'text',
            'description' => 'text', 'cta_text' => 'text', 'fine' => 'text',
        ],
        'workshops' => ['title' => 'string', 'summary' => 'text', 'description' => 'longText', 'takeaway' => 'string'],
    ];

    public function up(): void
    {
        foreach (self::COLUMNS as $bang => $truong) {
            Schema::table($bang, function (Blueprint $table) use ($truong) {
                foreach ($truong as $ten => $kieu) {
                    $truoc = $ten.'_en';
                    foreach (self::LANGS as $lang) {
                        $col = $kieu === 'string' ? $table->string($ten.'_'.$lang, 255) : $table->{$kieu}($ten.'_'.$lang);
                        $col->nullable()->after($truoc);
                        $truoc = $ten.'_'.$lang;
                    }
                }
            });
        }
    }

    public function down(): void
    {
        foreach (self::COLUMNS as $bang => $truong) {
            Schema::table($bang, function (Blueprint $table) use ($truong) {
                foreach (array_keys($truong) as $ten) {
                    $table->dropColumn(array_map(fn ($l) => $ten.'_'.$l, self::LANGS));
                }
            });
        }
    }
};
