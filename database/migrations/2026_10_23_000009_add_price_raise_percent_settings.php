<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Tăng giá theo % (App\Services\PriceRaise) — tạo sẵn hai dòng ở trạng thái TẮT:
 * công tắc `price_raise_percent_active` và số % `price_raise_percent`.
 * Không có tiền tố flag_ vì website đọc qua GET /settings công khai.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach ([
            ['price_raise_percent_active', 'Tăng giá theo % (bật/tắt)', '0', 95],
            ['price_raise_percent', 'Tăng giá theo % (số %)', '0', 96],
        ] as [$type, $label, $value, $sort]) {
            if (! DB::table('settings')->where('type', $type)->exists()) {
                DB::table('settings')->insert([
                    'type' => $type, 'label' => $label, 'value' => $value,
                    'sort_order' => $sort, 'status' => 1,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        DB::table('settings')->whereIn('type', ['price_raise_percent_active', 'price_raise_percent'])->delete();
    }
};
