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
        Schema::create('product_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->nullable(true);
            $table->string('name')->nullable(true);
            $table->string('uuid');
            $table->string('extension')->nullable(true);
            $table->string('path')->default('tmp');
            $table->string('key');
            $table->timestamps();
        });

        Schema::create('category_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->nullable(true);
            $table->string('name')->nullable(true);
            $table->string('uuid');
            $table->string('extension')->nullable(true);
            $table->string('path')->default('tmp');
            $table->string('key');
            $table->timestamps();
        });

        Schema::create('user_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable(true);
            $table->string('name')->nullable(true);
            $table->string('uuid');
            $table->string('extension')->nullable(true);
            $table->string('path')->default('tmp');
            $table->string('key');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('product_images');
        Schema::dropIfExists('category_images');
        Schema::dropIfExists('user_images');
    }
};
