<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Lưu mỗi lần một mã được dùng, để chặn dùng lại.
 *
 * Ràng buộc "mã + số điện thoại tính là một lần sử dụng" được đặt ở tầng DATABASE
 * (unique index) chứ không chỉ kiểm tra trong PHP: hai request đặt hàng gần như
 * cùng lúc với cùng mã + cùng số đều có thể vượt qua bước kiểm tra rồi cùng ghi,
 * chỉ có unique index mới chặn được thật sự.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('promo_redemptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('promo_id')->constrained('promos')->cascadeOnDelete();
            $table->string('code');                       // chép lại tên mã lúc dùng, phòng khi mã bị sửa/xoá
            $table->string('customer_phone', 20);
            $table->foreignId('order_id')->nullable()->constrained('orders')->nullOnDelete();
            $table->bigInteger('discount_amount')->default(0);
            $table->timestamps();

            $table->unique(['promo_id', 'customer_phone'], 'promo_phone_unique');
            $table->index('customer_phone');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('promo_redemptions');
    }
};
