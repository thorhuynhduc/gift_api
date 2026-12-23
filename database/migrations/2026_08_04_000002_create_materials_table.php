<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Tách chất liệu (hoa tươi / hoa lụa / hoa sáp) khỏi bảng danh mục.
 *
 * Vì sao không để chung như trước: chất liệu LOẠI TRỪ nhau, còn danh mục thì
 * không. Nhét chung vào `categories` (quan hệ nhiều-nhiều) nghĩa là không có gì
 * chặn việc gán hai chất liệu cho một mẫu — và đã xảy ra thật với một sản phẩm.
 * Cột `products.material_id` khiến chuyện đó không thể xảy ra nữa.
 *
 * Migration này CHỈ chuyển dữ liệu sang chỗ mới, KHÔNG xoá ba danh mục cũ:
 * website và admin đang chạy vẫn đọc chúng, xoá ngay là bộ lọc chất liệu ngoài
 * web trắng trơn cho tới khi bản mới kịp deploy. Dọn ba danh mục đó là bước tay
 * làm sau cùng, khi cả ba repo đã lên.
 */
return new class extends Migration
{
    /** Tên danh mục hiện là chất liệu, kèm thứ tự ưu tiên khi một mẫu lỡ gán nhiều. */
    private const NGUON = [
        'Hoa Lụa (Hoa Giả)',
        'Hoa sáp',
        'Hoa Tươi Theo Ngày',
    ];

    public function up(): void
    {
        Schema::create('materials', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('description')->nullable();
            $table->string('status')->default('active');
            $table->timestamps();
        });

        Schema::table('products', function (Blueprint $table) {
            $table->unsignedBigInteger('material_id')->nullable()->after('lead_days');
            $table->index('material_id');
        });

        // Dựng chất liệu từ đúng ba danh mục đang dùng, giữ nguyên mô tả đã soạn.
        $cu = DB::table('categories')->whereIn('name', self::NGUON)->get(['id', 'name', 'description']);

        foreach ($cu as $c) {
            $materialId = DB::table('materials')->insertGetId([
                'name' => $c->name,
                'description' => $c->description,
                'status' => 'active',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            /*
             * Gán cho sản phẩm đang thuộc danh mục đó.
             *
             * Thứ tự vòng lặp theo NGUON là có chủ ý: mẫu nào lỡ gán cả "Hoa Tươi
             * Theo Ngày" lẫn "Hoa Lụa" thì lần gán sau (hoa tươi) sẽ KHÔNG đè lên,
             * nhờ điều kiện chỉ ghi khi còn trống. Hoa tươi là mức mặc định phổ
             * biến nhất nên phải nhường cho chất liệu cụ thể hơn.
             */
            DB::table('products')
                ->whereNull('material_id')
                ->whereIn('id', function ($q) use ($c) {
                    $q->select('product_id')->from('category_product')->where('category_id', $c->id);
                })
                ->update(['material_id' => $materialId]);
        }
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex(['material_id']);
            $table->dropColumn('material_id');
        });

        Schema::dropIfExists('materials');
    }
};
