<?php

use Core\Helpers\LeadTimeHelper;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Đưa "đặt trước bao lâu" từ hằng số trong code ra bảng settings để admin tự sửa.
 *
 * Seed đúng bằng giá trị đang chạy (1 ngày / 2 tiếng) nên hành vi sau khi deploy
 * không đổi cho tới khi admin chủ động chỉnh.
 */
return new class extends Migration
{
    public function up(): void
    {
        $rows = [
            [
                'type' => LeadTimeHelper::TYPE_DAYS,
                'label' => 'Số ngày đặt trước tối thiểu',
                'value' => (string) LeadTimeHelper::DEFAULT_DAYS,
                'sort_order' => 90,
            ],
            [
                'type' => LeadTimeHelper::TYPE_HOURS,
                'label' => 'Số giờ chuẩn bị tối thiểu',
                'value' => (string) LeadTimeHelper::DEFAULT_HOURS,
                'sort_order' => 91,
            ],
        ];

        foreach ($rows as $row) {
            DB::table('settings')->updateOrInsert(
                ['type' => $row['type']],
                [
                    'label' => $row['label'],
                    'value' => $row['value'],
                    'sort_order' => $row['sort_order'],
                    'status' => 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
        }
    }

    public function down(): void
    {
        DB::table('settings')
            ->whereIn('type', [LeadTimeHelper::TYPE_DAYS, LeadTimeHelper::TYPE_HOURS])
            ->delete();
    }
};
