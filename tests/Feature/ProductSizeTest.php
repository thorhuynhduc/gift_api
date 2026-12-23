<?php

namespace Tests\Feature;

use App\Services\PriceRaise;
use App\Services\ProductSizes;
use Core\Exceptions\BusinessException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class ProductSizeTest extends TestCase
{
    use DatabaseTransactions;

    private function sizes(): array
    {
        return [
            ['key' => 's', 'name' => 'S', 'dimension' => 'cao 60cm', 'note' => 'chậu bố', 'extra_price' => 0],
            ['key' => 'm', 'name' => 'M', 'dimension' => 'cao 90cm', 'note' => null, 'extra_price' => 300000],
        ];
    }

    public function test_line_khong_size_giu_nguyen_gia_cu(): void
    {
        $p = $this->makeProduct(['price' => 450000]);

        $line = ProductSizes::line($p, null);

        $this->assertSame(PriceRaise::apply(450000), $line['unit_price']);
        $this->assertNull($line['size']);
        $this->assertSame($p->name, $line['label']);
    }

    public function test_line_co_size_cong_phu_thu_roi_moi_tang_gia(): void
    {
        $p = $this->makeProduct(['price' => 450000, 'sizes' => $this->sizes()]);

        $line = ProductSizes::line($p, 'm');

        $this->assertSame(PriceRaise::apply(750000), $line['unit_price']);
        $this->assertSame(['key' => 'm', 'name' => 'M', 'dimension' => 'cao 90cm', 'extra_price' => 300000], $line['size']);
        $this->assertSame($p->name.' – Size M', $line['label']);
    }

    public function test_line_co_size_ma_khong_chon_bao_loi(): void
    {
        $p = $this->makeProduct(['price' => 450000, 'sizes' => $this->sizes()]);

        $this->expectException(BusinessException::class);
        ProductSizes::line($p, null);
    }

    public function test_line_size_da_xoa_bao_loi(): void
    {
        $p = $this->makeProduct(['price' => 450000, 'sizes' => $this->sizes()]);

        $this->expectException(BusinessException::class);
        ProductSizes::line($p, 'xl');
    }

    public function test_admin_luu_bang_size_va_doc_ra_gia_tung_size(): void
    {
        $p = $this->makeProduct(['price' => 450000]);

        $this->actingAsAdmin();
        $this->putJson("/api/v1/products/{$p->id}", ['sizes' => $this->sizes()])->assertOk();

        $res = $this->getJson("/api/v1/products/{$p->id}")->assertOk();
        $res->assertJsonPath('data.sizes.1.name', 'M');
        $res->assertJsonPath('data.sizes.1.extra_price', 300000);
        $res->assertJsonPath('data.sizes.1.price', PriceRaise::apply(750000));
        $res->assertJsonPath('data.sizes.0.price', PriceRaise::apply(450000));
    }

    public function test_gui_bang_size_rong_thi_xoa_size(): void
    {
        $p = $this->makeProduct(['price' => 450000, 'sizes' => $this->sizes()]);

        $this->actingAsAdmin();
        $this->putJson("/api/v1/products/{$p->id}", ['sizes' => []])->assertOk();

        $this->assertNull($p->fresh()->sizes);
    }

    public function test_khong_gui_sizes_thi_giu_nguyen(): void
    {
        $p = $this->makeProduct(['price' => 450000, 'sizes' => $this->sizes()]);

        $this->actingAsAdmin();
        $this->putJson("/api/v1/products/{$p->id}", ['name' => 'Cây thông đổi tên'])->assertOk();

        $this->assertCount(2, $p->fresh()->sizes);
    }

    public function test_bien_tap_sua_size_khong_doi_duoc_phu_thu(): void
    {
        $p = $this->makeProduct(['price' => 450000, 'sizes' => $this->sizes()]);

        $this->actingAsEditor();
        $sizes = $this->sizes();
        $sizes[1]['extra_price'] = 0;
        $sizes[1]['dimension'] = 'cao 1m';
        $this->putJson("/api/v1/products/{$p->id}", ['sizes' => $sizes])->assertOk();

        $m = $p->fresh()->sizes[1];
        $this->assertSame('cao 1m', $m['dimension']);
        $this->assertSame(300000, $m['extra_price']);
    }

    public function test_admin_tao_san_pham_kem_size(): void
    {
        $this->actingAsAdmin();
        $res = $this->postJson('/api/v1/products', [
            'name' => 'Cây Tùng Test Size',
            'price' => 400000,
            'sizes' => [['name' => 'S', 'extra_price' => 0], ['name' => 'L', 'extra_price' => 500000]],
        ])->assertOk();

        $id = $res->json('data.id');
        $this->assertCount(2, \Core\Models\Product::find($id)->sizes);
    }
}
