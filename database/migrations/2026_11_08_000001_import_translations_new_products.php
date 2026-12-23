<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Artisan;

/**
 * Nạp nốt bản dịch ko/zh/ru/ja/es cho 19 sản phẩm thêm/đổi tên sau bản chụp 23/10/2026
 * (không có trong lần nạp ở migration 2026_11_07_000002). Cùng quy tắc: không --force,
 * dòng nào đã có bản dịch thì giữ nguyên, chạy lại an toàn.
 */
return new class extends Migration
{
    private const LANGS = ['ko', 'zh', 'ru', 'ja', 'es'];

    public function up(): void
    {
        $d = database_path('data');

        foreach (self::LANGS as $l) {
            foreach ([
                ['name_'.$l.'/products.json', 'name'],
                ['description_'.$l.'/short_description.json', 'short_description'],
                ['description_'.$l.'/description.json', 'description'],
            ] as [$file, $field]) {
                if (is_file("$d/$file")) {
                    Artisan::call('i18n:import', ['table' => 'products', 'file' => "$d/$file", '--lang' => $l, '--field' => $field]);
                }
            }
        }
    }

    public function down(): void
    {
        // Không xoá bản dịch khi rollback: có thể lẫn với phần admin đã nhập tay.
    }
};
