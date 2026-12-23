<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Phân quyền vai trò (App\Http\Middleware\RoleGuard + App\Services\RolePermissions).
 * Biên tập sản phẩm: sửa thông tin/ảnh/công thức mẫu, tạo mẫu, duyệt công thức AI,
 * thêm/sửa tên-ảnh-loại loài hoa; không thấy và không đổi được giá, không bật/tắt bán,
 * không xoá; mọi màn khác bị chặn ở server.
 */
class RolePermissionTest extends TestCase
{
    use DatabaseTransactions;

    private function coKhoaGia(array $data): bool
    {
        foreach ($data as $k => $v) {
            if (is_string($k) && preg_match('/price/i', $k)) {
                return true;
            }
            if (is_array($v) && $this->coKhoaGia($v)) {
                return true;
            }
        }

        return false;
    }

    public function test_bien_tap_bi_chan_cac_man_khac(): void
    {
        $this->actingAsEditor();
        $sp = $this->makeProduct();
        $ing = $this->makeIngredient();

        foreach ([
            ['get', '/api/v1/orders'], ['get', '/api/v1/users'], ['post', '/api/v1/user'],
            ['get', '/api/v1/price-suggestions'], ['put', '/api/v1/price-suggestions/formula'],
            ['delete', "/api/v1/products/{$sp->id}"], ['delete', "/api/v1/ingredients/{$ing->id}"],
            ['get', '/api/v1/transactions'], ['get', '/api/v1/reports/counts'], ['post', '/api/v1/categories'],
            ['put', '/api/v1/payment-settings'], ['get', '/api/v1/telegram-settings'],
        ] as [$m, $url]) {
            $res = $this->{$m.'Json'}($url, []);
            $this->assertSame(403, $res->status(), "$m $url");
        }
        $this->assertNotNull(DB::table('products')->where('id', $sp->id)->whereNull('deleted_at')->first());

        $this->getJson('/api/v1/user/info')->assertOk();
    }

    public function test_bien_tap_sua_san_pham_khong_doi_duoc_gia_va_ban(): void
    {
        $this->actingAsEditor();
        $sp = $this->makeProduct(['price' => 500_000]);
        DB::table('products')->where('id', $sp->id)->update(['is_sellable' => 1, 'price_auto' => 0]);

        $this->putJson("/api/v1/products/{$sp->id}", [
            'name' => 'Tên mới biên tập', 'price' => 1_000, 'price_auto' => 1, 'is_sellable' => 0, 'featured_order' => 1,
        ])->assertOk();

        $sau = DB::table('products')->where('id', $sp->id)->first();
        $this->assertSame('Tên mới biên tập', $sau->name);
        $this->assertSame(500_000, (int) $sau->price);
        $this->assertSame(0, (int) $sau->price_auto);
        $this->assertSame(1, (int) $sau->is_sellable);
        $this->assertNull($sau->featured_order);
    }

    public function test_bien_tap_tao_san_pham_gia_0_chua_ban(): void
    {
        $this->actingAsEditor();
        $id = $this->postJson('/api/v1/products', ['name' => 'Mẫu biên tập tạo', 'price' => 900_000, 'is_sellable' => 1])
            ->assertOk()->json('data.id');
        $sp = DB::table('products')->where('id', $id)->first();
        $this->assertSame(0, (int) $sp->price);
        $this->assertSame(0, (int) $sp->is_sellable);
    }

    public function test_bien_tap_khong_thay_gia(): void
    {
        $this->actingAsEditor();
        $sp = $this->makeProduct(['price' => 500_000]);
        $ing = $this->makeIngredient(['price' => 30_000]);
        DB::table('product_ingredients')->insert(['product_id' => $sp->id, 'ingredient_id' => $ing->id, 'quantity' => 3]);

        foreach (['/api/v1/products', "/api/v1/products/{$sp->id}", '/api/v1/ingredients', "/api/v1/ingredients/{$ing->id}"] as $url) {
            $res = $this->getJson($url)->assertOk();
            $this->assertFalse($this->coKhoaGia($res->json()), "$url còn khoá giá");
        }
        // Vẫn thấy công thức (tên + số lượng) để sửa
        $this->assertNotEmpty($this->getJson("/api/v1/products/{$sp->id}")->json('data'));
    }

    public function test_khach_khong_thay_gia_loai_hoa_nhung_van_thay_gia_mau(): void
    {
        $this->makeIngredient(['price' => 30_000]);
        $this->makeProduct(['price' => 500_000]);

        $this->assertFalse($this->coKhoaGia($this->getJson('/api/v1/ingredients')->assertOk()->json()));
        $this->assertTrue($this->coKhoaGia($this->getJson('/api/v1/products')->assertOk()->json()));
    }

    public function test_admin_van_thay_va_sua_duoc_gia(): void
    {
        $this->actingAsAdmin();
        $ing = $this->makeIngredient(['price' => 30_000]);
        $this->assertSame(30_000, (int) collect($this->getJson('/api/v1/ingredients')->json('data'))->firstWhere('id', $ing->id)['price']);
        $this->putJson("/api/v1/ingredients/{$ing->id}", ['price' => 45_000])->assertOk();
        $this->assertSame(45_000, (int) DB::table('ingredients')->where('id', $ing->id)->value('price'));
        $this->getJson('/api/v1/orders')->assertOk();
    }

    public function test_bien_tap_them_va_sua_loai_hoa_khong_doi_gia_ton_kho(): void
    {
        $this->actingAsEditor();
        $id = $this->postJson('/api/v1/ingredients', ['name' => 'Loài biên tập thêm', 'price' => 99_000, 'kind' => 'hoa', 'wastage_percent' => 50])
            ->assertOk()->json('data.id');
        $moi = DB::table('ingredients')->where('id', $id)->first();
        $this->assertSame(0, (int) $moi->price);
        $this->assertNull($moi->wastage_percent);

        $ing = $this->makeIngredient(['price' => 30_000]);
        $this->putJson("/api/v1/ingredients/{$ing->id}", ['name' => 'Tên sửa', 'kind' => 'la', 'price' => 1, 'in_stock' => 0, 'wastage_percent' => 90])->assertOk();
        $sau = DB::table('ingredients')->where('id', $ing->id)->first();
        $this->assertSame('Tên sửa', $sau->name);
        $this->assertSame('la', $sau->kind);
        $this->assertSame(30_000, (int) $sau->price);
        $this->assertSame(1, (int) $sau->in_stock);
        $this->assertNull($sau->wastage_percent);
    }

    public function test_duyet_cong_thuc_ai_khong_bi_chan(): void
    {
        $this->actingAsEditor();
        $sp = $this->makeProduct();
        // Mẫu chưa có đề xuất AI → lỗi nghiệp vụ, nhưng KHÔNG phải 403
        $this->assertNotSame(403, $this->postJson("/api/v1/products/{$sp->id}/ai-recipe", ['action' => 'apply'])->status());
    }

    public function test_vai_tro_rong_hoac_la_bi_chan(): void
    {
        foreach ([null, 'user', 'quan_tri_vien'] as $role) {
            $this->actingAsRole($role);
            $this->getJson('/api/v1/orders')->assertForbidden();
            $this->putJson('/api/v1/products/1', ['name' => 'x'])->assertForbidden();
        }
    }

    public function test_tao_user_chi_nhan_vai_tro_hop_le(): void
    {
        $this->actingAsAdmin();
        $this->postJson('/api/v1/user', ['name' => 'X', 'email' => 'x'.uniqid().'@ex.com', 'password' => 'secret123', 'role' => 'sieu_quyen'])->assertStatus(422);
        $this->postJson('/api/v1/user', ['name' => 'Biên tập', 'email' => 'bt'.uniqid().'@ex.com', 'password' => 'secret123', 'role' => 'bien_tap'])->assertOk();
    }

    public function test_workshop_doanh_thu_chi_admin(): void
    {
        $this->actingAsEditor();
        $data = $this->getJson('/api/v1/workshops?all=1')->assertOk()->json();
        $this->assertStringNotContainsString('revenue', json_encode($data));
    }
}
