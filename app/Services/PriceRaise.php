<?php

namespace App\Services;

use Core\Models\Setting;

/**
 * Tăng giá theo bậc và/hoặc theo %, BẬT/TẮT được ở admin (Cài đặt website) mà
 * không sửa giá trong DB. Cả hai cùng bật thì CỘNG DỒN, mỗi phần tính trên giá gốc:
 * giá bán = giá gốc + bậc + giá gốc × % (làm tròn 1.000₫). Bậc:
 *
 *   giá gốc ≤ 300.000₫              +50.000₫
 *   > 300.000₫ – 600.000₫           +100.000₫
 *   > 600.000₫ – 1.000.000₫         +150.000₫
 *   > 1.000.000₫                    +200.000₫
 *   < 1.000₫ (giá tạm chưa nhập)    +0
 *
 * `products.price` luôn là GIÁ GỐC admin nhập. Khi bật (settings
 * `price_raise_active` = '1'), mọi chỗ khách thấy hoặc trả tiền dùng apply():
 * JSON sản phẩm (`price` = giá bán, `base_price` = giá gốc — Product::toArray),
 * lọc/sắp xếp theo giá ở GET /products (sqlExpr), Checkout, Promo/Check, đơn
 * admin tạo/sửa. Thiếu dòng setting = TẮT. Settings: `price_raise_active` (bậc),
 * `price_raise_percent_active` + `price_raise_percent` (%, 0–300).
 *
 * Bậc phải khớp fe/utils/tangGia.js (website dời khoảng giá "mẫu nổi bật" theo).
 */
class PriceRaise
{
    public const SETTING_TYPE = 'price_raise_active';

    /** [giá gốc tối đa của bậc (tính cả mốc), số tiền cộng]; null = không giới hạn. */
    public const BAC = [
        [300_000, 50_000],
        [600_000, 100_000],
        [1_000_000, 150_000],
        [null, 200_000],
    ];

    public const GIA_TAM = 1_000;

    /** Công tắc tăng giá theo % (cộng dồn với bậc nếu cả hai cùng bật). */
    public const PERCENT_ACTIVE_TYPE = 'price_raise_percent_active';

    public const PERCENT_TYPE = 'price_raise_percent';

    public const MAX_PERCENT = 300;

    /** @var array{bac: bool, phanTram: int}|null */
    private static ?array $cfg = null;

    /** Công tắc tăng theo bậc đang bật? */
    public static function active(): bool
    {
        return self::cfg()['bac'];
    }

    /** % đang áp (0 = tắt công tắc % hoặc chưa nhập). */
    public static function percent(): int
    {
        return self::cfg()['phanTram'];
    }

    /** Gọi khi admin vừa đổi công tắc trong cùng request (và trong test). */
    public static function forget(): void
    {
        self::$cfg = null;
    }

    private static function cfg(): array
    {
        if (self::$cfg !== null) {
            return self::$cfg;
        }

        $v = Setting::query()
            ->whereIn('type', [self::SETTING_TYPE, self::PERCENT_ACTIVE_TYPE, self::PERCENT_TYPE])
            ->pluck('value', 'type');

        $phanTram = is_numeric($v[self::PERCENT_TYPE] ?? null)
            ? max(0, min(self::MAX_PERCENT, (int) $v[self::PERCENT_TYPE]))
            : 0;

        return self::$cfg = [
            'bac' => (string) ($v[self::SETTING_TYPE] ?? '') === '1',
            'phanTram' => (string) ($v[self::PERCENT_ACTIVE_TYPE] ?? '') === '1' ? $phanTram : 0,
        ];
    }

    public static function congThem(int $gia): int
    {
        if ($gia < self::GIA_TAM) {
            return 0;
        }

        foreach (self::BAC as [$toiDa, $cong]) {
            if ($toiDa === null || $gia <= $toiDa) {
                return $cong;
            }
        }

        return 0;
    }

    /**
     * Phần cộng theo %: tính trên GIÁ GỐC, làm tròn tới 1.000₫. Công thức phải
     * khớp sqlExpr() và fe/utils/tangGia.js.
     */
    public static function phanTramThem(int $gia, int $phanTram): int
    {
        if ($gia < self::GIA_TAM || $phanTram <= 0) {
            return 0;
        }

        return (int) round($gia * $phanTram / 100000) * 1000;
    }

    /** Giá gốc → giá bán: + bậc (nếu bật) + % (nếu bật), cả hai tính trên giá gốc. */
    public static function apply(int|float|string|null $gia): int
    {
        $gia = (int) $gia;

        return $gia
            + (self::active() ? self::congThem($gia) : 0)
            + self::phanTramThem($gia, self::percent());
    }

    /**
     * Ngược của apply(): giá gốc NHỎ NHẤT (bội số 1.000₫) để khách trả ít nhất
     * $giaBan. Dùng khi áp giá đề xuất — giá đề xuất là giá khách trả, còn DB lưu
     * giá gốc. Bậc tạo khoảng hở (gốc 300.000 → 350.000 nhưng 301.000 → 401.000)
     * nên có giá bán không đạt đúng được; khi đó lấy mức gần nhất KHÔNG thấp hơn.
     * apply() không giảm khi giá gốc tăng nên tìm nhị phân được.
     */
    public static function baseFor(int $giaBan): int
    {
        if ($giaBan <= 0) {
            return 0;
        }
        if (! self::active() && self::percent() <= 0) {
            return $giaBan;
        }

        $lo = 0;
        $hi = intdiv($giaBan + 999, 1000);   // đơn vị nghìn đồng; apply(x) >= x nên hi luôn đạt
        while ($lo < $hi) {
            $mid = intdiv($lo + $hi, 2);
            if (self::apply($mid * 1000) >= $giaBan) {
                $hi = $mid;
            } else {
                $lo = $mid + 1;
            }
        }

        return $lo * 1000;
    }

    /** Biểu thức SQL giá bán của cột giá gốc — để lọc/sắp xếp khớp số khách thấy. */
    public static function sqlExpr(string $column = 'products.price'): string
    {
        $parts = [$column];

        if (self::active()) {
            $case = "CASE WHEN {$column} < ".self::GIA_TAM.' THEN 0';
            foreach (self::BAC as [$toiDa, $cong]) {
                $case .= $toiDa === null ? " ELSE {$cong}" : " WHEN {$column} <= {$toiDa} THEN {$cong}";
            }
            $parts[] = $case.' END';
        }

        if (($p = self::percent()) > 0) {
            $parts[] = "CASE WHEN {$column} < ".self::GIA_TAM." THEN 0 ELSE ROUND({$column} * {$p} / 100000) * 1000 END";
        }

        return count($parts) === 1 ? $column : '('.implode(' + ', $parts).')';
    }
}
