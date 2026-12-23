<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class SettingTest extends TestCase
{
    use DatabaseTransactions;

    public function test_public_can_list_settings(): void
    {
        $this->getJson('/api/v1/settings')->assertOk()->assertJsonStructure(['data']);
    }

    public function test_guest_cannot_create_setting(): void
    {
        $this->postJson('/api/v1/settings', ['value' => 'x'])->assertUnauthorized();
    }

    public function test_admin_can_crud_setting(): void
    {
        $this->actingAsAdmin();

        $create = $this->postJson('/api/v1/settings', [
            'type' => 'phone', 'label' => 'Hotline', 'value' => '0905 000 111',
        ])->assertOk();
        $id = $create->json('data.id');

        $this->putJson("/api/v1/settings/$id", ['value' => '0906 222 333'])
            ->assertOk()
            ->assertJsonPath('data.value', '0906 222 333');

        $this->deleteJson("/api/v1/settings/$id")->assertOk();
    }

    public function test_create_setting_requires_value(): void
    {
        $this->actingAsAdmin();
        $this->postJson('/api/v1/settings', ['type' => 'phone'])->assertStatus(422);
    }
}
