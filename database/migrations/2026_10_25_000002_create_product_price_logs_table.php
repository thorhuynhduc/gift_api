<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Log mỗi lần admin bấm áp dụng giá đề xuất (PriceSuggestion/Apply).
 * `old_price`/`new_price` là giá GỐC (`products.price`); `*_sell_price` là giá
 * khách trả lúc đó (sau công tắc tăng giá — App\Services\PriceRaise).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_price_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('product_id')->index();
            $table->bigInteger('old_price');
            $table->bigInteger('new_price');
            $table->bigInteger('old_sell_price');
            $table->bigInteger('new_sell_price');
            $table->bigInteger('suggested_price');
            $table->string('source', 30)->default('suggested');
            $table->unsignedBigInteger('user_id')->nullable();
            $table->timestamp('created_at')->useCurrent()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_price_logs');
    }
};
