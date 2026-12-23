<?php

namespace Core\Helpers;

use Carbon\Carbon;

class DateHelper
{
    /**
     * Input datetime (vd: form "Giờ giao") luôn là giờ địa phương Việt Nam (không kèm timezone),
     * trong khi server/DB chạy UTC (APP_TIMEZONE=UTC). Parse đúng theo giờ VN rồi quy đổi
     * sang timezone của app trước khi lưu — tránh lệch giờ khi hiển thị lại.
     */
    public static function parseVnInput(?string $value): ?Carbon
    {
        if (empty($value)) {
            return null;
        }

        return Carbon::parse($value, 'Asia/Ho_Chi_Minh')->setTimezone(config('app.timezone', 'UTC'));
    }

    /**
     * Đường ngược lại: đổi giá trị đọc từ DB (UTC) sang giờ VN để hiển thị.
     *
     * Dùng cho mọi chỗ backend tự sinh chữ cho người đọc (tin Telegram gửi thợ,
     * email…). Client thì tự ghim `Asia/Ho_Chi_Minh` khi format. Không có hàm này
     * thì rất dễ in thẳng giờ UTC và lệch đúng 7 tiếng — đã gây bug ở cả 3 repo.
     */
    public static function toVn(Carbon|string|null $value): ?Carbon
    {
        if (empty($value)) {
            return null;
        }

        return ($value instanceof Carbon ? $value->copy() : Carbon::parse($value))
            ->setTimezone('Asia/Ho_Chi_Minh');
    }
}
