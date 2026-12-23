<?php

namespace App\Services;

use Carbon\Carbon;
use Core\Models\Category;

/**
 * Giao diện mùa lễ của website (Giáng sinh / Tết Nguyên Đán).
 *
 * Lưu ở MỘT dòng `settings.type = season_theme`, value là JSON:
 *   {
 *     "mode": "off" | "auto" | "noel" | "tet",
 *     "noel": {"from": "2026-12-01", "to": "2026-12-25", "category_id": 31, "notice_vi": "", "notice_en": ""},
 *     "tet":  {...cùng cấu trúc}
 *   }
 * - `auto`: website tự bật theme có hôm nay (giờ VN) nằm trong [from, to], hết hạn tự về mặc định.
 * - `noel` / `tet`: bật cứng, bỏ qua ngày. `off`: luôn giao diện thường.
 * - `category_id`: danh mục đưa lên khối "mẫu nổi bật" trang chủ khi theme đang bật.
 * - `notice_*`: chữ thanh thông báo trên cùng, để trống thì website dùng câu mặc định của từng ngôn ngữ.
 *
 * Type cố ý KHÔNG có tiền tố `flag_`: GET /settings công khai loại hết `flag_*`, mà
 * website phải đọc được dòng này lúc SSR. Không có gì bí mật trong đó.
 * Website tự quyết theme nào đang bật (fe/composables/useSeasonTheme.js) — API chỉ
 * giữ cho dữ liệu đúng hình dạng, để admin gõ sai không làm website hiểu nhầm.
 */
class SeasonTheme
{
    public const TYPE = 'season_theme';

    public const THEMES = ['noel', 'tet'];

    public const MODES = ['off', 'auto', 'noel', 'tet'];

    public const NOTICE_MAX = 160;

    /**
     * Kiểm tra JSON admin gửi lên. Trả câu lỗi tiếng Việt, hoặc null nếu hợp lệ.
     */
    public static function loi(mixed $value): ?string
    {
        if (! is_string($value)) {
            return 'Cấu hình giao diện mùa lễ phải là chuỗi JSON';
        }

        $data = json_decode($value, true);
        if (! is_array($data)) {
            return 'Cấu hình giao diện mùa lễ không phải JSON hợp lệ';
        }

        if (! in_array($data['mode'] ?? null, self::MODES, true)) {
            return 'Chế độ phải là một trong: '.implode(', ', self::MODES);
        }

        foreach (self::THEMES as $theme) {
            $t = $data[$theme] ?? [];
            if (! is_array($t)) {
                return "Phần \"$theme\" phải là object";
            }

            $tu = self::ngay($t['from'] ?? null);
            $den = self::ngay($t['to'] ?? null);
            if ($tu === false || $den === false) {
                return "Ngày của \"$theme\" phải có dạng YYYY-MM-DD";
            }
            if ($tu && $den && $tu->gt($den)) {
                return "Ngày bắt đầu của \"$theme\" đang sau ngày kết thúc";
            }
            // Tự động theo lịch mà thiếu ngày thì theme đó không bao giờ bật — admin tưởng đã bật
            if ($data['mode'] === 'auto' && ((bool) $tu !== (bool) $den)) {
                return "Nhập đủ cả ngày bắt đầu và ngày kết thúc cho \"$theme\" (hoặc để trống cả hai)";
            }

            $cat = $t['category_id'] ?? null;
            if ($cat !== null && $cat !== '' && (! is_numeric($cat) || ! Category::query()->whereKey((int) $cat)->exists())) {
                return "Danh mục nổi bật của \"$theme\" không tồn tại";
            }

            foreach (['notice_vi', 'notice_en'] as $k) {
                $s = $t[$k] ?? '';
                if (! is_string($s) || mb_strlen($s) > self::NOTICE_MAX) {
                    return 'Câu thông báo tối đa '.self::NOTICE_MAX.' ký tự';
                }
            }
        }

        return null;
    }

    /** Giá trị mặc định (migration tạo sẵn): TẮT, ngày điền sẵn mùa lễ gần nhất để admin chỉ việc bật. */
    public static function macDinh(): array
    {
        $rong = ['category_id' => null, 'notice_vi' => '', 'notice_en' => ''];

        return [
            'mode' => 'off',
            'noel' => ['from' => '2026-12-01', 'to' => '2026-12-26'] + $rong,
            // Tết Đinh Mùi: mùng 1 = 06/02/2027; bật từ ~3 tuần trước tới hết mùng 7
            'tet' => ['from' => '2027-01-15', 'to' => '2027-02-12'] + $rong,
        ];
    }

    /** null = trống, false = sai định dạng */
    private static function ngay(mixed $v): Carbon|false|null
    {
        if ($v === null || $v === '') {
            return null;
        }
        if (! is_string($v) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $v)) {
            return false;
        }
        $d = Carbon::createFromFormat('!Y-m-d', $v);

        return $d && $d->format('Y-m-d') === $v ? $d : false;
    }
}
