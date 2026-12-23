<?php

namespace Core\Helpers;

/**
 * Số điện thoại khách: nhận cả số Việt Nam (0905…) lẫn số quốc tế (+852…).
 *
 * Request gọi `normalize()` trong `prepareForValidation` rồi kiểm bằng `REGEX`,
 * nên DB lưu dạng gọn: chỉ chữ số, số quốc tế giữ dấu "+" ở đầu (shop bấm gọi /
 * WhatsApp được ngay). So khớp mã giảm giá theo SĐT vẫn dùng
 * PromoService::normalizePhone (chỉ chữ số).
 * Website (fe/pages/thanh-toan, len-don) và admin kiểm cùng quy tắc — sửa thì sửa cả ba.
 */
class PhoneHelper
{
    /** "+" + 8–15 chữ số (chuẩn E.164), hoặc 9–15 chữ số không dấu "+" (số trong nước). */
    public const REGEX = '/^(\+[0-9]{8,15}|[0-9]{9,15})$/';

    public static function normalize(?string $phone): string
    {
        // Bỏ khoảng trắng, chấm, gạch, ngoặc người dùng hay gõ khi chép số
        $s = preg_replace('/[\s.\-()\x{00A0}]/u', '', (string) $phone);

        // Tiền tố quốc tế "00" (gọi từ châu Âu/châu Á) tương đương "+"
        if (str_starts_with($s, '00') && strlen($s) > 10) {
            $s = '+'.substr($s, 2);
        }

        return $s;
    }
}
