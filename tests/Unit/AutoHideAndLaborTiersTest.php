<?php

namespace Tests\Unit;

use App\Services\PricingConfig;
use App\Services\RecipePriceSync;
use App\Services\SuggestedPrice;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

/**
 * RecipePriceSync::visibilityFor() (tự ẩn/hiện theo hết hàng + thiếu giá) và
 * PricingConfig::normalizeTiers() (bậc công thợ admin nhập) — đều không cần DB.
 */
class AutoHideAndLaborTiersTest extends TestCase
{
    private function dong(array $ghiDe = []): array
    {
        return $ghiDe + [
            'is_sellable' => 1,
            'hidden_reason' => null,
            'status' => SuggestedPrice::STATUS_OK,
            'out_of_stock' => [],
        ];
    }

    public function test_dang_ban_co_hoa_het_hang_thi_an(): void
    {
        $this->assertSame(
            ['is_sellable' => 0, 'hidden_reason' => 'out_of_stock'],
            RecipePriceSync::visibilityFor($this->dong(['out_of_stock' => ['Tulip']]), false)
        );
    }

    public function test_tu_an_vi_het_hang_co_hang_lai_thi_bat(): void
    {
        $r = $this->dong(['is_sellable' => 0, 'hidden_reason' => 'out_of_stock']);
        $this->assertSame(['is_sellable' => 1, 'hidden_reason' => null], RecipePriceSync::visibilityFor($r, false));
    }

    public function test_admin_tu_tat_ban_thi_khong_tu_bat(): void
    {
        $r = $this->dong(['is_sellable' => 0, 'hidden_reason' => null]);
        $this->assertNull(RecipePriceSync::visibilityFor($r, true));
    }

    public function test_dang_ban_du_hang_du_gia_giu_nguyen(): void
    {
        $this->assertNull(RecipePriceSync::visibilityFor($this->dong(), true));
    }

    public function test_thieu_gia_chi_an_khi_bat_cong_tac(): void
    {
        $r = $this->dong(['status' => SuggestedPrice::STATUS_MISSING_PRICE]);
        $this->assertNull(RecipePriceSync::visibilityFor($r, false));
        $this->assertSame(['is_sellable' => 0, 'hidden_reason' => 'missing_price'], RecipePriceSync::visibilityFor($r, true));
    }

    public function test_het_hang_va_thieu_gia_co_hang_lai_van_an_vi_thieu_gia(): void
    {
        // Tắt công tắc giá: mẫu đang tự ẩn mà vẫn thiếu giá thì không được bật bán
        $r = $this->dong(['is_sellable' => 0, 'hidden_reason' => 'out_of_stock', 'status' => SuggestedPrice::STATUS_MISSING_PRICE]);
        $this->assertSame(['is_sellable' => 0, 'hidden_reason' => 'missing_price'], RecipePriceSync::visibilityFor($r, false));
    }

    public function test_tu_an_thieu_gia_roi_het_hang_doi_ly_do(): void
    {
        $r = $this->dong(['is_sellable' => 0, 'hidden_reason' => 'missing_price', 'status' => SuggestedPrice::STATUS_MISSING_PRICE, 'out_of_stock' => ['Tulip']]);
        $this->assertSame(['is_sellable' => 0, 'hidden_reason' => 'out_of_stock'], RecipePriceSync::visibilityFor($r, false));
    }

    public function test_bac_cong_tho_sap_giam_dan_nhan_ca_hai_dang(): void
    {
        $this->assertSame(
            [[500_000, 200_000], [300_000, 150_000], [0, 100_000]],
            PricingConfig::normalizeTiers([
                ['from' => 0, 'labor' => 100_000],
                [500_000, 200_000],
                ['from' => '300000', 'labor' => '150000'],
            ])
        );
    }

    public function test_bac_cong_tho_thieu_bac_0_bi_tu_choi(): void
    {
        $this->expectException(InvalidArgumentException::class);
        PricingConfig::normalizeTiers([[300_000, 150_000]]);
    }

    public function test_bac_cong_tho_trung_muc_bi_tu_choi(): void
    {
        $this->expectException(InvalidArgumentException::class);
        PricingConfig::normalizeTiers([[0, 100_000], [0, 150_000]]);
    }

    public function test_bac_cong_tho_so_am_hoac_le_bi_tu_choi(): void
    {
        foreach ([[[0, -1]], [[0, 1.5]], [[0, 'abc']], []] as $sai) {
            try {
                PricingConfig::normalizeTiers($sai);
                $this->fail('Phải từ chối '.json_encode($sai));
            } catch (InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
    }
}
