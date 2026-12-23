<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class PromoTest extends TestCase
{
    use DatabaseTransactions;

    public function test_public_can_list_promos(): void
    {
        $this->getJson('/api/v1/promos')->assertOk()->assertJsonStructure(['data']);
    }

    public function test_admin_crud_promo(): void
    {
        $this->actingAsAdmin();

        $id = $this->postJson('/api/v1/promos', [
            'title' => 'Giảm 20%', 'value' => '20', 'value_unit' => '%', 'variant' => 'sale',
        ])->assertOk()->json('data.id');

        $this->putJson("/api/v1/promos/$id", ['title' => 'Giảm 30%'])
            ->assertOk()->assertJsonPath('data.title', 'Giảm 30%');

        $this->deleteJson("/api/v1/promos/$id")->assertOk();
    }

    public function test_promo_requires_title(): void
    {
        $this->actingAsAdmin();
        $this->postJson('/api/v1/promos', ['value' => '10'])->assertStatus(422);
    }
}
