<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Bộ lọc + sắp xếp ở GET /ingredients (màn Loài hoa của admin). */
class IngredientFilterTest extends TestCase
{
    use DatabaseTransactions;

    private array $id = [];

    protected function setUp(): void
    {
        parent::setUp();
        DB::table('product_ingredients')->delete();
        DB::table('ingredients')->delete();

        $this->id['hong'] = $this->makeIngredient(['name' => 'Hồng Lọc', 'price' => 8_000, 'kind' => 'hoa', 'wastage_percent' => 15])->id;
        $this->id['tulip'] = $this->makeIngredient(['name' => 'Tulip Lọc', 'price' => 47_000, 'kind' => 'hoa', 'is_fragile' => true])->id;
        $this->id['moi'] = $this->makeIngredient(['name' => 'Hoa Mới Lọc', 'price' => 0, 'kind' => 'hoa'])->id;
        $this->id['la'] = $this->makeIngredient(['name' => 'Lá Lọc', 'price' => 5_000, 'kind' => 'la'])->id;
        $this->id['gio'] = $this->makeIngredient(['name' => 'Giỏ Lọc', 'price' => 50_000, 'kind' => 'phu_kien', 'is_container' => true])->id;
        DB::table('ingredients')->where('id', $this->id['tulip'])->update(['in_stock' => 0]);
        DB::table('ingredient_images')->insert(['ingredient_id' => $this->id['hong'], 'uuid' => 'anh-test-hong', 'key' => 'k', 'created_at' => now()]);

        $sp1 = $this->makeProduct();
        $sp2 = $this->makeProduct();
        $xoa = $this->makeProduct();
        DB::table('products')->where('id', $xoa->id)->update(['deleted_at' => now()]);
        foreach ([[$sp1, 'hong'], [$sp2, 'hong'], [$sp1, 'la'], [$xoa, 'gio']] as [$sp, $k]) {
            DB::table('product_ingredients')->insert(['product_id' => $sp->id, 'ingredient_id' => $this->id[$k], 'quantity' => 1]);
        }
    }

    private function ten(array $query): array
    {
        return collect($this->getJson('/api/v1/ingredients?'.http_build_query($query))->assertOk()->json('data'))
            ->pluck('name')->sort()->values()->all();
    }

    public function test_tung_bo_loc(): void
    {
        $this->assertSame(['Hoa Mới Lọc', 'Hồng Lọc', 'Tulip Lọc'], $this->ten(['kind' => 'hoa']));
        $this->assertSame(['Giỏ Lọc'], $this->ten(['kind' => 'phu_kien']));
        $this->assertSame(['Tulip Lọc'], $this->ten(['in_stock' => '0']));
        $this->assertSame(['Hoa Mới Lọc'], $this->ten(['has_price' => '0']));
        $this->assertCount(4, $this->ten(['has_price' => '1']));
        $this->assertSame(['Tulip Lọc'], $this->ten(['is_fragile' => '1']));
        $this->assertSame(['Giỏ Lọc'], $this->ten(['is_container' => '1']));
        $this->assertSame(['Hồng Lọc'], $this->ten(['wastage' => 'custom']));
        $this->assertSame(['Hồng Lọc'], $this->ten(['has_image' => '1']));
        $this->assertSame(['Giỏ Lọc', 'Hoa Mới Lọc', 'Lá Lọc', 'Tulip Lọc'], $this->ten(['has_image' => '0']));
        // Mẫu đã xoá không tính là "đang dùng"
        $this->assertSame(['Hồng Lọc', 'Lá Lọc'], $this->ten(['used' => '1']));
        $this->assertSame(['Giỏ Lọc', 'Hoa Mới Lọc', 'Tulip Lọc'], $this->ten(['used' => '0']));
    }

    public function test_ket_hop_va_gia_tri_rong_khong_loc(): void
    {
        $this->assertSame(['Hoa Mới Lọc'], $this->ten(['kind' => 'hoa', 'has_price' => '0', 'in_stock' => '1']));
        // Ô lọc để "tất cả" gửi chuỗi rỗng → không lọc gì
        $this->assertCount(5, $this->ten(['kind' => '', 'in_stock' => '', 'has_price' => '', 'used' => '', 'wastage' => '', 'name' => '']));
        $this->assertCount(5, $this->ten(['kind' => 'khong-hop-le']));
    }

    /** GET /products?ingredient_id= — trang chi tiết loài hoa liệt kê mẫu đang dùng loài đó. */
    public function test_loc_san_pham_theo_loai_hoa(): void
    {
        $ids = fn (array $q) => collect($this->getJson('/api/v1/products?'.http_build_query($q))->assertOk()->json('data'))
            ->pluck('id')->sort()->values()->all();

        $tatCa = $ids([]);
        $hong = $ids(['ingredient_id' => $this->id['hong']]);
        $this->assertCount(2, $hong);
        $this->assertSame([$hong[0]], $ids(['ingredient_id' => $this->id['la']]));
        $this->assertSame([], $ids(['ingredient_id' => $this->id['moi']]));
        // Mẫu đã xoá không hiện
        $this->assertSame([], $ids(['ingredient_id' => $this->id['gio']]));
        // Rỗng = không lọc
        $this->assertSame($tatCa, $ids(['ingredient_id' => '']));

        $sp = collect($this->getJson('/api/v1/products?ingredient_id='.$this->id['hong'])->json('data'))->first();
        $this->assertSame(1, (int) collect($sp['bouquets'])->firstWhere('id', $this->id['hong'])['quantity']);
    }

    public function test_so_mau_dung_va_sap_xep(): void
    {
        $data = collect($this->getJson('/api/v1/ingredients?sort=most_used')->assertOk()->json('data'));
        $this->assertSame('Hồng Lọc', $data[0]['name']);
        $this->assertSame(2, (int) $data[0]['products_count']);
        $this->assertSame(0, (int) $data->firstWhere('name', 'Giỏ Lọc')['products_count']);

        $gia = collect($this->getJson('/api/v1/ingredients?sort=price_desc')->json('data'))->pluck('name')->all();
        $this->assertSame('Giỏ Lọc', $gia[0]);
        $this->assertSame('Hoa Mới Lọc', end($gia));

        // Phân trang vẫn đúng tổng sau khi lọc
        $res = $this->getJson('/api/v1/ingredients?kind=hoa&per_page=2&page=1')->assertOk();
        $this->assertSame(3, $res->json('meta.total'));
        $this->assertCount(2, $res->json('data'));
    }
}
