<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('product_images', function (Blueprint $table) {
            $table->string('path_medium')->default('tmp-medium');
        });

        Schema::table('category_images', function (Blueprint $table) {
            $table->string('path_medium')->default('tmp-medium');
        });

        Schema::table('user_images', function (Blueprint $table) {
            $table->string('path_medium')->default('tmp-medium');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('product_images', function (Blueprint $table) {
            $table->dropColumn('path_medium');
        });

        Schema::table('category_images', function (Blueprint $table) {
            $table->dropColumn('path_medium');
        });

        Schema::table('user_images', function (Blueprint $table) {
            $table->dropColumn('path_medium');
        });
    }
};
