<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Xoá lượt truy cập giả đã dùng để kiểm chứng bộ lọc bot mới.
 *
 * Sau khi siết `RecordVisitFeature::BOT_PATTERN`, cần chứng minh khách vào từ
 * app Zalo đã được tính là người thật, nên có gửi MỘT lượt giả với User-Agent
 * Zalo lên production (phiên `kiem-tra-zalo-1`). Việc kiểm chứng xong rồi, dòng
 * này không phải khách thật nên phải bỏ khỏi thống kê.
 *
 * Xoá theo `session_id` chứ không theo đường dẫn hay thời điểm: đường dẫn là
 * "/" nên trùng với lượt của khách thật, xoá nhầm là mất số liệu thật.
 */
return new class extends Migration
{
    private const PHIEN_KIEM_TRA = 'kiem-tra-zalo-1';

    public function up(): void
    {
        $xoa = DB::table('page_views')
            ->where('session_id', self::PHIEN_KIEM_TRA)
            ->delete();

        echo "  page_views: xoa $xoa luot truy cap kiem thu (phien ".self::PHIEN_KIEM_TRA.").\n";
    }

    public function down(): void
    {
        // Không tạo lại: đây là dữ liệu rác, khôi phục cũng vô nghĩa.
    }
};
