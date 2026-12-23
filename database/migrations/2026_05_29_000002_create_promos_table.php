<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('promos', function (Blueprint $table) {
            $table->id();
            $table->string('tag')->nullable();
            $table->string('stamp')->nullable();
            $table->string('value')->nullable();
            $table->string('value_prefix')->nullable();
            $table->string('value_unit')->nullable();
            $table->string('value_strike')->nullable();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('cta_text')->nullable();
            $table->string('cta_link')->nullable();
            $table->string('code')->nullable();
            $table->string('fine')->nullable();
            $table->string('variant')->default('sale');
            $table->integer('sort_order')->default(0);
            $table->tinyInteger('status')->default(1);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('promos');
    }
};
