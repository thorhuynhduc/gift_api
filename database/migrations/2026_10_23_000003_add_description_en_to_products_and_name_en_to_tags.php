<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Mô tả tiếng Anh của sản phẩm + tên tiếng Anh của tag — website bản /en hiện
 * các cột này, NULL = hiện bản tiếng Việt.
 * Nạp: php artisan i18n:import-en products <file> --field=description (hoặc short_description)
 *      php artisan i18n:import-en tags <file>
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->text('short_description_en')->nullable()->after('short_description');
            $table->text('description_en')->nullable()->after('description');
        });

        Schema::table('tags', function (Blueprint $table) {
            $table->string('name_en', 255)->nullable()->after('name');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['short_description_en', 'description_en']);
        });

        Schema::table('tags', function (Blueprint $table) {
            $table->dropColumn('name_en');
        });
    }
};
