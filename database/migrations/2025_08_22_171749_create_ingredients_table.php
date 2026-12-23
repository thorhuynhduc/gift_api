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
        Schema::create('ingredients', function (Blueprint $table) {
            $table->id();
            $table->uuid();
            $table->string('name');
            $table->string('status')->default('active');
            $table->timestamps();
        });

        Schema::create('ingredient_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ingredient_id')->nullable(true);
            $table->string('name')->nullable(true);
            $table->string('uuid');
            $table->string('extension')->nullable(true);
            $table->string('path')->default('tmp');
            $table->string('path_medium')->default('tmp-medium');
            $table->string('path_thumbnail')->default('tmp-thumbnail');
            $table->string('key');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('product_details');
        Schema::dropIfExists('product_detail_images');
    }
};
