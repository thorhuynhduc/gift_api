<?php

namespace App\Services;

use Core\Models\Setting;

/**
 * Quyết định khách vãng lai có được thấy sản phẩm CHƯA BẬT BÁN hay không.
 *
 * Cờ nằm ở bảng `settings`, dòng `type = flag_show_unsellable`, admin bật/tắt
 * ngay trên màn Sản phẩm.
 *
 * Thiếu dòng cờ thì mặc định CHO HIỆN. Chọn hướng dễ dãi là có chủ ý: nếu mặc
 * định ẩn, chỉ cần ai đó lỡ xoá dòng cờ là toàn bộ sản phẩm biến mất khỏi
 * website — shop mất hàng bán mà không biết vì sao. Hiện nhầm vài sản phẩm
 * chưa chỉnh xong thì nhẹ hơn nhiều.
 */
class ProductVisibilityService
{
    public const FLAG_TYPE = 'flag_show_unsellable';

    /** Có hiện sản phẩm chưa bật bán cho khách không. */
    public static function showUnsellable(): bool
    {
        $value = Setting::query()->where('type', self::FLAG_TYPE)->value('value');

        return $value === null || (string) $value === '1';
    }

    /** Ngược lại: có phải lọc bớt sản phẩm chưa bật bán không. */
    public static function mustFilter(): bool
    {
        return ! self::showUnsellable();
    }
}
