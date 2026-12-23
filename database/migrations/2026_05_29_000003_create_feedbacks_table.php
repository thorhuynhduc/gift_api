<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('feedbacks', function (Blueprint $table) {
            $table->id();
            $table->string('placement')->nullable();
            $table->string('name')->nullable();
            $table->string('uuid');
            $table->string('extension')->nullable();
            $table->string('path')->default('tmp');
            $table->string('path_medium')->default('tmp-medium');
            $table->string('path_thumbnail')->default('tmp-thumbnail');
            $table->string('key');
            $table->integer('sort_order')->default(0);
            $table->tinyInteger('status')->default(1);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('feedbacks');
    }
};
