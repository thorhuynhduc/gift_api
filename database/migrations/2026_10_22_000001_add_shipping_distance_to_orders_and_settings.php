<?php

use App\Services\ShippingService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Phí ship tính theo km (thay mức 35.000₫ cố định).
 *
 * - orders.delivery_place_id     place_id Google khách chọn từ gợi ý (null = khách gõ tay)
 * - orders.delivery_distance_km  quãng đường đã dùng để tính phí; null = không đo được,
 *                                đơn bị thu phí dự phòng → admin nên kiểm tra lại
 * - 5 dòng settings bảng giá, seed đúng mức chủ shop chốt (Xanh SM +20%)
 */
return new class extends Migration
{
    private const LABELS = [
        ShippingService::TYPE_BASE_FEE => 'Phí ship mở cửa (đ)',
        ShippingService::TYPE_BASE_KM => 'Số km tính trong phí mở cửa',
        ShippingService::TYPE_PER_KM => 'Phí ship mỗi km tiếp theo (đ)',
        ShippingService::TYPE_MARKUP => 'Cộng thêm vào phí ship (%)',
        ShippingService::TYPE_FALLBACK => 'Phí ship khi không đo được km (đ)',
    ];

    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('delivery_place_id', 300)->nullable()->after('delivery_address');
            $table->decimal('delivery_distance_km', 6, 2)->nullable()->after('delivery_place_id');
        });

        $thuTu = 95;
        foreach (ShippingService::DEFAULTS as $type => $value) {
            DB::table('settings')->updateOrInsert(
                ['type' => $type],
                [
                    // DEFAULTS về sau có thêm khoá mới → không có nhãn thì dùng tạm tên khoá
                    'label' => self::LABELS[$type] ?? $type,
                    'value' => (string) $value,
                    'sort_order' => $thuTu++,
                    'status' => 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
        }
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['delivery_place_id', 'delivery_distance_km']);
        });

        DB::table('settings')->whereIn('type', array_keys(ShippingService::DEFAULTS))->delete();
    }
};
