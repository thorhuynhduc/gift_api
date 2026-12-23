<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Ảnh banner riêng của buổi workshop — nền phía sau tấm vé, tách khỏi ảnh bó hoa. */
    public function up(): void
    {
        Schema::table('workshop_images', function (Blueprint $table) {
            $table->boolean('is_banner')->default(false)->after('workshop_id');
        });
    }

    public function down(): void
    {
        Schema::table('workshop_images', function (Blueprint $table) {
            $table->dropColumn('is_banner');
        });
    }
};
