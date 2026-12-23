<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class PaymentSettingTest extends TestCase
{
    use DatabaseTransactions;

    public function test_guest_cannot_read_payment_settings(): void
    {
        $this->getJson('/api/v1/payment-settings')->assertUnauthorized();
    }

    public function test_admin_can_read_and_update(): void
    {
        $this->actingAsAdmin();

        $this->getJson('/api/v1/payment-settings')
            ->assertOk()
            ->assertJsonStructure(['data' => ['client_id', 'api_key', 'checksum_key', 'return_url', 'cancel_url']]);

        $this->putJson('/api/v1/payment-settings', ['return_url' => 'http://localhost:3998/kq'])
            ->assertOk()
            ->assertJsonPath('data.return_url', 'http://localhost:3998/kq');

        $this->assertDatabaseHas('payment_settings', ['key' => 'return_url', 'value' => 'http://localhost:3998/kq']);
    }
}
