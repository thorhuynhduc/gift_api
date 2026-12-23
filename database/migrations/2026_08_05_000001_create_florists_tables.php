<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Thợ cắm hoa + luồng mời nhận đơn qua Telegram.
 *
 * Vì sao KHÔNG dùng bảng `users`: thợ không đăng nhập admin. `users` bắt buộc
 * email + mật khẩu + xác thực email, tạo tài khoản cho người sẽ không bao giờ
 * đăng nhập là vô ích và còn phình bề mặt tấn công (chưa có RBAC, mọi user đăng
 * nhập được thấy và làm mọi thứ). `users.role` có sẵn giá trị `tho_cam_hoa`
 * nhưng chưa middleware nào đọc nó.
 *
 * Enum `OrderStatus` đã có `assigned` = "Đã gán florist" và `Order::next_action`
 * đã nhắc "Cần gán florist" từ trước — chỉ thiếu chỗ lưu GÁN CHO AI. Đó là cột
 * `orders.florist_id` ở đây.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('florists', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('name');
            $table->string('phone', 20)->nullable();

            // Telegram: mỗi thợ nhận tin riêng. chat_id chỉ biết được khi thợ chủ
            // động nhắn cho bot (Telegram không cho tra chat_id từ số điện thoại),
            // nên phải có bước kết nối: admin sinh mã, thợ gửi mã cho bot.
            $table->string('telegram_chat_id', 40)->nullable()->index();
            $table->string('telegram_link_code', 12)->nullable()->unique();
            $table->timestamp('telegram_linked_at')->nullable();

            // Khoảng giá trị đơn thợ được nhận. null = không giới hạn phía đó.
            // Lưu đồng, kiểu integer cho khớp cách tính tiền ở toàn bộ hệ thống.
            $table->unsignedBigInteger('min_amount')->nullable();
            $table->unsignedBigInteger('max_amount')->nullable();

            $table->string('status')->default('active');
            $table->string('note')->nullable();
            $table->timestamps();
        });

        // Thế mạnh theo danh mục. Cố tình cho gán CẢ 15 danh mục thay vì chỉ 9
        // danh mục kiểu dáng: 15 danh mục hiện trộn hai trục (kiểu dáng vs dịp
        // tặng), nhưng lọc trục nào là quyết định nghiệp vụ, không nên chôn vào
        // code. Ghép đơn dùng phép GIAO nên chỉ cần admin đừng tick danh mục dịp
        // (Sinh Nhật, Tốt nghiệp...) là không bị khớp tràn — màn admin có gợi ý.
        Schema::create('florist_category', function (Blueprint $table) {
            $table->unsignedBigInteger('florist_id');
            $table->unsignedBigInteger('category_id');
            $table->primary(['florist_id', 'category_id']);
            $table->index('category_id');
        });

        // Thế mạnh theo chất liệu — làm hoa lụa và hoa sáp là kỹ thuật khác hoa tươi.
        Schema::create('florist_material', function (Blueprint $table) {
            $table->unsignedBigInteger('florist_id');
            $table->unsignedBigInteger('material_id');
            $table->primary(['florist_id', 'material_id']);
            $table->index('material_id');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->unsignedBigInteger('florist_id')->nullable()->after('created_by');
            $table->timestamp('assigned_at')->nullable()->after('florist_id');
            $table->index('florist_id');
        });

        /**
         * Phiếu mời nhận đơn — một dòng cho mỗi thợ khớp thế mạnh.
         *
         * Cần bảng riêng chứ không nhét vào `orders` vì đơn được mời cho NHIỀU
         * thợ cùng lúc (ai bấm nhận trước thì được), và mỗi thợ phải có link
         * riêng: link vừa xác định đơn vừa xác định người bấm. Dùng chung một
         * token cho cả đơn thì không biết ai nhận.
         *
         * `token` là bí mật duy nhất bảo vệ trang xem đơn (có SĐT + địa chỉ
         * khách), nên phải dài và random — sinh ở FloristOffer::newToken().
         */
        Schema::create('order_florist_offers', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('order_id');
            $table->unsignedBigInteger('florist_id');
            $table->string('token', 64)->unique();
            $table->timestamp('notified_at')->nullable();
            $table->timestamp('claimed_at')->nullable();
            $table->timestamp('declined_at')->nullable();
            $table->timestamps();

            $table->unique(['order_id', 'florist_id']);
            $table->index('order_id');
        });

        Schema::create('telegram_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(['florist_id']);
            $table->dropColumn(['florist_id', 'assigned_at']);
        });

        Schema::dropIfExists('order_florist_offers');
        Schema::dropIfExists('florist_material');
        Schema::dropIfExists('florist_category');
        Schema::dropIfExists('florists');
        Schema::dropIfExists('telegram_settings');
    }
};
