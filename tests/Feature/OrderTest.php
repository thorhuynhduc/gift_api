<?php

namespace Tests\Feature;

use Core\Models\Order;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class OrderTest extends TestCase
{
    use DatabaseTransactions;

    private function orderPayload(array $override = []): array
    {
        $p = $this->makeProduct(['price' => 100000]);

        return array_merge([
            'customer_name'    => 'Nguyễn Văn A',
            'customer_phone'   => '0905234678',
            'delivery_address' => '123 Bạch Đằng, Đà Nẵng',
            'delivery_time'    => now()->addDay()->format('Y-m-d H:i:s'),
            'items'            => [['product_id' => $p->id, 'quantity' => 2]],
        ], $override);
    }

    public function test_admin_can_create_order_defaults_to_new(): void
    {
        $this->actingAsAdmin();
        $res = $this->postJson('/api/v1/orders', $this->orderPayload())->assertOk();
        $this->assertDatabaseHas('orders', ['id' => $res->json('data.id'), 'order_status' => 'new']);
        $this->assertEquals(200000, (int) $res->json('data.total_amount'));
    }

    public function test_order_requires_customer_info(): void
    {
        $this->actingAsAdmin();
        $this->postJson('/api/v1/orders', [])->assertStatus(422);
    }

    public function test_status_lifecycle_patch(): void
    {
        $this->actingAsAdmin();
        $id = $this->postJson('/api/v1/orders', $this->orderPayload())->json('data.id');

        foreach (['confirmed', 'assigned', 'preparing', 'delivering', 'delivered', 'completed'] as $st) {
            $this->patchJson("/api/v1/orders/$id/status", ['order_status' => $st])
                ->assertOk()
                ->assertJsonPath('data.order_status', $st);
        }
    }

    public function test_invalid_status_rejected(): void
    {
        $this->actingAsAdmin();
        $id = $this->postJson('/api/v1/orders', $this->orderPayload())->json('data.id');
        $this->patchJson("/api/v1/orders/$id/status", ['order_status' => 'xyz'])->assertStatus(422);
    }

    public function test_urgency_and_next_action_attributes(): void
    {
        $urgent = Order::create([
            'customer_name' => 'A', 'customer_phone' => '0905234678',
            'delivery_address' => 'x', 'delivery_time' => now()->addHour(),
            'order_status' => 'new', 'payment_status' => 'unpaid', 'total_amount' => 1000,
        ]);
        $this->assertEquals('urgent', $urgent->urgency);
        $this->assertEquals('Cần xác nhận đơn', $urgent->next_action);

        $done = Order::create([
            'customer_name' => 'B', 'customer_phone' => '0905234678',
            'delivery_address' => 'x', 'delivery_time' => now()->addHour(),
            'order_status' => 'completed', 'payment_status' => 'paid', 'total_amount' => 1000,
        ]);
        $this->assertEquals('none', $done->urgency);
    }

    public function test_urgent_filter(): void
    {
        $this->actingAsAdmin();
        Order::create([
            'customer_name' => 'Gấp', 'customer_phone' => '0905234678',
            'delivery_address' => 'x', 'delivery_time' => now()->addHour(),
            'order_status' => 'new', 'payment_status' => 'unpaid', 'total_amount' => 1000,
        ]);

        $res = $this->getJson('/api/v1/orders?urgent=1&per_page=50')->assertOk();
        foreach ($res->json('data') as $o) {
            $this->assertContains($o['order_status'], Order::ACTIVE_STATUSES);
        }
    }
}
