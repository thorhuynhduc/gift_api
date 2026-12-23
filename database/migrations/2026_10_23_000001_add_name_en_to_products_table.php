<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tên tiếng Anh của sản phẩm — website bản /en hiện cột này, trống thì hiện
 * tên tiếng Việt. Nạp hàng loạt bằng `php artisan products:import-name-en`,
 * sửa từng mẫu ở form sản phẩm bên admin.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('name_en', 255)->nullable()->after('name');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('name_en');
        });
    }
};
