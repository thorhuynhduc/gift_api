<?php

use App\Services\IngredientClassifier;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Phân loại nguyên liệu cho giá đề xuất (App\Services\SuggestedPrice):
 * - kind: 'hoa' | 'la' | 'phu_kien' — phụ kiện cộng thẳng, không nhân hao hụt
 * - is_fragile: hoa dễ dập, hao hụt 1,15 thay vì 1,10
 * Điền sẵn bằng cách ĐOÁN theo tên (IngredientClassifier), admin soát lại ở form
 * nguyên liệu. Ghi bằng query builder để không chạm `updated_at`.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ingredients', function (Blueprint $table) {
            $table->string('kind', 20)->nullable()->after('unit');
            $table->boolean('is_fragile')->default(false)->after('kind');
        });

        foreach (DB::table('ingredients')->get(['id', 'name']) as $i) {
            $g = IngredientClassifier::guess((string) $i->name);
            DB::table('ingredients')->where('id', $i->id)->update(['kind' => $g['kind'], 'is_fragile' => $g['is_fragile']]);
        }
    }

    public function down(): void
    {
        Schema::table('ingredients', function (Blueprint $table) {
            $table->dropColumn(['kind', 'is_fragile']);
        });
    }
};
