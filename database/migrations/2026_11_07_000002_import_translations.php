<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Artisan;

/**
 * Nạp bản dịch ko/zh/ru/ja/es (database/data/{name,description,promos}_<mã>/) vào các
 * cột vừa thêm ở migration 2026_11_07_000001. Khớp theo tên tiếng Việt.
 *
 * KHÔNG dùng --force: dòng nào đã có bản dịch (admin sửa tay) thì giữ nguyên, nên
 * chạy lại hay chạy sau khi admin đã nhập vẫn an toàn. Không đụng updated_at.
 * Tiếng Anh đã nạp từ 23/10/2026 nên không nằm ở đây.
 */
return new class extends Migration
{
    private const LANGS = ['ko', 'zh', 'ru', 'ja', 'es'];

    public function up(): void
    {
        $d = database_path('data');

        foreach (self::LANGS as $l) {
            foreach (['products', 'categories', 'color_tones', 'materials', 'tags'] as $bang) {
                $this->nap($bang, "$d/name_$l/$bang.json", $l);
            }
            $this->nap('products', "$d/description_$l/short_description.json", $l, 'short_description');
            $this->nap('products', "$d/description_$l/description.json", $l, 'description');
            $this->nap('categories', "$d/description_$l/categories.json", $l, 'description');
            foreach (['tag', 'stamp', 'title', 'description', 'cta_text', 'fine'] as $cot) {
                $this->nap('promos', "$d/promos_$l/$cot.json", $l, $cot);
            }
        }
    }

    private function nap(string $bang, string $file, string $lang, string $field = 'name'): void
    {
        if (! is_file($file)) {
            return;
        }
        Artisan::call('i18n:import', ['table' => $bang, 'file' => $file, '--lang' => $lang, '--field' => $field]);
    }

    public function down(): void
    {
        // Không xoá bản dịch khi rollback: có thể lẫn với phần admin đã nhập tay.
    }
};
