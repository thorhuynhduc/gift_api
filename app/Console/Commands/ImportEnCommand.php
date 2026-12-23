<?php

namespace App\Console\Commands;

use Core\Enums\Language;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Nạp bản tiếng Anh (cột <field>_en) từ file JSON {"tên tiếng Việt": "English text"}
 * cho sản phẩm, danh mục, tông màu, chất liệu, tag — website bản /en hiện các
 * cột này, NULL = hiện bản tiếng Việt.
 *
 * Khoá của file LUÔN là tên tiếng Việt (cột `name`), kể cả khi nạp mô tả: id ở
 * máy dev và production khác nhau, còn tên thì giống. Dòng trùng tên nhận cùng
 * một bản dịch.
 *
 * Mặc định KHÔNG ghi đè dòng đã có bản tiếng Anh — admin có thể đã sửa tay.
 * Muốn ghi đè thì thêm --force. Không đụng updated_at: sitemap dùng nó làm
 * lastmod, đổi hàng loạt là Google tưởng cả trăm trang vừa sửa.
 *
 *   php artisan i18n:import products database/data/name_en/products.json
 *   php artisan i18n:import products database/data/description_en/description.json --field=description
 *   php artisan i18n:import tags database/data/name_ko/tags.json --lang=ko --dry-run
 *
 * File của ngôn ngữ khác đặt ở database/data/{name,description,promos}_<mã>/.
 */
class ImportEnCommand extends Command
{
    /** Bảng → các trường có bản tiếng Anh (cột <field>_en). */
    private const FIELDS = [
        'products' => ['name', 'short_description', 'description'],
        'categories' => ['name', 'description'],
        'color_tones' => ['name'],
        'materials' => ['name'],
        'tags' => ['name'],
        'promos' => ['tag', 'stamp', 'title', 'description', 'cta_text', 'fine'],
    ];

    /** Cột tiếng Việt dùng làm khoá của file JSON (mặc định `name`). */
    private const KEY = [
        'promos' => 'title',
    ];

    protected $signature = 'i18n:import
        {table : products | categories | color_tones | materials | tags | promos}
        {file : Đường dẫn file JSON {"tên tiếng Việt": "English text"} (promos: khoá là title tiếng Việt)}
        {--lang=en : Ngôn ngữ đích: en | ko | zh | ru | ja | es — nạp vào cột <field>_<lang>}
        {--field=name : Trường cần nạp, xem FIELDS — products có short_description/description, promos có tag/stamp/title/description/cta_text/fine}
        {--force : Ghi đè cả dòng đã có bản tiếng Anh}
        {--dry-run : Chỉ in ra việc sẽ làm, không ghi DB}';

    protected $description = 'Nạp bản dịch (<field>_<lang>, mặc định en) từ file JSON, khớp theo tên tiếng Việt';

    public function __construct()
    {
        parent::__construct();
        // Tên cũ từ lúc chỉ có tiếng Anh — script/tài liệu cũ vẫn chạy được
        $this->setAliases(['i18n:import-en']);
    }

    public function handle(): int
    {
        $lang = (string) $this->option('lang');
        if (! in_array($lang, Language::codes(), true)) {
            $this->error('--lang phải là một trong: '.implode(', ', Language::codes()));

            return self::FAILURE;
        }
        $table = (string) $this->argument('table');
        $field = (string) $this->option('field');
        // promos không có cột name: không truyền --field thì hiểu là title
        if ($table === 'promos' && $field === 'name') {
            $field = 'title';
        }

        if (! isset(self::FIELDS[$table])) {
            $this->error('Bảng phải là một trong: '.implode(', ', array_keys(self::FIELDS)));

            return self::FAILURE;
        }
        if (! in_array($field, self::FIELDS[$table], true)) {
            $this->error("Bảng {$table} chỉ nạp được: ".implode(', ', self::FIELDS[$table]));

            return self::FAILURE;
        }

        $path = (string) $this->argument('file');
        if (! is_file($path)) {
            $this->error("Không thấy file: {$path}");

            return self::FAILURE;
        }

        $map = json_decode((string) file_get_contents($path), true);
        if (! is_array($map)) {
            $this->error('File không phải JSON dạng {"tên": "bản dịch"}');

            return self::FAILURE;
        }

        // Khoá so khớp: bỏ khoảng trắng thừa, không phân biệt hoa thường —
        // tên nhập tay hay lệch dấu cách / viết hoa ("Chậu hoa" vs "Chậu Hoa")
        $chuan = fn (string $s) => mb_strtolower(preg_replace('/\s+/u', ' ', trim($s)));
        $dich = [];
        foreach ($map as $vi => $en) {
            if (is_string($vi) && is_string($en) && trim($en) !== '') {
                $dich[$chuan($vi)] = trim($en);
            }
        }

        $cot = $field.'_'.$lang;
        $khoa = self::KEY[$table] ?? 'name';
        $ghi = $boQua = $khongCo = 0;
        foreach (DB::table($table)->get(['id', $khoa, $cot]) as $row) {
            $en = $dich[$chuan((string) $row->{$khoa})] ?? null;
            if ($en === null) {
                $khongCo++;

                continue;
            }
            if ($row->{$cot} && ! $this->option('force')) {
                $boQua++;

                continue;
            }
            if (! $this->option('dry-run')) {
                // Query builder không tự đụng updated_at — chỉ ghi đúng một cột
                DB::table($table)->where('id', $row->id)->update([$cot => $en]);
            }
            $ghi++;
        }

        $this->info(($this->option('dry-run') ? '[dry-run] ' : '')."{$table}.{$cot}: ghi {$ghi} · bỏ qua {$boQua} (đã có bản dịch) · {$khongCo} dòng chưa có bản dịch trong file");

        return self::SUCCESS;
    }
}
