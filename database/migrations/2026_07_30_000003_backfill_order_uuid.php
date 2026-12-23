<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Ramsey\Uuid\Uuid;

/**
 * Cấp uuid cho các đơn còn thiếu.
 *
 * `Checkout/Store` quên gán uuid nên mọi đơn khách tự đặt trên website đều có
 * `uuid = NULL`: khách không mở được `/don-hang/{uuid}`, và ở admin nút "copy
 * link theo dõi" cũng ẩn (nó có `v-if="o.uuid"`). Chỉ đơn nhân viên lên ở admin
 * mới có link — đúng cái ngược với mong đợi.
 *
 * Bản thân code đã vá, migration này lo phần dữ liệu đã lỡ sinh ra.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Lấy hết id trước rồi mới ghi: chunk() sẽ nhảy cóc vì chính cột đang
        // lọc bị sửa ngay trong lúc duyệt.
        $ids = DB::table('orders')
            ->where(fn ($q) => $q->whereNull('uuid')->orWhere('uuid', ''))
            ->orderBy('id')
            ->pluck('id');

        foreach ($ids as $id) {
            DB::table('orders')->where('id', $id)->update(['uuid' => (string) Uuid::uuid4()]);
        }
    }

    public function down(): void
    {
        // Không rollback: xoá uuid đi là làm hỏng link đã gửi cho khách.
    }
};
