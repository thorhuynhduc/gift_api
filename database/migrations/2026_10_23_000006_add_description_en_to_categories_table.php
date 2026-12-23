<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Mô tả tiếng Anh của danh mục — đoạn giới thiệu trên trang /en/danh-muc/...,
 * đồng thời là meta description + JSON-LD CollectionPage của trang đó (trước đây
 * bản /en vẫn đưa đoạn tiếng Việt cho Google). NULL = hiện mô tả tiếng Việt.
 * Nạp: php artisan i18n:import-en categories database/data/description_en/categories.json --field=description
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->text('description_en')->nullable()->after('description');
        });
    }

    public function down(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->dropColumn('description_en');
        });
    }
};
