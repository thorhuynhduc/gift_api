<?php

namespace App\Services;

use Core\Models\Setting;
use InvalidArgumentException;

/**
 * Tham số giá đề xuất đang dùng = config/pricing.php, đè bởi số admin sửa ở màn
 * Giá đề xuất: BẬC CÔNG THỢ (settings `flag_pricing_labor_tiers`, JSON
 * [[mức dưới, công], ...]) và CÔNG THỨC A–F (`flag_pricing_formula`, JSON hệ số
 * nhân / túi + thiệp / phí nền tảng % / markup %). Tiền tố `flag_` để GET /settings công khai không trả
 * ra. Thiếu dòng hoặc JSON hỏng → dùng bậc trong config.
 *
 * Cột `settings.value` là varchar(255) → giới hạn MAX_TIERS bậc.
 */
class PricingConfig
{
    public const LABOR_TIERS_TYPE = 'flag_pricing_labor_tiers';

    /** Thông số công thức A–F admin sửa: hệ số nhân, túi + thiệp, phí nền tảng %, markup %. */
    public const FORMULA_TYPE = 'flag_pricing_formula';

    public const FORMULA_KEYS = ['multipliers', 'bag_card_cost', 'platform_percent', 'markup_percent', 'complex_wrap_cost'];

    /** Trần phí nền tảng E (%, cộng trên chi phí) */
    public const MAX_PLATFORM_PERCENT = 100;

    /** Trần markup F mỗi bậc (%, cộng trên chi phí) — 300% = giá gấp 4 lần chi phí */
    public const MAX_MARKUP_PERCENT = 300;

    public const MAX_MULTIPLIER = 500;

    /** Markup (F) theo bậc tổng chi phí A–D: [[chi phí từ, markup %], ...] — thay cho markup_percent một số. */
    public const MARKUP_TIERS_TYPE = 'flag_pricing_markup_tiers';

    public const MAX_TIERS = 8;

    public const MAX_AMOUNT = 100_000_000;

    /** config('pricing') với bậc công thợ admin đã lưu (nếu có). */
    public static function get(): array
    {
        $cfg = config('pricing');
        $luu = Setting::query()->where('type', self::LABOR_TIERS_TYPE)->value('value');

        if ($luu !== null) {
            try {
                $cfg['labor_tiers'] = self::normalizeTiers(json_decode((string) $luu, true));
            } catch (InvalidArgumentException) {
                // Dòng hỏng thì thôi, dùng bậc mặc định — không để cả màn giá đề xuất chết
            }
        }

        $formula = Setting::query()->where('type', self::FORMULA_TYPE)->value('value');
        if ($formula !== null) {
            try {
                $cfg = array_replace($cfg, self::normalizeFormula(json_decode((string) $formula, true), $cfg));
            } catch (InvalidArgumentException) {
                // JSON hỏng → giữ số mặc định trong config
            }
        }

        // Chưa lưu bậc markup → một bậc từ 0₫ bằng markup_percent (số cũ, mặc định 20%)
        $cfg['markup_tiers'] = [[0, (int) $cfg['markup_percent']]];
        $markup = Setting::query()->where('type', self::MARKUP_TIERS_TYPE)->value('value');
        if ($markup !== null) {
            try {
                $cfg['markup_tiers'] = self::normalizeMarkupTiers(json_decode((string) $markup, true));
            } catch (InvalidArgumentException) {
                // Dòng hỏng → giữ bậc mặc định
            }
        }

        return $cfg;
    }

    /** Lưu thông số công thức (đã kiểm tra). Trả cấu hình đầy đủ sau khi lưu. */
    public static function setFormula(array $input): array
    {
        $f = self::normalizeFormula($input, self::get());
        Setting::updateOrCreate(
            ['type' => self::FORMULA_TYPE],
            ['label' => 'Công thức giá đề xuất (A–F)', 'value' => json_encode($f)]
        );

        return self::get();
    }

    /**
     * Kiểm tra + chuẩn hoá thông số công thức; khoá nào không gửi thì giữ số trong $base.
     * Ném InvalidArgumentException nếu sai.
     */
    public static function normalizeFormula(mixed $in, array $base): array
    {
        if (! is_array($in)) {
            throw new InvalidArgumentException('Thông số công thức không hợp lệ.');
        }
        $soNguyen = function ($v, int $max, string $ten): int {
            if (! is_numeric($v) || (int) $v != $v || $v < 0 || $v > $max) {
                throw new InvalidArgumentException("$ten phải là số nguyên từ 0 đến ".number_format($max, 0, ',', '.').'.');
            }

            return (int) $v;
        };

        $nhan = $base['multipliers'];
        foreach (['a' => 'A (hoa)', 'b' => 'B (công thợ)', 'c' => 'C (phụ kiện)', 'd' => 'D (túi + thiệp)'] as $k => $ten) {
            if (isset($in['multipliers'][$k])) {
                $nhan[$k] = $soNguyen($in['multipliers'][$k], self::MAX_MULTIPLIER, "Hệ số nhân $ten (%)");
            }
        }

        $out = [
            'multipliers' => $nhan,
            'bag_card_cost' => array_key_exists('bag_card_cost', $in) ? $soNguyen($in['bag_card_cost'], self::MAX_AMOUNT, 'Túi + thiệp') : (int) $base['bag_card_cost'],
            'platform_percent' => array_key_exists('platform_percent', $in) ? $soNguyen($in['platform_percent'], self::MAX_PLATFORM_PERCENT, 'Phí nền tảng (%)') : (int) $base['platform_percent'],
            'complex_wrap_cost' => array_key_exists('complex_wrap_cost', $in) ? $soNguyen($in['complex_wrap_cost'], self::MAX_AMOUNT, 'Phí gói phức tạp') : (int) ($base['complex_wrap_cost'] ?? 0),
            'markup_percent' => array_key_exists('markup_percent', $in) ? $soNguyen($in['markup_percent'], self::MAX_MARKUP_PERCENT, 'Markup (%)') : (int) $base['markup_percent'],
        ];

        return $out;
    }

    /** Lưu bậc markup (đã chuẩn hoá). Trả bậc đã lưu. */
    public static function setMarkupTiers(array $tiers): array
    {
        $tiers = self::normalizeMarkupTiers($tiers);
        Setting::updateOrCreate(
            ['type' => self::MARKUP_TIERS_TYPE],
            ['label' => 'Bậc markup (giá đề xuất)', 'value' => json_encode($tiers)]
        );

        return $tiers;
    }

    /**
     * Bậc markup: mỗi bậc [chi phí từ (đồng), markup % cộng trên chi phí]. Cùng luật với
     * bậc công thợ (bắt buộc có bậc từ 0, không trùng mốc, sắp giảm dần); markup ≤ MAX_MARKUP_PERCENT.
     *
     * @param  mixed  $tiers  [[from, percent], ...] hoặc [{from, percent}, ...]
     * @return array<int, array{0: int, 1: int}>
     */
    public static function normalizeMarkupTiers(mixed $tiers): array
    {
        if (! is_array($tiers)) {
            throw new InvalidArgumentException('Cần từ 1 đến '.self::MAX_TIERS.' bậc markup.');
        }
        // Dùng chung kiểm tra số nguyên / mốc 0 / không trùng của bậc công thợ
        $out = self::normalizeTiers(array_map(
            fn ($t) => is_array($t) ? [$t['from'] ?? $t[0] ?? null, $t['percent'] ?? $t[1] ?? null] : $t,
            $tiers
        ), true);
        foreach ($out as [$tu, $pct]) {
            if ($pct > self::MAX_MARKUP_PERCENT) {
                throw new InvalidArgumentException('Markup tối đa '.self::MAX_MARKUP_PERCENT.'% (bậc từ '.number_format($tu, 0, ',', '.').'₫ đang là '.$pct.'%).');
            }
        }

        return $out;
    }

    /** Lưu bậc công thợ (đã chuẩn hoá). Trả bậc đã lưu. */
    public static function setLaborTiers(array $tiers): array
    {
        $tiers = self::normalizeTiers($tiers);
        Setting::updateOrCreate(
            ['type' => self::LABOR_TIERS_TYPE],
            ['label' => 'Bậc công thợ (giá đề xuất)', 'value' => json_encode($tiers)]
        );

        return $tiers;
    }

    /**
     * Kiểm tra + chuẩn hoá bậc: mỗi bậc [mức dưới, công] là số nguyên không âm,
     * mức dưới không trùng, phải có bậc từ 0 (không thì giá hoa thấp không rơi
     * vào bậc nào), sắp mức dưới giảm dần. Ném InvalidArgumentException nếu sai.
     *
     * @param  mixed  $tiers  [[from, labor], ...] hoặc [{from, labor}, ...]
     * @return array<int, array{0: int, 1: int}>
     */
    public static function normalizeTiers(mixed $tiers, bool $markup = false): array
    {
        if (! is_array($tiers) || $tiers === [] || count($tiers) > self::MAX_TIERS) {
            throw new InvalidArgumentException('Cần từ 1 đến '.self::MAX_TIERS.($markup ? ' bậc markup.' : ' bậc công thợ.'));
        }

        $out = [];
        foreach ($tiers as $t) {
            $tu = is_array($t) ? ($t['from'] ?? $t[0] ?? null) : null;
            $cong = is_array($t) ? ($t['labor'] ?? $t[1] ?? null) : null;
            foreach ([$tu, $cong] as $v) {
                if (! is_numeric($v) || (int) $v != $v || $v < 0 || $v > self::MAX_AMOUNT) {
                    throw new InvalidArgumentException($markup
                        ? 'Mức chi phí và markup % phải là số nguyên không âm.'
                        : 'Mức giá hoa và tiền công phải là số nguyên từ 0 đến 100.000.000.');
                }
            }
            if (isset($out[(int) $tu])) {
                throw new InvalidArgumentException('Hai bậc trùng mức '.($markup ? 'chi phí ' : 'giá hoa ').number_format((int) $tu, 0, ',', '.').'.');
            }
            $out[(int) $tu] = [(int) $tu, (int) $cong];
        }

        if (! isset($out[0])) {
            throw new InvalidArgumentException('Phải có một bậc bắt đầu từ 0₫.');
        }

        krsort($out);

        return array_values($out);
    }
}
