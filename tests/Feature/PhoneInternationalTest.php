<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Số điện thoại quốc tế (+852…) ở đơn admin, sửa thông tin nhận hàng, kiểm mã giảm giá. */
class PhoneInternationalTest extends TestCase
{
    use DatabaseTransactions;

    private function taoDon(string $phone)
    {
        $this->actingAsAdmin();

        return $this->postJson('/api/v1/orders', [
            'customer_name' => 'Ms Wong', 'customer_phone' => $phone,
            'delivery_address' => '12 Bạch Đằng', 'delivery_time' => now()->addDay()->format('Y-m-d H:i:s'),
            'items' => [['product_id' => $this->makeProduct()->id, 'quantity' => 1]],
        ]);
    }

    public function test_don_admin_nhan_so_hong_kong(): void
    {
        $id = $this->taoDon('+852 9815 9195')->assertOk()->json('data.id');
        $this->assertSame('+85298159195', DB::table('orders')->where('id', $id)->value('customer_phone'));
    }

    public function test_so_viet_nam_van_nhu_cu(): void
    {
        $id = $this->taoDon('0905 123 456')->assertOk()->json('data.id');
        $this->assertSame('0905123456', DB::table('orders')->where('id', $id)->value('customer_phone'));
    }

    public function test_so_sai_van_bi_chan(): void
    {
        $this->taoDon('+123')->assertStatus(422);
        $this->taoDon('0905abc456')->assertStatus(422);
    }

    public function test_sua_thong_tin_nhan_so_quoc_te(): void
    {
        $id = $this->taoDon('0905123456')->json('data.id');
        $this->patchJson("/api/v1/orders/{$id}/info", [
            'customer_name' => 'Ms Wong', 'customer_phone' => '+1 (415) 555-0123',
            'delivery_address' => '12 Bạch Đằng', 'delivery_time' => now()->addDay()->format('Y-m-d H:i'),
        ])->assertOk();
        $this->assertSame('+14155550123', DB::table('orders')->where('id', $id)->value('customer_phone'));
    }

    public function test_thanh_toan_website_khong_bao_sai_so_quoc_te(): void
    {
        $res = $this->postJson('/api/v1/checkout', ['customer_name' => 'Ms Wong', 'customer_phone' => '+852 9815 9195']);
        $this->assertNotContains('customer_phone', collect($res->json('errors'))->pluck('attribute')->all());

        $res = $this->postJson('/api/v1/checkout', ['customer_name' => 'Ms Wong', 'customer_phone' => '+12']);
        $this->assertContains('customer_phone', collect($res->json('errors'))->pluck('attribute')->all());
    }

    public function test_kiem_ma_giam_gia_khong_bao_sai_so(): void
    {
        // Mã không tồn tại → lỗi về MÃ, không phải lỗi số điện thoại
        $res = $this->postJson('/api/v1/promos/check', ['code' => 'KHONGCO'.uniqid(), 'customer_phone' => '+85298159195', 'amount' => 500000]);
        $this->assertNotContains('customer_phone', collect($res->json('errors'))->pluck('attribute')->all());
    }
}
