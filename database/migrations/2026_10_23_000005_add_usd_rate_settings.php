<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Tỷ giá USD cho giá quy đổi ở website /en — xem App\Services\UsdRateService.
 *
 * Tạo sẵn cả hai dòng để admin có cái mà sửa ngay. Số khởi đầu 26.000 chỉ để
 * website có số hiển thị cho tới lần `rates:update-usd` đầu tiên. Không ghi đè
 * nếu dòng đã có (admin có thể đã nhập tay trước khi chạy migration).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! DB::table('settings')->where('type', 'usd_rate')->exists()) {
            DB::table('settings')->insert([
                'type' => 'usd_rate',
                'label' => 'Tỷ giá USD (website /en)',
                'value' => '26000',
                'sort_order' => 92,
                'status' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        DB::table('settings')->updateOrInsert(
            ['type' => 'flag_usd_rate_auto'],
            [
                'label' => 'Tự cập nhật tỷ giá USD mỗi sáng',
                'value' => '1',
                'sort_order' => 99,
                'status' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );
    }

    public function down(): void
    {
        DB::table('settings')->whereIn('type', ['usd_rate', 'flag_usd_rate_auto'])->delete();
    }
};
