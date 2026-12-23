<?php

namespace Tests\Feature;

use App\Services\ProductSuggestedPrices;
use Core\Models\ProductIngredient;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class ProductComplexWrapTest extends TestCase
{
    use DatabaseTransactions;

    public function test_admin_bat_goi_phuc_tap_va_gia_de_xuat_cong_phi(): void
    {
        $ing = $this->makeIngredient(['price' => 81000, 'kind' => 'hoa']);
        $p = $this->makeProduct();
        ProductIngredient::create(['product_id' => $p->id, 'ingredient_id' => $ing->id, 'quantity' => 3]);

        $truoc = ProductSuggestedPrices::forProducts([$p->id])[$p->id];
        $this->assertFalse($truoc['complex_wrap']);

        $this->actingAsAdmin();
        $this->putJson("/api/v1/products/{$p->id}", ['complex_wrap' => true])->assertOk();
        $this->assertDatabaseHas('products', ['id' => $p->id, 'complex_wrap' => 1]);

        $sau = ProductSuggestedPrices::forProducts([$p->id])[$p->id];
        $this->assertTrue($sau['complex_wrap']);
        $this->assertSame(50_000, $sau['complex_wrap_cost']);
        $this->assertGreaterThan($truoc['suggested_price'], $sau['suggested_price']);
    }

    public function test_bien_tap_khong_doi_duoc_goi_phuc_tap(): void
    {
        $p = $this->makeProduct();

        $this->actingAsEditor();
        $this->putJson("/api/v1/products/{$p->id}", ['complex_wrap' => true])->assertOk();

        $this->assertDatabaseHas('products', ['id' => $p->id, 'complex_wrap' => 0]);
    }

    public function test_admin_dat_phi_goi_phuc_tap_o_cong_thuc(): void
    {
        $this->actingAsAdmin();
        $this->putJson('/api/v1/price-suggestions/formula', ['complex_wrap_cost' => 80000])->assertOk();

        $this->getJson('/api/v1/price-suggestions')->assertOk()->assertJsonPath('data.config.complex_wrap_cost', 80000);
    }
}
