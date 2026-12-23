<?php

namespace App\Services;

/**
 * Giá bán ĐỀ XUẤT của một bó hoa từ công thức (`product_ingredients`) và giá
 * nguyên liệu hiện tại. Chỉ để admin tham khảo — không bao giờ tự ghi vào
 * `products.price`; áp dụng là việc của PriceSuggestion/Apply, có log.
 *
 * calculate() là hàm THUẦN: nhận dòng công thức + cấu hình, không đụng DB/config,
 * để test được (tests/Unit/SuggestedPriceTest.php). Tham số ở config/pricing.php.
 *
 * Công thức (mỗi khoản A–D nhân thêm hệ số % admin đặt, mặc định 100%):
 *   A = Σ giá hoa/lá × SL × (100% + hao hụt riêng từng loài, chưa đặt thì mặc định)
 *   B = công thợ theo bậc của A
 *   C = phụ kiện trong công thức + phụ kiện tự cộng theo danh mục (giấy gói / giỏ / kệ…)
 *       + phí gói phức tạp (`complex_wrap_cost`, chỉ mẫu bật `complex_wrap`)
 *       — công thức đã có vỏ đựng (`is_container`) thì không tự cộng
 *   D = túi + thiệp
 *   giá = (A + B + C + D) × (100% + E + F), E = phí nền tảng %, F = markup % — đều CỘNG THÊM trên chi phí
 *   F lấy theo BẬC của tổng chi phí A–D (sau hệ số nhân), như công thợ lấy theo bậc của A
 *
 * Mọi phép tính chạy bằng số nguyên: tiền hoa đã nhân hao hụt được giữ ở đơn vị
 * "đồng × 100" (hao hụt viết theo %), tới bước cuối mới chia và làm tròn LÊN.
 */
class SuggestedPrice
{
    public const STATUS_OK = 'ok';

    public const STATUS_MISSING_PRICE = 'missing_price';

    public const STATUS_NO_RECIPE = 'no_recipe';

    public const KIND_FLOWER = 'hoa';

    public const KIND_LEAF = 'la';

    public const KIND_ACCESSORY = 'phu_kien';

    public const KINDS = [self::KIND_FLOWER, self::KIND_LEAF, self::KIND_ACCESSORY];

    /**
     * @param  array<int, array{name: string, price: int|null, quantity: int, kind?: string|null, is_fragile?: bool|int|null}>  $lines
     *                                                                                                                                  Mỗi dòng công thức. `price` null = nguyên liệu không còn (đã xoá) hoặc chưa có giá.
     * @param  array  $cfg  Cấu hình dạng config/pricing.php (đã gộp số admin lưu — PricingConfig::get())
     * @param  array{category_accessory?: int, complex_wrap?: bool}  $product  Phụ kiện tự cộng theo danh mục + cờ gói phức tạp của mẫu
     */
    public static function calculate(array $lines, array $cfg, array $product = []): array
    {
        if ($lines === []) {
            return ['status' => self::STATUS_NO_RECIPE];
        }

        $thieuGia = [];
        foreach ($lines as $l) {
            if (($l['price'] ?? null) === null || (int) $l['price'] <= 0) {
                $thieuGia[] = $l['name'];
            }
        }
        if ($thieuGia) {
            return ['status' => self::STATUS_MISSING_PRICE, 'missing' => array_values(array_unique($thieuGia))];
        }

        $giaHoa = 0;       // Σ giá × SL của hoa + lá (chưa hao hụt)
        $giaHoaHH100 = 0;  // A: Σ giá × SL × (100 + hao hụt%) — đơn vị đồng × 100
        $phuKien = 0;      // Phụ kiện trong công thức (gấu, vali…), không hao hụt
        $coVo = false;     // Công thức đã có vỏ đựng (giỏ/vali/hộp/kệ) → không tự cộng phụ kiện theo danh mục

        foreach ($lines as $l) {
            $tien = (int) $l['price'] * max(0, (int) $l['quantity']);

            if (($l['kind'] ?? null) === self::KIND_ACCESSORY) {
                $phuKien += $tien;
                $coVo = $coVo || ! empty($l['is_container']);

                continue;
            }

            $giaHoa += $tien;
            $giaHoaHH100 += $tien * (100 + self::wastageOf($l, $cfg));
        }

        $congTho = self::laborFor100($giaHoaHH100, $cfg['labor_tiers']);              // B
        $phuKienDanhMuc = $coVo ? 0 : max(0, (int) ($product['category_accessory'] ?? 0));
        $goiPhucTap = ! empty($product['complex_wrap']) ? max(0, (int) ($cfg['complex_wrap_cost'] ?? 0)) : 0;
        $phuKienTong = $phuKien + $phuKienDanhMuc + $goiPhucTap;                                     // C
        $tuiThiep = (int) $cfg['bag_card_cost'];                                       // D

        // Hệ số nhân từng khoản (%, 100 = giữ nguyên)
        $k = $cfg['multipliers'];
        $tong10000 = $giaHoaHH100 * (int) $k['a']
            + ($congTho * (int) $k['b'] + $phuKienTong * (int) $k['c'] + $tuiThiep * (int) $k['d']) * 100;   // đồng × 10.000

        // F theo bậc tổng chi phí A–D (sau hệ số nhân); chưa có bậc thì dùng markup_percent
        $markup = self::markupFor10000($tong10000, $cfg['markup_tiers'] ?? [[0, (int) $cfg['markup_percent']]]);

        // E + F CỘNG THÊM trên chi phí: giá = chi phí × (100% + E + F), làm tròn LÊN bội số round_to
        $heSo = 100 + max(0, (int) $cfg['platform_percent']) + max(0, $markup);
        $boi = 10_000 * 100 * (int) $cfg['round_to'];
        $deXuat = intdiv($tong10000 * $heSo + $boi - 1, $boi) * (int) $cfg['round_to'];

        return [
            'status' => self::STATUS_OK,
            'flower_cost' => $giaHoa,
            // Làm tròn lên tới đồng chỉ để HIỂN THỊ; giá đề xuất tính từ số chính xác
            'flower_cost_wastage' => intdiv($giaHoaHH100 + 99, 100),                   // A
            'labor' => $congTho,                                                       // B
            'accessory_cost' => $phuKienTong,                                          // C
            'recipe_accessory' => $phuKien,
            'category_accessory' => $phuKienDanhMuc,
            'complex_wrap_cost' => $goiPhucTap,
            'material' => $tuiThiep,                                                   // D
            'cost_total' => intdiv($tong10000 + 9_999, 10_000),                        // A..D sau hệ số nhân
            // E, F tính trên chi phí A–D (trước làm tròn), làm tròn tới đồng chỉ để hiển thị
            'platform_fee' => intdiv($tong10000 * (int) $cfg['platform_percent'] + 999_999, 1_000_000),   // E
            'markup_percent' => $markup,
            'markup' => intdiv($tong10000 * $markup + 999_999, 1_000_000),                               // F
            'suggested_price' => $deXuat,
        ];
    }

    /**
     * Hao hụt (%) của một dòng hoa/lá: số admin đặt riêng cho loài (`ingredients.wastage_percent`),
     * chưa đặt thì theo mặc định — hoa dễ dập dùng mức dễ dập.
     */
    public static function wastageOf(array $l, array $cfg): int
    {
        if (isset($l['wastage_percent']) && $l['wastage_percent'] !== null && $l['wastage_percent'] !== '') {
            return max(0, (int) $l['wastage_percent']);
        }

        return ! empty($l['is_fragile']) ? (int) $cfg['fragile_wastage_percent'] - 100 : (int) $cfg['wastage_percent'] - 100;
    }

    /** Markup (%) theo tổng chi phí A–D (đồng). */
    public static function markup(int $chiPhi, array $tiers): int
    {
        return self::markupFor10000($chiPhi * 10_000, $tiers);
    }

    /** Như markup() nhưng nhận đồng × 10.000 — so mốc chính xác. "Từ X" tính cả mốc X. */
    private static function markupFor10000(int $chiPhi10000, array $tiers): int
    {
        usort($tiers, fn ($a, $b) => $b[0] <=> $a[0]);
        foreach ($tiers as [$tu, $pct]) {
            if ($chiPhi10000 >= $tu * 10_000) {
                return (int) $pct;
            }
        }

        return (int) end($tiers)[1];
    }

    /** Công thợ theo giá hoa hao hụt (đồng). */
    public static function labor(int $giaHoaHaoHut, array $tiers): int
    {
        return self::laborFor100($giaHoaHaoHut * 100, $tiers);
    }

    /** Như labor() nhưng nhận số đồng × 100 — so mốc chính xác, không làm tròn trước. */
    private static function laborFor100(int $giaHoaHH100, array $tiers): int
    {
        // Bậc xét từ mức dưới cao nhất xuống, "từ X trở lên" tính cả mốc X
        usort($tiers, fn ($a, $b) => $b[0] <=> $a[0]);
        foreach ($tiers as [$tu, $cong]) {
            if ($giaHoaHH100 >= $tu * 100) {
                return (int) $cong;
            }
        }

        return (int) end($tiers)[1];
    }
}
