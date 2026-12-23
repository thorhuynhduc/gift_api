<?php

namespace Tests\Unit;

use App\Services\IngredientClassifier;
use App\Services\PriceRaise;
use PHPUnit\Framework\TestCase;

/**
 * PriceRaise::baseFor() (giá gốc cần ghi để khách trả đúng giá đề xuất) và
 * IngredientClassifier — đều không cần DB.
 */
class PriceRaiseBaseForTest extends TestCase
{
    private function datCongTac(bool $bac, int $phanTram): void
    {
        $p = new \ReflectionProperty(PriceRaise::class, 'cfg');
        $p->setValue(null, ['bac' => $bac, 'phanTram' => $phanTram]);
    }

    protected function tearDown(): void
    {
        PriceRaise::forget();
    }

    public function test_tat_tang_gia_ghi_dung_gia_de_xuat(): void
    {
        $this->datCongTac(false, 0);
        $this->assertSame(500_000, PriceRaise::baseFor(500_000));
    }

    public function test_bat_bac_tru_nguoc_dung_bac(): void
    {
        $this->datCongTac(true, 0);
        $this->assertSame(400_000, PriceRaise::baseFor(500_000));   // 400k +100k
        $this->assertSame(1_940_000, PriceRaise::baseFor(2_140_000)); // +200k
        $this->assertSame(250_000, PriceRaise::baseFor(300_000));   // +50k
        $this->assertSame(300_000, PriceRaise::baseFor(350_000));   // mốc 300k vẫn +50k
    }

    public function test_khoang_ho_cua_bac_lay_muc_khong_thap_hon(): void
    {
        $this->datCongTac(true, 0);
        // 300.000 → 350.000, 301.000 → 401.000: 380.000 không đạt đúng được
        $goc = PriceRaise::baseFor(380_000);
        $this->assertSame(301_000, $goc);
        $this->assertGreaterThanOrEqual(380_000, PriceRaise::apply($goc));
    }

    public function test_bac_cong_phan_tram(): void
    {
        $this->datCongTac(true, 10);
        foreach ([500_000, 640_000, 1_320_000, 2_140_000] as $deXuat) {
            $goc = PriceRaise::baseFor($deXuat);
            $this->assertGreaterThanOrEqual($deXuat, PriceRaise::apply($goc));
            $this->assertLessThan($deXuat, PriceRaise::apply($goc - 1000), "gốc nhỏ nhất @ $deXuat");
        }
    }

    public function test_doan_loai_nguyen_lieu(): void
    {
        $cfg = require __DIR__.'/../../config/pricing.php';
        $g = fn ($ten) => IngredientClassifier::guess($ten, $cfg);

        $this->assertSame(['kind' => 'phu_kien', 'is_fragile' => false], $g('Giỏ Mây'));
        $this->assertSame('phu_kien', $g('Gấu Bông Tốt Nghiệp ( Lớn 40cm )')['kind']);
        $this->assertSame('phu_kien', $g('Vali mica lớn')['kind']);
        $this->assertSame('phu_kien', $g('Thỏ Bông Trắng')['kind']);
        $this->assertSame(['kind' => 'la', 'is_fragile' => false], $g('Lá Monstera'));
        $this->assertSame(['kind' => 'hoa', 'is_fragile' => true], $g('Hoa Tulip'));
        $this->assertTrue($g('Hoa Lan Hồ Điệp')['is_fragile']);
        $this->assertTrue($g('Cẩm Tú Cầu Xanh')['is_fragile']);
        $this->assertTrue($g('Hoa Ly Kép Hồng')['is_fragile']);
        $this->assertTrue($g('Calla Lily')['is_fragile']);
        $this->assertTrue($g('Peony sarah')['is_fragile']);
        $this->assertTrue($g('Hoa Mẫu Đơn ( Peony )')['is_fragile']);
        // Cúc mẫu đơn không phải peony; cẩm tú cầu lụa không dập
        $this->assertFalse($g('Hoa Cúc Mẫu Đơn')['is_fragile']);
        $this->assertFalse($g('Hoa Cẩm Tú Cầu (Lụa)')['is_fragile']);
        $this->assertSame(['kind' => 'hoa', 'is_fragile' => false], $g('Hoa Hồng Ecu'));
    }
}
