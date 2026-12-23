<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Công thức giá A–F (App\Services\SuggestedPrice):
 *  - `ingredients.wastage_percent`: hao hụt riêng từng loài (%, 15 = +15%). NULL = mặc định
 *    trong config/pricing.php (10%, hoa dễ dập 15%).
 *  - `ingredients.is_container`: phụ kiện là vỏ đựng (giỏ/vali/hộp/kệ). Công thức có vỏ đựng
 *    thì KHÔNG tự cộng phụ kiện theo danh mục — tránh tính giỏ 2 lần.
 *  - `categories.accessory_cost`: phụ kiện tự cộng cho mẫu thuộc danh mục (giấy gói cho Bó Hoa,
 *    giỏ cho Giỏ/Lẵng, kệ cho Kệ Hoa…). 0 = không cộng. Mẫu nhiều danh mục lấy số lớn nhất.
 *
 * Điền sẵn hao hụt ƯỚC TÍNH theo tên loài (admin sửa lại ở màn Loài hoa). Tên không có
 * trong bảng dưới thì để NULL = mặc định.
 */
return new class extends Migration
{
    /** Từ khoá (không dấu, nguyên từ) → hao hụt %. Xét từ trên xuống, khớp đầu tiên thắng. */
    private const HAO_HUT = [
        ['lua', 0],            // hoa lụa không hỏng
        ['pingpong trang tri', 5],
        ['peony', 25], ['mau don peony', 25],
        ['cam tu cau', 25],    // héo nhanh, dễ dập
        ['tulip', 20],
        ['mao luong', 20], ['thuoc duoc', 20], ['sen', 20],
        ['lan ho diep', 15], ['calla', 15], ['ly', 15],
        ['ecu', 10], ['victor', 10], // hồng nhập, đều bông
        ['hong', 15],          // hồng thường: dập cánh ngoài, gãy cổ
        ['whisky', 15], ['huong duong', 15], ['dien vi', 15], ['dong tien', 15],
        ['thuy tien', 15], ['phi yen', 15],
        ['cuc', 5],            // cúc rất bền
        ['hong mon', 5], ['thien dieu', 5], ['nhim', 5], ['plume', 5], ['salix', 5],
        ['monstera', 5], ['cau canh', 5], ['dola', 5],
        ['lay on', 10], ['baby', 10], ['thach thao', 10], ['chiet xa', 10], ['sao xanh', 10],
        ['phang', 10], ['thuy chau', 10], ['ren', 10], ['cat tuong', 10], ['scabiosa', 10],
        ['cam chuong', 10], ['vu nu', 10], ['bach dan', 10], ['la', 10],
    ];

    private const VO_DUNG = ['gio', 'vali', 'hop', 'ke', 'lang', 'chau'];

    public function up(): void
    {
        Schema::table('ingredients', function (Blueprint $table) {
            $table->unsignedSmallInteger('wastage_percent')->nullable()->after('is_fragile');
            $table->boolean('is_container')->default(false)->after('wastage_percent');
        });
        Schema::table('categories', function (Blueprint $table) {
            $table->unsignedInteger('accessory_cost')->default(0);
        });

        foreach (DB::table('ingredients')->get(['id', 'name', 'kind']) as $i) {
            $ten = ' '.Str::of(Str::ascii((string) $i->name))->lower()->replaceMatches('/[^a-z0-9]+/', ' ')->trim().' ';
            $co = fn (string $k) => str_contains($ten, ' '.$k.' ');

            if ($i->kind === 'phu_kien') {
                $vo = collect(self::VO_DUNG)->contains($co);
                DB::table('ingredients')->where('id', $i->id)->update(['is_container' => $vo]);

                continue;
            }
            // Từ khoá nhiều chữ xét trước ("hong mon" trước "hong"), riêng hoa lụa luôn xét đầu tiên
            $bang = self::HAO_HUT;
            usort($bang, fn ($a, $b) => ($b[0] === 'lua') <=> ($a[0] === 'lua')
                ?: substr_count($b[0], ' ') <=> substr_count($a[0], ' '));
            foreach ($bang as [$k, $pct]) {
                if ($co($k)) {
                    DB::table('ingredients')->where('id', $i->id)->update(['wastage_percent' => $pct]);
                    break;
                }
            }
        }
    }

    public function down(): void
    {
        Schema::table('ingredients', function (Blueprint $table) {
            $table->dropColumn(['wastage_percent', 'is_container']);
        });
        Schema::table('categories', function (Blueprint $table) {
            $table->dropColumn('accessory_cost');
        });
    }
};
