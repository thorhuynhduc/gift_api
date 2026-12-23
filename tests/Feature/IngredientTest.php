<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class IngredientTest extends TestCase
{
    use DatabaseTransactions;

    public function test_public_can_list_ingredients(): void
    {
        $this->makeIngredient();
        $this->getJson('/api/v1/ingredients')->assertOk()->assertJsonStructure(['data']);
    }

    public function test_admin_can_create_ingredient(): void
    {
        $this->actingAsAdmin();
        $res = $this->postJson('/api/v1/ingredients', ['name' => 'Hoa Hồng Đỏ', 'price' => 15000])
            ->assertOk()
            ->assertJsonPath('data.name', 'Hoa Hồng Đỏ');
        $this->assertDatabaseHas('ingredients', ['id' => $res->json('data.id'), 'price' => 15000]);
    }

    public function test_admin_can_update_and_delete_ingredient(): void
    {
        $this->actingAsAdmin();
        $ing = $this->makeIngredient(['name' => 'Cũ', 'price' => 1000]);

        $this->putJson("/api/v1/ingredients/{$ing->id}", ['name' => 'Mới', 'price' => 2000])
            ->assertOk()
            ->assertJsonPath('data.name', 'Mới');

        $this->deleteJson("/api/v1/ingredients/{$ing->id}")->assertOk();
        $this->assertDatabaseMissing('ingredients', ['id' => $ing->id]);
    }

    public function test_guest_cannot_create_ingredient(): void
    {
        $this->postJson('/api/v1/ingredients', ['name' => 'x'])->assertUnauthorized();
    }
}
