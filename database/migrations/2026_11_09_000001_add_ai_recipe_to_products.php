<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Đề xuất công thức hoa do AI phân tích từ ảnh (lệnh products:analyze-recipes).
 * KHÔNG phải công thức thật: chỉ admin xem và bấm áp dụng — xem AiRecipeFeature.
 * `ai_recipe_analyzed_at` tách riêng để lệnh lọc "mẫu cũ cần phân tích lại" bằng index, không đọc JSON.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->json('ai_recipe')->nullable()->after('florist_analysis');
            $table->timestamp('ai_recipe_analyzed_at')->nullable()->after('ai_recipe')->index();
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['ai_recipe', 'ai_recipe_analyzed_at']);
        });
    }
};
