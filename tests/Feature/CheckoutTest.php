<?php

namespace Tests\Feature;

use App\Services\PayOSService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Mockery;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use DatabaseTransactions;

    public function test_checkout_validation_fails_when_empty(): void
    {
        $this->postJson('/api/v1/checkout', [])->assertStatus(422);
    }

    public function test_checkout_success_with_mocked_payos(): void
    {
        $product = $this->makeProduct(['price' => 100000]);

        $this->mock(PayOSService::class, function ($m) {
            $m->shouldReceive('newOrderCode')->andReturn(123456);
            $m->shouldReceive('createPaymentLink')->once()->andReturn([
                'orderCode'   => 123456,
                'checkoutUrl' => 'https://pay.payos.vn/web/123456',
                'qrCode'      => 'QR_DATA',
                'expiredAt'   => null,
            ]);
        });

        $res = $this->postJson('/api/v1/checkout', [
            'customer_name'    => 'Khách Test',
            'customer_phone'   => '0905234678',
            'delivery_address' => '1 ABC, Đà Nẵng',
            'delivery_time'    => now('Asia/Ho_Chi_Minh')->addDays(2)->setTime(10, 0)->format('Y-m-d H:i:s'),
            'items'            => [['product_id' => $product->id, 'quantity' => 1]],
        ])->assertOk();

        $res->assertJsonPath('data.checkout_url', 'https://pay.payos.vn/web/123456');
        // Giá tính lại ở server + phí ship (không còn tự giảm 20% như trước)
        $this->assertEquals(100000 + (int) $res->json('data.shipping'), (int) $res->json('data.total'));
        $this->assertDatabaseHas('orders', ['id' => $res->json('data.order_id'), 'created_by' => 'Website']);
    }

    public function test_checkout_friendly_error_when_payos_not_configured(): void
    {
        $product = $this->makeProduct(['price' => 100000]);

        $res = $this->postJson('/api/v1/checkout', [
            'customer_name'    => 'Khách Test',
            'customer_phone'   => '0905234678',
            'delivery_address' => '1 ABC',
            'delivery_time'    => now('Asia/Ho_Chi_Minh')->addDays(2)->setTime(10, 0)->format('Y-m-d H:i:s'),
            'items'            => [['product_id' => $product->id, 'quantity' => 1]],
        ]);

        $res->assertStatus(500);
        $this->assertStringContainsString('PayOS', (string) $res->json('errors.0.message'));
        // không tạo đơn mồ côi
        $this->assertDatabaseMissing('orders', ['customer_name' => 'Khách Test', 'created_by' => 'Website']);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }
}
