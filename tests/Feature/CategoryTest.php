<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class CategoryTest extends TestCase
{
    use DatabaseTransactions;

    public function test_public_can_list_categories(): void
    {
        $this->makeCategory();
        $this->getJson('/api/v1/categories')->assertOk()->assertJsonStructure(['data']);
    }

    public function test_admin_can_create_category(): void
    {
        $this->actingAsAdmin();
        $res = $this->postJson('/api/v1/categories', ['name' => 'Hoa Cưới', 'description' => 'Hoa cho đám cưới', 'images' => []])
            ->assertOk()
            ->assertJsonPath('data.name', 'Hoa Cưới');
        $this->assertDatabaseHas('categories', ['id' => $res->json('data.id')]);
    }

    public function test_admin_can_update_and_delete_category(): void
    {
        $this->actingAsAdmin();
        $cat = $this->makeCategory(['name' => 'Cũ']);

        $this->putJson("/api/v1/categories/{$cat->id}", ['name' => 'Mới', 'images' => []])
            ->assertOk();

        $this->deleteJson("/api/v1/categories/{$cat->id}")->assertOk();
    }
}
