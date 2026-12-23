<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->enum('type', ['income', 'expense'])->default('expense');
            $table->bigInteger('amount')->default(0);
            $table->string('category')->nullable();
            $table->string('note')->nullable();
            $table->date('occurred_at');
            $table->string('created_by')->default('Admin');
            $table->timestamps();

            $table->index('occurred_at');
            $table->index('type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
