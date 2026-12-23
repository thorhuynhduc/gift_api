<?php

namespace Tests\Feature;

use App\Services\PayOSService;
use App\Services\PriceRaise;
use Core\Models\Order;
use Core\Models\OrderItem;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Mockery;
use Tests\TestCase;

class CheckoutSizeTest extends TestCase
{
    use DatabaseTransactions;

    private function cay()
    {
        return $this->makeProduct(['price' => 450000, 'is_sellable' => 1, 'sizes' => [
            ['key' => 's', 'name' => 'S', 'dimension' => 'cao 60cm', 'note' => null, 'extra_price' => 0],
            ['key' => 'm', 'name' => 'M', 'dimension' => 'cao 90cm', 'note' => null, 'extra_price' => 300000],
        ]]);
    }

    private function body(array $items): array
    {
        return [
            'customer_name' => 'Khách Size',
            'customer_phone' => '0905234671',
            'delivery_address' => '1 ABC, Đà Nẵng',
            'delivery_time' => now()->addDays(3)->format('Y-m-d H:i:s'),
            'items' => $items,
        ];
    }

    private function mockPayOS(?array &$sent = null): void
    {
        $this->mock(PayOSService::class, function ($m) use (&$sent) {
            $m->shouldReceive('newOrderCode')->andReturn(987654);
            $m->shouldReceive('createPaymentLink')->once()->andReturnUsing(function ($payload) use (&$sent) {
                $sent = $payload;

                return ['orderCode' => 987654, 'checkoutUrl' => 'https://pay.payos.vn/x', 'qrCode' => 'QR', 'expiredAt' => null];
            });
        });
    }

    public function test_checkout_tinh_gia_theo_size_va_luu_size(): void
    {
        $p = $this->cay();
        $sent = null;
        $this->mockPayOS($sent);

        $res = $this->postJson('/api/v1/checkout', $this->body([
            ['product_id' => $p->id, 'quantity' => 2, 'size' => 'm'],
            ['product_id' => $p->id, 'quantity' => 1, 'size' => 's'],
        ]))->assertOk();

        $items = OrderItem::where('order_id', $res->json('data.order_id'))->orderBy('id')->get();
        $this->assertSame(PriceRaise::apply(750000), (int) $items[0]->unit_price);
        $this->assertSame(PriceRaise::apply(750000) * 2, (int) $items[0]->subtotal);
        $this->assertSame('M', $items[0]->size['name']);
        $this->assertSame('cao 90cm', $items[0]->size['dimension']);
        $this->assertSame(PriceRaise::apply(450000), (int) $items[1]->unit_price);
        $this->assertSame('S', $items[1]->size['name']);
        $this->assertStringContainsString('Size M', $sent['items'][0]['name']);
    }

    public function test_checkout_mau_co_size_ma_khong_chon_bao_loi(): void
    {
        $p = $this->cay();

        $res = $this->postJson('/api/v1/checkout', $this->body([['product_id' => $p->id, 'quantity' => 1]]));

        $res->assertStatus(400);
        $this->assertStringContainsString('size', (string) $res->json('errors.0.message'));
        $this->assertDatabaseMissing('orders', ['customer_name' => 'Khách Size']);
    }

    public function test_checkout_size_da_xoa_bao_loi(): void
    {
        $p = $this->cay();

        $this->postJson('/api/v1/checkout', $this->body([['product_id' => $p->id, 'quantity' => 1, 'size' => 'xl']]))
            ->assertStatus(400);
    }

    public function test_checkout_mau_khong_size_nhu_cu(): void
    {
        $p = $this->makeProduct(['price' => 200000, 'is_sellable' => 1]);
        $this->mockPayOS();

        $res = $this->postJson('/api/v1/checkout', $this->body([['product_id' => $p->id, 'quantity' => 1, 'size' => 'm']]))
            ->assertOk();

        $item = OrderItem::where('order_id', $res->json('data.order_id'))->first();
        $this->assertSame(PriceRaise::apply(200000), (int) $item->unit_price);
        $this->assertNull($item->size);
    }

    public function test_promo_check_tinh_tam_tinh_theo_size(): void
    {
        $p = $this->cay();

        $this->postJson('/api/v1/promos/check', [
            'customer_phone' => '0905234671',
            'items' => [['product_id' => $p->id, 'quantity' => 1, 'size' => 'm']],
        ])->assertOk()->assertJsonPath('data.subtotal', PriceRaise::apply(750000));
    }

    public function test_admin_sua_don_giu_size(): void
    {
        $p = $this->cay();
        $order = Order::create([
            'customer_name' => 'Khách Size', 'customer_phone' => '0905234671', 'delivery_address' => 'x',
            'delivery_time' => now()->addDay(), 'total_amount' => 0, 'order_status' => 'new', 'payment_status' => 'unpaid', 'created_by' => 'Admin',
        ]);

        $this->actingAsAdmin();
        $this->putJson("/api/v1/orders/{$order->id}", [
            'customer_name' => 'Khách Size', 'customer_phone' => '0905234671', 'delivery_address' => 'x',
            'delivery_time' => now()->addDay()->format('Y-m-d H:i:s'),
            'order_status' => 'new', 'payment_status' => 'unpaid',
            'items' => [['product_id' => $p->id, 'quantity' => 1, 'size' => 'm']],
        ])->assertOk();

        $item = $order->orderItems()->first();
        $this->assertSame('M', $item->size['name']);
        $this->assertSame(PriceRaise::apply(750000), (int) $item->unit_price);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }
}
