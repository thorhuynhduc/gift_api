<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Workshop cắm hoa: buổi học (`workshops`), ảnh (`workshop_images`) và lượt đăng ký
 * (`workshop_bookings`). Đăng ký chỉ giữ chỗ khi đã trả đủ qua PayOS — xem
 * App\Services\WorkshopBookingService.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('workshops', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('slug')->unique();
            $table->string('title');
            $table->string('title_en')->nullable();
            $table->text('summary')->nullable();
            $table->text('summary_en')->nullable();
            $table->longText('description')->nullable();
            $table->longText('description_en')->nullable();
            $table->string('takeaway')->nullable();      // mang về gì: "1 bó 15–20 bông…"
            $table->string('takeaway_en')->nullable();
            $table->string('location')->nullable();
            $table->timestamp('starts_at');              // UTC — admin nhập giờ VN (DateHelper::parseVnInput)
            $table->unsignedSmallInteger('duration_minutes')->default(120);
            $table->unsignedBigInteger('price');         // giá / 1 người, thu đủ khi đăng ký
            $table->unsignedSmallInteger('capacity');    // tổng số chỗ
            $table->string('status', 16)->default('draft'); // draft | open | closed
            $table->timestamps();
            $table->softDeletes();
            $table->index(['status', 'starts_at']);
        });

        Schema::create('workshop_images', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('workshop_id')->nullable()->index();
            $table->string('name')->nullable();
            $table->string('uuid');
            $table->string('extension')->nullable();
            $table->string('path')->default('tmp');
            $table->string('key');
            $table->string('path_thumbnail')->nullable();
            $table->string('path_medium')->nullable();
            $table->timestamps();
        });

        Schema::create('workshop_bookings', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->unsignedBigInteger('workshop_id')->index();
            $table->string('name');
            $table->string('phone', 32);
            $table->string('email')->nullable();
            $table->unsignedTinyInteger('quantity');
            $table->text('note')->nullable();
            $table->unsignedBigInteger('amount');
            // pending: đang giữ chỗ chờ trả tiền (tới hold_until) · paid · cancelled · expired
            $table->string('status', 16)->default('pending');
            $table->string('source', 16)->default('website'); // website | admin (shop tự thêm, đã thu ngoài)
            $table->unsignedBigInteger('order_code')->nullable()->unique(); // mã PayOS
            $table->text('checkout_url')->nullable();
            $table->timestamp('hold_until')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('checked_in_at')->nullable();
            $table->string('locale', 5)->default('vi');
            $table->timestamps();
            $table->index(['workshop_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('workshop_bookings');
        Schema::dropIfExists('workshop_images');
        Schema::dropIfExists('workshops');
    }
};
