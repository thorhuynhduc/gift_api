<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Dọn lại dữ liệu truy cập cũ sau khi siết bộ lọc bot.
 *
 * Bộ lọc cũ chặn theo từ khoá quá rộng: `zalo`, `facebook`, `google`, `preview`,
 * `fetch`... Khách thật mở link TRONG ứng dụng Zalo có User-Agent chứa chữ
 * "Zalo" nên bị gắn nhãn bot và biến mất khỏi mọi thống kê — đúng nguồn khách
 * chính của shop.
 *
 * Hai bước:
 *
 *  1. GỠ NHÃN OAN. Cột `browser` được tính cho MỌI dòng, kể cả dòng bị coi là
 *     bot. Chỉ trình duyệt nhúng trong app mới ra 'Zalo' / 'Facebook' / 'TikTok';
 *     bot thật của các hãng đó (facebookexternalhit…) không khớp mẫu trình duyệt
 *     nào nên `browser` để trống. Vậy dòng bot + browser thuộc nhóm này = khách
 *     thật bị nhận nhầm.
 *
 *  2. XOÁ DÒNG BOT CÒN LẠI. Không giữ lại được gì từ chúng vì bảng cũ không lưu
 *     User-Agent gốc để phân loại lại, mà để đó thì bảng cứ phình theo lượt
 *     crawl của Google/Facebook.
 *
 * Chỉ chạy một lần. Từ đây trở đi User-Agent được lưu lại nên không cần xoá nữa.
 */
return new class extends Migration
{
    /** Trình duyệt nhúng trong ứng dụng — chỉ người thật mới có. */
    private const TRINH_DUYET_NGUOI_THAT = ['Zalo', 'Facebook', 'TikTok'];

    public function up(): void
    {
        $cuu = DB::table('page_views')
            ->where('is_bot', true)
            ->whereIn('browser', self::TRINH_DUYET_NGUOI_THAT)
            ->update(['is_bot' => false]);

        $xoa = DB::table('page_views')->where('is_bot', true)->delete();

        // In ra để còn đối chiếu trong log deploy — dữ liệu đã xoá không lấy lại được.
        echo "  page_views: go nhan bot oan cho $cuu luot khach that, xoa $xoa dong bot.\n";
    }

    public function down(): void
    {
        // Không khôi phục được: các dòng bot đã bị xoá hẳn.
    }
};
