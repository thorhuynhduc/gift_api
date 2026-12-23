<?php

namespace Tests\Unit;

use App\Services\SuggestedPrice;
use PHPUnit\Framework\TestCase;

/**
 * Hàm thuần App\Services\SuggestedPrice — không cần DB. Cấu hình đọc thẳng từ
 * config/pricing.php để test chạy đúng con số đang dùng thật.
 */
class SuggestedPriceTest extends TestCase
{
    private array $cfg;

    protected function setUp(): void
    {
        $this->cfg = require __DIR__.'/../../config/pricing.php';
    }

    private function hoa(int $gia, int $sl = 1, bool $deDap = false, string $kind = SuggestedPrice::KIND_FLOWER): array
    {
        return ['name' => 'NL '.$gia, 'price' => $gia, 'quantity' => $sl, 'kind' => $kind, 'is_fragile' => $deDap];
    }

    public function test_vi_du_1_hoa_thuong_243k_ra_500k(): void
    {
        // (243.000 × 1,10 + 100.000 + 30.000) × 1,25 = 496.625 → 500.000
        $r = SuggestedPrice::calculate([$this->hoa(81_000, 3)], $this->cfg);

        $this->assertSame(SuggestedPrice::STATUS_OK, $r['status']);
        $this->assertSame(243_000, $r['flower_cost']);
        $this->assertSame(267_300, $r['flower_cost_wastage']);
        $this->assertSame(100_000, $r['labor']);
        $this->assertSame(500_000, $r['suggested_price']);
    }

    public function test_vi_du_2_hoa_de_dap_1tr2_ra_2tr14(): void
    {
        // (1.200.000 × 1,15 + 300.000 + 30.000) × 1,25 = 2.137.500 → 2.140.000
        $r = SuggestedPrice::calculate([$this->hoa(60_000, 20, true)], $this->cfg);

        $this->assertSame(1_380_000, $r['flower_cost_wastage']);
        $this->assertSame(300_000, $r['labor']);
        $this->assertSame(2_140_000, $r['suggested_price']);
    }

    /** Mốc công thợ xét trên giá hoa ĐÃ hao hụt, "từ X" tính cả mốc. */
    public function test_moc_cong_tho(): void
    {
        $t = $this->cfg['labor_tiers'];
        $this->assertSame(100_000, SuggestedPrice::labor(299_999, $t));
        $this->assertSame(150_000, SuggestedPrice::labor(300_000, $t));
        $this->assertSame(150_000, SuggestedPrice::labor(499_999, $t));
        $this->assertSame(200_000, SuggestedPrice::labor(500_000, $t));
        $this->assertSame(200_000, SuggestedPrice::labor(699_999, $t));
        $this->assertSame(250_000, SuggestedPrice::labor(700_000, $t));
        $this->assertSame(250_000, SuggestedPrice::labor(999_999, $t));
        $this->assertSame(300_000, SuggestedPrice::labor(1_000_000, $t));
    }

    /**
     * Giá hoa (chưa hao hụt) đúng 300k / 500k / 700k / 1tr, hoa thường ×1,10:
     * hao hụt đẩy qua mốc trên → công thợ bậc trên.
     */
    public function test_gia_hoa_dung_cac_moc(): void
    {
        $cases = [
            // giá hoa => [hao hụt, công thợ, đề xuất]
            300_000 => [330_000, 150_000, 640_000],    // (330k+150k+30k)×1,25 = 637.500
            500_000 => [550_000, 200_000, 980_000],    // (550k+200k+30k)×1,25 = 975.000
            700_000 => [770_000, 250_000, 1_320_000],  // (770k+250k+30k)×1,25 = 1.312.500
            1_000_000 => [1_100_000, 300_000, 1_790_000], // (1,1tr+300k+30k)×1,25 = 1.787.500
        ];
        foreach ($cases as $gia => [$hh, $cong, $deXuat]) {
            $r = SuggestedPrice::calculate([$this->hoa($gia)], $this->cfg);
            $this->assertSame($hh, $r['flower_cost_wastage'], "hao hụt @ $gia");
            $this->assertSame($cong, $r['labor'], "công thợ @ $gia");
            $this->assertSame($deXuat, $r['suggested_price'], "đề xuất @ $gia");
        }
    }

    /** Giá hoa ĐÃ hao hụt chạm đúng mốc (đặt hao hụt 1,00 để dựng số tròn). */
    public function test_gia_hoa_hao_hut_dung_moc(): void
    {
        $cfg = ['wastage_percent' => 100] + $this->cfg;
        $cases = [300_000 => 150_000, 500_000 => 200_000, 700_000 => 250_000, 1_000_000 => 300_000];
        foreach ($cases as $gia => $cong) {
            $r = SuggestedPrice::calculate([$this->hoa($gia)], $cfg);
            $this->assertSame($cong, $r['labor'], "công thợ @ $gia");
            $this->assertSame((int) (ceil(($gia + $cong + 30_000) * 1.25 / 10_000) * 10_000), $r['suggested_price']);
        }
    }

    public function test_phu_kien_cong_thang_khong_hao_hut_va_khong_tinh_bac_cong(): void
    {
        // Hoa 200k ×1,10 = 220k (<300k → công 100k); giỏ 250k không hao hụt, không đẩy bậc công
        $r = SuggestedPrice::calculate([
            $this->hoa(20_000, 10),
            $this->hoa(250_000, 1, false, SuggestedPrice::KIND_ACCESSORY),
        ], $this->cfg);

        $this->assertSame(200_000, $r['flower_cost']);
        $this->assertSame(250_000, $r['accessory_cost']);
        $this->assertSame(100_000, $r['labor']);
        // (220k + 250k + 100k + 30k) × 1,25 = 750.000
        $this->assertSame(750_000, $r['suggested_price']);
    }

    public function test_la_tinh_hao_hut_nhu_hoa(): void
    {
        $r = SuggestedPrice::calculate([$this->hoa(3_000, 10, false, SuggestedPrice::KIND_LEAF)], $this->cfg);
        $this->assertSame(33_000, $r['flower_cost_wastage']);
    }

    public function test_hao_hut_le_khong_bi_lam_tron_som(): void
    {
        // 15.001 × 1,15 = 17.251,15 — giữ phần lẻ tới bước cuối
        $r = SuggestedPrice::calculate([$this->hoa(15_001, 1, true)], $this->cfg);
        $this->assertSame(17_252, $r['flower_cost_wastage']); // hiển thị làm tròn lên
        // (17.251,15 + 100k + 30k) × 1,25 = 184.063,9 → 190.000
        $this->assertSame(190_000, $r['suggested_price']);
    }

    public function test_thieu_gia_tra_ten_nguyen_lieu(): void
    {
        $r = SuggestedPrice::calculate([
            $this->hoa(20_000, 5),
            ['name' => 'Hoa Hồng Đỏ', 'price' => 0, 'quantity' => 10],
            ['name' => 'Nguyên liệu #9 (đã xoá)', 'price' => null, 'quantity' => 1],
        ], $this->cfg);

        $this->assertSame(SuggestedPrice::STATUS_MISSING_PRICE, $r['status']);
        $this->assertSame(['Hoa Hồng Đỏ', 'Nguyên liệu #9 (đã xoá)'], $r['missing']);
        $this->assertArrayNotHasKey('suggested_price', $r);
    }

    public function test_chua_co_cong_thuc(): void
    {
        $this->assertSame(['status' => SuggestedPrice::STATUS_NO_RECIPE], SuggestedPrice::calculate([], $this->cfg));
    }

    /** Hao hụt riêng từng loài thắng mặc định; null = mặc định theo dễ dập. */
    public function test_hao_hut_rieng_tung_loai(): void
    {
        $hoa = $this->hoa(100_000, 2) + ['wastage_percent' => 25];
        // A = 200.000 × 1,25 = 250.000; B = 100.000; D = 30.000 → 380.000 × 1,25 = 475.000 → 480.000
        $r = SuggestedPrice::calculate([$hoa], $this->cfg);
        $this->assertSame(250_000, $r['flower_cost_wastage']);
        $this->assertSame(480_000, $r['suggested_price']);

        // 0% (hoa lụa) vẫn là số đặt riêng, không rơi về mặc định
        $this->assertSame(0, SuggestedPrice::wastageOf(['wastage_percent' => 0, 'is_fragile' => true], $this->cfg));
        $this->assertSame(15, SuggestedPrice::wastageOf(['wastage_percent' => null, 'is_fragile' => true], $this->cfg));
        $this->assertSame(10, SuggestedPrice::wastageOf(['is_fragile' => false], $this->cfg));
    }

    /** Phụ kiện theo danh mục cộng vào C, trừ khi công thức đã có vỏ đựng. */
    public function test_phu_kien_theo_danh_muc_va_vo_dung(): void
    {
        $hoa = $this->hoa(81_000, 3);
        $r = SuggestedPrice::calculate([$hoa], $this->cfg, ['category_accessory' => 50_000]);
        // (267.300 + 100.000 + 50.000 + 30.000) × 1,25 = 559.125 → 560.000
        $this->assertSame(50_000, $r['category_accessory']);
        $this->assertSame(560_000, $r['suggested_price']);

        $gio = ['name' => 'Giỏ Mây', 'price' => 60_000, 'quantity' => 1, 'kind' => SuggestedPrice::KIND_ACCESSORY, 'is_container' => true];
        $r = SuggestedPrice::calculate([$hoa, $gio], $this->cfg, ['category_accessory' => 50_000]);
        $this->assertSame(0, $r['category_accessory']);
        $this->assertSame(60_000, $r['accessory_cost']);

        // Phụ kiện KHÔNG phải vỏ đựng (gấu bông) thì vẫn tự cộng
        $gau = ['price' => 50_000, 'kind' => SuggestedPrice::KIND_ACCESSORY, 'is_container' => false] + $gio;
        $r = SuggestedPrice::calculate([$hoa, $gau], $this->cfg, ['category_accessory' => 50_000]);
        $this->assertSame(100_000, $r['accessory_cost']);
    }

    /** E + F cộng thêm trên chi phí; hệ số nhân từng khoản. */
    public function test_phi_nen_tang_markup_va_he_so_nhan(): void
    {
        $cfg = ['platform_percent' => 10, 'markup_percent' => 30, 'multipliers' => ['a' => 100, 'b' => 150, 'c' => 100, 'd' => 100]] + $this->cfg;
        $r = SuggestedPrice::calculate([$this->hoa(100_000, 2) + ['wastage_percent' => 10]], $cfg);
        // A 220.000 + B 100.000×1,5 + D 30.000 = 400.000 × (1 + 10% + 30%) = 560.000
        $this->assertSame(400_000, $r['cost_total']);
        $this->assertSame(560_000, $r['suggested_price']);
        $this->assertSame(40_000, $r['platform_fee']);
        $this->assertSame(120_000, $r['markup']);

        // Markup lớn hơn 100% vẫn hợp lệ: 400.000 × (1 + 10% + 150%) = 1.040.000
        $r = SuggestedPrice::calculate([$this->hoa(100_000, 2) + ['wastage_percent' => 10]], ['markup_tiers' => [[0, 150]]] + $cfg);
        $this->assertSame(1_040_000, $r['suggested_price']);
    }

    /** Markup theo bậc tổng chi phí A–D; "từ X" tính cả mốc. */
    public function test_markup_theo_bac_chi_phi(): void
    {
        $bac = [[0, 30], [500_000, 25], [1_000_000, 20]];
        $this->assertSame(30, SuggestedPrice::markup(499_999, $bac));
        $this->assertSame(25, SuggestedPrice::markup(500_000, $bac));
        $this->assertSame(20, SuggestedPrice::markup(1_000_000, $bac));

        $cfg = ['markup_tiers' => $bac] + $this->cfg;
        // A 220.000 + B 100.000 + D 30.000 = 350.000 → bậc 30% → 350.000 × 1,3 = 455.000 → 460.000
        $r = SuggestedPrice::calculate([$this->hoa(100_000, 2) + ['wastage_percent' => 10]], $cfg);
        $this->assertSame(30, $r['markup_percent']);
        $this->assertSame(460_000, $r['suggested_price']);
    }

    /** Một bậc từ 0₫ cho đúng kết quả như markup_percent một số. */
    public function test_mot_bac_markup_bang_so_cu(): void
    {
        $hoa = [$this->hoa(81_000, 3)];
        $cu = SuggestedPrice::calculate($hoa, $this->cfg);
        $moi = SuggestedPrice::calculate($hoa, ['markup_tiers' => [[0, 25]]] + $this->cfg);
        $this->assertSame($cu['suggested_price'], $moi['suggested_price']);
    }

    public function test_goi_phuc_tap_cong_phi_vao_phu_kien(): void
    {
        // Ví dụ 1 + 50.000 gói phức tạp: (267.300 + 100.000 + 30.000 + 50.000) × 1,25 = 559.125 → 560.000
        $hoa = [$this->hoa(81_000, 3)];
        $thuong = SuggestedPrice::calculate($hoa, $this->cfg, ['complex_wrap' => false]);
        $phucTap = SuggestedPrice::calculate($hoa, $this->cfg, ['complex_wrap' => true]);

        $this->assertSame(0, $thuong['complex_wrap_cost']);
        $this->assertSame(500_000, $thuong['suggested_price']);
        $this->assertSame(50_000, $phucTap['complex_wrap_cost']);
        $this->assertSame(50_000, $phucTap['accessory_cost']);
        $this->assertSame(560_000, $phucTap['suggested_price']);
    }

    public function test_goi_phuc_tap_chiu_he_so_nhan_phu_kien_va_phi_0_thi_khong_doi_gia(): void
    {
        $hoa = [$this->hoa(81_000, 3)];
        $nhan = ['multipliers' => ['c' => 200] + $this->cfg['multipliers']] + $this->cfg;
        $r = SuggestedPrice::calculate($hoa, $nhan, ['complex_wrap' => true]);
        // (267.300 + 100.000 + 50.000×2 + 30.000) × 1,25 = 621.625 → 630.000
        $this->assertSame(630_000, $r['suggested_price']);

        $khong = SuggestedPrice::calculate($hoa, ['complex_wrap_cost' => 0] + $this->cfg, ['complex_wrap' => true]);
        $this->assertSame(500_000, $khong['suggested_price']);
    }
}
