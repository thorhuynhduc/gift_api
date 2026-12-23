<?php

namespace Tests\Feature;

use App\Services\PricingConfig;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Công thức giá A–F qua API thật (cần MySQL): hao hụt riêng + vỏ đựng ở Loài hoa,
 * công thức / bậc markup / phụ kiện theo danh mục ở Giá đề xuất, và giá mẫu "giá tự động"
 * đổi theo ngay sau mỗi lần lưu.
 *
 * Mẫu chuẩn: 2 bông × 100.000₫, hao hụt 10% → A = 220.000; công thợ bậc mặc định
 * (dưới 300.000) → B = 100.000; D túi + thiệp = 30.000.
 */
class PriceFormulaTest extends TestCase
{
    use DatabaseTransactions;

    private function mauGiaTuDong(array $ingredientAttrs = [], ?int $categoryId = null): array
    {
        $hoa = $this->makeIngredient(['price' => 100_000, 'kind' => 'hoa', 'wastage_percent' => 10] + $ingredientAttrs);
        $sp = $this->makeProduct(['price' => 1_000]);
        DB::table('products')->where('id', $sp->id)->update(['price_auto' => 1]);
        DB::table('product_ingredients')->insert(['product_id' => $sp->id, 'ingredient_id' => $hoa->id, 'quantity' => 2]);
        if ($categoryId) {
            DB::table('category_product')->insert(['product_id' => $sp->id, 'category_id' => $categoryId]);
        }

        return [$sp, $hoa];
    }

    private function dong(int $productId): array
    {
        $items = collect($this->getJson('/api/v1/price-suggestions')->assertOk()->json('data.items'));

        return $items->firstWhere('product_id', $productId);
    }

    private function giaGoc(int $productId): int
    {
        return (int) DB::table('products')->where('id', $productId)->value('price');
    }

    public function test_khach_khong_goi_duoc_api_gia(): void
    {
        $this->getJson('/api/v1/price-suggestions')->assertUnauthorized();
        $this->putJson('/api/v1/price-suggestions/markup-tiers', ['tiers' => [['from' => 0, 'percent' => 20]]])->assertUnauthorized();
        $this->putJson('/api/v1/price-suggestions/formula', ['platform_percent' => 3])->assertUnauthorized();
        $this->putJson('/api/v1/price-suggestions/category-accessories', ['items' => []])->assertUnauthorized();
    }

    public function test_mac_dinh_giu_he_so_125(): void
    {
        $this->actingAsAdmin();
        [$sp] = $this->mauGiaTuDong();
        $r = $this->dong($sp->id);

        // (220.000 + 100.000 + 30.000) × 1,25 = 437.500 → 440.000
        $this->assertSame('ok', $r['status']);
        $this->assertSame(350_000, $r['cost_total']);
        $this->assertSame(25, $r['markup_percent']);
        $this->assertSame(440_000, $r['suggested_price']);
    }

    /** Đúng tình huống admin bị chặn: markup 80% giờ hợp lệ vì là % cộng thêm trên chi phí. */
    public function test_luu_bac_markup_80_phan_tram_va_doi_gia_tu_dong(): void
    {
        $this->actingAsAdmin();
        $this->putJson('/api/v1/price-suggestions/formula', ['platform_percent' => 3])->assertOk();
        [$sp] = $this->mauGiaTuDong();

        $res = $this->putJson('/api/v1/price-suggestions/markup-tiers', ['tiers' => [
            ['from' => 1_000_000, 'percent' => 60],
            ['from' => 300_000, 'percent' => 80],
            ['from' => 0, 'percent' => 100],
        ]])->assertOk();
        $this->assertSame([[1_000_000, 60], [300_000, 80], [0, 100]], $res->json('data.markup_tiers'));
        $this->assertGreaterThanOrEqual(1, $res->json('data.sync.updated'));

        // Đọc lại cấu hình đã lưu
        $this->assertSame([[1_000_000, 60], [300_000, 80], [0, 100]], $this->getJson('/api/v1/price-suggestions')->json('data.config.markup_tiers'));

        // Chi phí 350.000 → bậc 80%: 350.000 × (1 + 3% + 80%) = 640.500 → 650.000
        $r = $this->dong($sp->id);
        $this->assertSame(80, $r['markup_percent']);
        $this->assertSame(650_000, $r['suggested_price']);
        $this->assertSame(10_500, $r['platform_fee']);
        $this->assertSame(280_000, $r['markup']);
        // Mẫu giá tự động đã đổi giá thật (chưa bật tăng giá → giá gốc = giá đề xuất)
        $this->assertSame(650_000, $this->giaGoc($sp->id));
        $this->assertDatabaseHas('product_price_logs', ['product_id' => $sp->id, 'new_price' => 650_000, 'source' => 'auto']);
    }

    public function test_bac_markup_sai_bi_chan_ro_rang(): void
    {
        $this->actingAsAdmin();
        $sai = [
            [[['from' => 100_000, 'percent' => 30]], 'Phải có một bậc bắt đầu từ 0₫.'],
            [[['from' => 0, 'percent' => 350]], 'Markup tối đa 300%'],
            [[['from' => 0, 'percent' => '']], 'Mức chi phí và markup % phải là số nguyên không âm.'],
            [[['from' => 0, 'percent' => 2.5]], 'Mức chi phí và markup % phải là số nguyên không âm.'],
            [[['from' => 0, 'percent' => 20], ['from' => 0, 'percent' => 30]], 'Hai bậc trùng mức chi phí 0.'],
        ];
        foreach ($sai as [$tiers, $loi]) {
            $res = $this->putJson('/api/v1/price-suggestions/markup-tiers', ['tiers' => $tiers])->assertStatus(422);
            // Handler gom lỗi qua các request trong CÙNG tiến trình (chỉ xảy ra khi test) → đọc lỗi mới nhất
            $this->assertStringContainsString($loi, collect($res->json('errors'))->last()['message'], json_encode($tiers));
        }
        $this->assertNull(DB::table('settings')->where('type', PricingConfig::MARKUP_TIERS_TYPE)->value('value'));
    }

    public function test_cong_thuc_he_so_tui_thiep_phi_nen_tang(): void
    {
        $this->actingAsAdmin();
        [$sp] = $this->mauGiaTuDong();

        $res = $this->putJson('/api/v1/price-suggestions/formula', [
            'multipliers' => ['a' => 120, 'b' => 100, 'c' => 100, 'd' => 100],
            'bag_card_cost' => 20_000,
            'platform_percent' => 3,
        ])->assertOk();
        $this->assertSame(120, $res->json('data.config.multipliers.a'));
        $this->assertSame(20_000, $res->json('data.config.bag_card_cost'));

        // A 220.000 × 1,2 = 264.000 + B 100.000 + D 20.000 = 384.000 × (1 + 3% + 25%) = 491.520 → 500.000
        $r = $this->dong($sp->id);
        $this->assertSame(384_000, $r['cost_total']);
        $this->assertSame(500_000, $r['suggested_price']);
        $this->assertSame(500_000, $this->giaGoc($sp->id));

        $this->putJson('/api/v1/price-suggestions/formula', ['platform_percent' => 150])->assertStatus(422);
        $this->putJson('/api/v1/price-suggestions/formula', ['multipliers' => ['a' => -1]])->assertStatus(422);
    }

    public function test_phu_kien_theo_danh_muc_va_vo_dung(): void
    {
        $this->actingAsAdmin();
        $gio = $this->makeCategory(['name' => 'Giỏ test']);
        [$sp] = $this->mauGiaTuDong([], $gio->id);

        $this->putJson('/api/v1/price-suggestions/category-accessories', ['items' => [
            ['category_id' => $gio->id, 'accessory_cost' => 50_000],
        ]])->assertOk();

        // (350.000 + 50.000) × 1,25 = 500.000
        $r = $this->dong($sp->id);
        $this->assertSame(50_000, $r['category_accessory']);
        $this->assertSame(500_000, $r['suggested_price']);
        $this->assertSame(500_000, $this->giaGoc($sp->id));
        $this->assertSame(50_000, collect($this->getJson('/api/v1/price-suggestions')->json('data.categories'))->firstWhere('id', $gio->id)['accessory_cost']);

        // Công thức có sẵn giỏ (vỏ đựng) → không tự cộng giỏ theo danh mục
        $vo = $this->makeIngredient(['name' => 'Giỏ Mây test', 'price' => 60_000, 'kind' => 'phu_kien', 'is_container' => true]);
        DB::table('product_ingredients')->insert(['product_id' => $sp->id, 'ingredient_id' => $vo->id, 'quantity' => 1]);
        $r = $this->dong($sp->id);
        $this->assertSame(0, $r['category_accessory']);
        $this->assertSame(60_000, $r['accessory_cost']);

        // Danh mục công khai không lộ chi phí
        $this->assertArrayNotHasKey('accessory_cost', collect($this->getJson('/api/v1/categories')->json('data'))->firstWhere('id', $gio->id));

        $this->putJson('/api/v1/price-suggestions/category-accessories', ['items' => [
            ['category_id' => 999_999, 'accessory_cost' => 1],
        ]])->assertStatus(422);
    }

    public function test_sua_hao_hut_o_loai_hoa_doi_gia_tu_dong(): void
    {
        $this->actingAsAdmin();
        [$sp, $hoa] = $this->mauGiaTuDong();

        // Hao hụt 25%: A = 250.000 → (250.000 + 100.000 + 30.000) × 1,25 = 475.000 → 480.000
        $this->putJson("/api/v1/ingredients/{$hoa->id}", ['wastage_percent' => 25])->assertOk();
        $this->assertSame(25, $this->getJson("/api/v1/ingredients/{$hoa->id}")->json('data.wastage_percent'));
        $this->assertSame(480_000, $this->giaGoc($sp->id));

        // Xoá ô (null) → về mặc định 10%: 440.000
        $this->putJson("/api/v1/ingredients/{$hoa->id}", ['wastage_percent' => null])->assertOk();
        $this->assertNull(DB::table('ingredients')->where('id', $hoa->id)->value('wastage_percent'));
        $this->assertSame(440_000, $this->giaGoc($sp->id));

        // Chuỗi rỗng (ô trống ở form) cũng là mặc định; số sai bị chặn
        $this->putJson("/api/v1/ingredients/{$hoa->id}", ['wastage_percent' => ''])->assertOk();
        $this->putJson("/api/v1/ingredients/{$hoa->id}", ['wastage_percent' => 250])->assertStatus(422);
        $this->putJson("/api/v1/ingredients/{$hoa->id}", ['wastage_percent' => -5])->assertStatus(422);

        // Gửi field khác (vd còn/hết hàng) KHÔNG làm mất hao hụt đã đặt
        $this->putJson("/api/v1/ingredients/{$hoa->id}", ['wastage_percent' => 15])->assertOk();
        $this->putJson("/api/v1/ingredients/{$hoa->id}", ['in_stock' => 1])->assertOk();
        $this->assertSame(15, (int) DB::table('ingredients')->where('id', $hoa->id)->value('wastage_percent'));
    }

    public function test_tao_loai_hoa_kem_hao_hut_va_vo_dung(): void
    {
        $this->actingAsAdmin();
        $id = $this->postJson('/api/v1/ingredients', ['name' => 'Hoa Test Mới', 'price' => 10_000, 'kind' => 'hoa', 'wastage_percent' => 12])
            ->assertOk()->json('data.id');
        $this->assertSame(12, (int) DB::table('ingredients')->where('id', $id)->value('wastage_percent'));

        $id = $this->postJson('/api/v1/ingredients', ['name' => 'Kệ Test', 'price' => 10_000, 'kind' => 'phu_kien', 'is_container' => true])
            ->assertOk()->json('data.id');
        $this->assertSame(1, (int) DB::table('ingredients')->where('id', $id)->value('is_container'));
        $this->assertNull(DB::table('ingredients')->where('id', $id)->value('wastage_percent'));
    }

    public function test_bac_cong_tho_van_hoat_dong(): void
    {
        $this->actingAsAdmin();
        [$sp] = $this->mauGiaTuDong();
        $this->putJson('/api/v1/price-suggestions/labor-tiers', ['tiers' => [['from' => 0, 'labor' => 50_000]]])->assertOk();

        // (220.000 + 50.000 + 30.000) × 1,25 = 375.000 → 380.000
        $this->assertSame(380_000, $this->giaGoc($sp->id));
    }
}
