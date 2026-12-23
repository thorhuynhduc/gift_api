<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Mã giảm giá RIÊNG cho từng khách, mỗi mã dùng đúng MỘT lần.
 *
 * Khác `promos`: bảng đó là thẻ ưu đãi hiển thị ở trang chủ, mỗi thẻ một mã
 * dùng chung cho mọi khách (giới hạn theo số điện thoại). Ở đây admin tạo một
 * mã cho một khách cụ thể — dùng cho chiến dịch "follow Facebook/TikTok/
 * Instagram rồi nhắn admin xin mã giảm 15%".
 *
 * Mã đã dùng KHÔNG xoá đi: giữ lại để tra cứu đơn nào đã áp mã nào, phát cho ai.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('promo_codes', function (Blueprint $table) {
            $table->id();
            $table->string('code', 64)->unique();                 // mã admin gõ tay, VD LAN15
            $table->string('discount_type', 16)->default('percent'); // percent | fixed
            $table->decimal('discount_value', 12, 2)->default(0);
            $table->bigInteger('max_discount')->nullable();        // trần giảm (đồng), null = không giới hạn
            $table->string('channel', 32)->nullable();             // facebook | tiktok | instagram | other
            $table->string('issued_to')->nullable();               // tên/link FB của khách được phát mã
            $table->string('note')->nullable();
            $table->tinyInteger('status')->default(1);             // 0 = tạm khoá, không cho dùng

            // Dấu vết lúc mã được tiêu. used_at khác null nghĩa là mã đã hết hiệu lực.
            $table->timestamp('used_at')->nullable();
            $table->string('used_by_phone', 20)->nullable();
            $table->foreignId('used_order_id')->nullable()->constrained('orders')->nullOnDelete();
            $table->bigInteger('used_discount_amount')->nullable();

            $table->timestamps();

            $table->index('used_at');
            $table->index('channel');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('promo_codes');
    }
};
