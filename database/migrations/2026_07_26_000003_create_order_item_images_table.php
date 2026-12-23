<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_item_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_item_id')->nullable();
            $table->string('name')->nullable();
            $table->string('uuid');
            $table->string('extension')->nullable();
            $table->string('path')->default('tmp');
            $table->string('path_medium')->default('tmp-medium');
            $table->string('path_thumbnail')->default('tmp-thumbnail');
            $table->string('key');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_item_images');
    }
};
