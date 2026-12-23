<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Thanh toán chuyển khoản thủ công (App\Services\ManualPayment):
 * - method: 'payos' (mọi dòng cũ) | 'manual'
 * - proof_path / proof_uploaded_at: ảnh xác nhận chuyển khoản khách tải lên,
 *   lưu ở storage/app/private/payment-proofs (KHÔNG qua /media công khai —
 *   chỉ admin đăng nhập mới xem được).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->string('method', 16)->default('payos')->after('order_code');
            $table->string('proof_path')->nullable()->after('qr_code');
            $table->timestamp('proof_uploaded_at')->nullable()->after('proof_path');
            $table->index(['method', 'status']);
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropIndex(['method', 'status']);
            $table->dropColumn(['method', 'proof_path', 'proof_uploaded_at']);
        });
    }
};
