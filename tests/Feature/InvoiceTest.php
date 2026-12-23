<?php

namespace Tests\Feature;

use Core\Models\Invoice;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class InvoiceTest extends TestCase
{
    use DatabaseTransactions;

    /** Tạo đơn admin qua API, trả id đơn. */
    private function taoDon(?array $items = null, array $override = []): int
    {
        $items ??= [['product_id' => $this->makeProduct(['price' => 100000])->id, 'quantity' => 2]];

        return $this->postJson('/api/v1/orders', array_merge([
            'customer_name' => 'Nguyễn Văn A',
            'customer_phone' => '0905234678',
            'delivery_address' => '123 Bạch Đằng, Đà Nẵng',
            'delivery_time' => now()->addDay()->format('Y-m-d H:i:s'),
            'items' => $items,
        ], $override))->assertOk()->json('data.id');
    }

    private function xuat(int $id, string $lang = 'vi')
    {
        return $this->postJson("/api/v1/orders/{$id}/invoice?lang={$lang}");
    }

    public function test_cap_so_bat_dau_tu_352(): void
    {
        $this->actingAsAdmin();
        $id = $this->taoDon();

        $res = $this->xuat($id)->assertOk();
        $inv = Invoice::where('order_id', $id)->firstOrFail();

        $this->assertSame(sprintf('HD-%06d', $inv->id + 351), $res->json('data.number'));
        $this->assertGreaterThanOrEqual(352, (int) substr($res->json('data.number'), 3));
        $this->assertSame('vi', $res->json('data.lang'));
        $this->assertSame('Gift Da Nang', $res->json('data.shop.name'));
        $this->assertSame(2, $res->json('data.items.0.quantity'));
        // Đơn giá là giá BÁN (có thể đang bật tăng giá dịp lễ), thành tiền = đơn giá × SL
        $this->assertEquals($res->json('data.items.0.unit_price') * 2, $res->json('data.items.0.amount'));
        $this->assertEquals($res->json('data.subtotal'), $res->json('data.items.0.amount'));
        $this->assertNotEmpty($res->json('data.amount_in_words'));
    }

    public function test_xuat_lai_giu_so(): void
    {
        $this->actingAsAdmin();
        $id = $this->taoDon();

        $a = $this->xuat($id)->json('data');
        $b = $this->xuat($id, 'en')->json('data');

        $this->assertSame($a['number'], $b['number']);
        $this->assertSame($a['issued_at'], $b['issued_at']);
        $this->assertSame(1, Invoice::where('order_id', $id)->count());
    }

    public function test_tu_choi_don_huy_va_chua_thanh_toan(): void
    {
        $this->actingAsAdmin();
        foreach (['cancelled', 'refunded', 'pending_payment'] as $st) {
            $id = $this->taoDon();
            DB::table('orders')->where('id', $id)->update(['order_status' => $st]);
            $this->xuat($id)->assertStatus(422);
        }
        $this->assertSame(0, Invoice::where('order_id', $id)->count());
    }

    public function test_bien_tap_khong_xuat_duoc(): void
    {
        $this->actingAsAdmin();
        $id = $this->taoDon();
        $this->actingAsEditor();
        $this->xuat($id)->assertStatus(403);
    }

    public function test_so_bang_chu_chi_vi_en(): void
    {
        $this->actingAsAdmin();
        $id = $this->taoDon();

        $this->assertStringEndsWith('dong', $this->xuat($id, 'en')->json('data.amount_in_words'));
        $this->assertNull($this->xuat($id, 'ko')->json('data.amount_in_words'));
        // Mã lạ → tiếng Việt
        $this->assertSame('vi', $this->xuat($id, 'xx')->json('data.lang'));
    }

    public function test_ten_san_pham_theo_ngon_ngu(): void
    {
        $this->actingAsAdmin();
        $p = $this->makeProduct(['price' => 100000, 'name' => 'Bó hồng đỏ', 'name_en' => 'Red rose bouquet']);
        $id = $this->taoDon([['product_id' => $p->id, 'quantity' => 1]]);

        $this->assertSame('Red rose bouquet', $this->xuat($id, 'en')->json('data.items.0.name'));
        $this->assertSame('Bó hồng đỏ', $this->xuat($id, 'ko')->json('data.items.0.name'));
    }

    public function test_mon_tu_nhap_giu_ten(): void
    {
        $this->actingAsAdmin();
        $id = $this->taoDon([['name' => 'Bó custom tông pastel', 'unit_price' => 450000, 'quantity' => 1]]);

        $res = $this->xuat($id, 'en')->assertOk();
        $this->assertSame('Bó custom tông pastel', $res->json('data.items.0.name'));
        $this->assertEquals(450000, $res->json('data.items.0.unit_price'));
    }

    public function test_tong_lay_dung_total_amount_cua_don(): void
    {
        $this->actingAsAdmin();
        $id = $this->taoDon();
        DB::table('orders')->where('id', $id)->update(['total_amount' => 187000, 'deposit_amount' => 50000, 'payment_status' => 'prepaid']);

        $d = $this->xuat($id)->json('data');
        $this->assertEquals(187000, $d['total']);
        $this->assertEquals(50000, $d['paid']);
        $this->assertEquals(137000, $d['remaining']);
    }

    public function test_link_theo_doi_theo_ngon_ngu(): void
    {
        $this->actingAsAdmin();
        $id = $this->taoDon();
        $uuid = DB::table('orders')->where('id', $id)->value('uuid');

        $this->assertStringEndsWith("/en/don-hang/{$uuid}", $this->xuat($id, 'en')->json('data.track_url'));
        $this->assertStringEndsWith("/don-hang/{$uuid}", $this->xuat($id)->json('data.track_url'));
        $this->assertStringNotContainsString('/vi/', $this->xuat($id)->json('data.track_url'));
    }
}
