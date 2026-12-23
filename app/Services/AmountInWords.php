<?php

namespace App\Services;

/**
 * Đọc số tiền VNĐ thành chữ cho hoá đơn bán hàng.
 *
 * Chỉ tiếng Việt và tiếng Anh — ngôn ngữ khác hoá đơn bỏ dòng "bằng chữ"
 * (xem docs/superpowers/specs/2026-12-05-hoa-don-ban-hang-design.md).
 */
class AmountInWords
{
    private const VI_SO = ['không', 'một', 'hai', 'ba', 'bốn', 'năm', 'sáu', 'bảy', 'tám', 'chín'];

    private const VI_NHOM = ['', 'nghìn', 'triệu', 'tỷ'];

    public static function vi(int $n): string
    {
        if ($n <= 0) {
            return 'Không đồng';
        }

        // Tách thành nhóm 3 chữ số từ phải sang; trên nghìn tỷ thì lặp lại "tỷ"
        $nhom = [];
        while ($n > 0) {
            $nhom[] = $n % 1000;
            $n = intdiv($n, 1000);
        }

        $phan = [];
        $cao = count($nhom) - 1;
        for ($i = $cao; $i >= 0; $i--) {
            if ($nhom[$i] === 0) {
                continue;
            }
            // Nhóm không phải nhóm cao nhất thì đọc đủ "không trăm", "linh"
            $chu = self::viBaSo($nhom[$i], $i !== $cao);
            $ten = $i === 0 ? '' : self::VI_NHOM[($i - 1) % 3 + 1];
            if ($i >= 4) {
                $ten = trim(self::VI_NHOM[($i - 1) % 3 + 1].' '.str_repeat('tỷ ', intdiv($i - 1, 3)));
            }
            $phan[] = trim($chu.' '.$ten);
        }

        return self::hoaChuDau(implode(' ', $phan).' đồng');
    }

    /** Đọc 0–999. `$day` = đọc đủ hàng trăm/linh khi đứng sau nhóm khác. */
    private static function viBaSo(int $n, bool $day): string
    {
        $tram = intdiv($n, 100);
        $chuc = intdiv($n % 100, 10);
        $dv = $n % 10;
        $s = [];

        if ($tram > 0 || $day) {
            $s[] = self::VI_SO[$tram].' trăm';
        }

        if ($chuc === 0) {
            if ($dv > 0 && ($tram > 0 || $day)) {
                $s[] = 'linh';
            }
        } elseif ($chuc === 1) {
            $s[] = 'mười';
        } else {
            $s[] = self::VI_SO[$chuc].' mươi';
        }

        if ($dv > 0) {
            $s[] = match (true) {
                $dv === 1 && $chuc >= 2 => 'mốt',
                $dv === 5 && $chuc >= 1 => 'lăm',
                $dv === 4 && $chuc >= 2 => 'tư',
                default => self::VI_SO[$dv],
            };
        }

        return implode(' ', $s);
    }

    private const EN_SO = ['', 'one', 'two', 'three', 'four', 'five', 'six', 'seven', 'eight', 'nine', 'ten',
        'eleven', 'twelve', 'thirteen', 'fourteen', 'fifteen', 'sixteen', 'seventeen', 'eighteen', 'nineteen'];

    private const EN_CHUC = ['', '', 'twenty', 'thirty', 'forty', 'fifty', 'sixty', 'seventy', 'eighty', 'ninety'];

    private const EN_NHOM = ['', 'thousand', 'million', 'billion', 'trillion'];

    public static function en(int $n): string
    {
        if ($n <= 0) {
            return 'Zero dong';
        }

        $phan = [];
        $i = 0;
        while ($n > 0) {
            $ba = $n % 1000;
            if ($ba > 0) {
                array_unshift($phan, trim(self::enBaSo($ba).' '.self::EN_NHOM[$i]));
            }
            $n = intdiv($n, 1000);
            $i++;
        }

        return ucfirst(implode(' ', $phan).' dong');
    }

    private static function enBaSo(int $n): string
    {
        $s = [];
        if ($n >= 100) {
            $s[] = self::EN_SO[intdiv($n, 100)].' hundred';
            $n %= 100;
        }
        if ($n >= 20) {
            $s[] = self::EN_CHUC[intdiv($n, 10)].($n % 10 ? '-'.self::EN_SO[$n % 10] : '');
        } elseif ($n > 0) {
            $s[] = self::EN_SO[$n];
        }

        return implode(' ', $s);
    }

    private static function hoaChuDau(string $s): string
    {
        return mb_strtoupper(mb_substr($s, 0, 1)).mb_substr($s, 1);
    }
}
