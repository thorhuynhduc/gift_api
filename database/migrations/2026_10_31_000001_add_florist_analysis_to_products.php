<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Phân tích bó hoa từ ảnh (hoa chủ đạo, phụ, điểm nhấn, gợi ý thay thế giảm chi phí…)
    // — thông tin NỘI BỘ, chỉ admin đã đăng nhập thấy. Xem ApplyFloristAnalysisCommand.
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->json('florist_analysis')->nullable()->after('additional_information');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('florist_analysis');
        });
    }
};
