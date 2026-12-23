<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('order_id')->unique();
            $table->unsignedBigInteger('order_code')->nullable();
            $table->bigInteger('amount')->default(0);
            $table->string('status')->default('PENDING');
            $table->text('checkout_url')->nullable();
            $table->text('qr_code')->nullable();
            $table->unsignedBigInteger('expired_at')->nullable();
            $table->timestamps();

            $table->index('order_code');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
