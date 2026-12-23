<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

/**
 * Chuyển đợt tăng giá 23/10/2026 từ "sửa thẳng giá trong DB" sang công tắc
 * (App\Services\PriceRaise): trả các mẫu về giá gốc theo file sao lưu của
 * `products:raise-prices`, rồi BẬT công tắc — giá khách thấy không đổi.
 *
 * Cả hai việc nằm trong một migration để không có lúc nào giá bị cộng hai lần
 * (giá đã tăng + công tắc bật) hoặc tụt về giá cũ (giá gốc + công tắc tắt).
 * Máy chưa từng chạy đợt tăng giá (không có file sao lưu) thì chỉ tạo công tắc
 * ở trạng thái TẮT.
 */
return new class extends Migration
{
    private const TAG = '2026-10-23';

    public function up(): void
    {
        $daTangGia = is_file(storage_path('app/price-backups/'.self::TAG.'.json'));

        if ($daTangGia) {
            Artisan::call('products:raise-prices', ['--rollback' => self::TAG]);
        }

        DB::table('settings')->updateOrInsert(
            ['type' => 'price_raise_active'],
            [
                'label' => 'Tăng giá theo bậc (+50k/+100k/+150k/+200k)',
                'value' => $daTangGia ? '1' : '0',
                'sort_order' => 94,
                'status' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );
    }

    public function down(): void
    {
        DB::table('settings')->where('type', 'price_raise_active')->delete();
    }
};
