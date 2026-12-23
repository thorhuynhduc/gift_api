<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class ProductTest extends TestCase
{
    use DatabaseTransactions;

    public function test_public_can_list_products(): void
    {
        $this->makeProduct();
        $this->getJson('/api/v1/products')->assertOk()->assertJsonStructure(['data', 'meta']);
    }

    public function test_admin_can_create_product_with_category_and_bouquet(): void
    {
        $this->actingAsAdmin();
        $cat = $this->makeCategory();
        $ing = $this->makeIngredient();

        $res = $this->postJson('/api/v1/products', [
            'name'              => 'Bó Hồng Test',
            'price'             => 250000,
            'short_description' => 'Mô tả ngắn',
            'description'       => 'Mô tả chi tiết',
            'categories'        => [$cat->id],
            'bouquets'          => [['id' => $ing->id, 'quantity' => 3]],
            'tags'              => ['test-tag'],
        ])->assertOk();

        $id = $res->json('data.id');
        $this->assertDatabaseHas('products', ['id' => $id, 'name' => 'Bó Hồng Test']);
        $this->assertDatabaseHas('product_ingredients', ['product_id' => $id, 'ingredient_id' => $ing->id, 'quantity' => 3]);
        $this->assertDatabaseHas('category_product', ['product_id' => $id, 'category_id' => $cat->id]);
    }

    public function test_detail_returns_bouquets(): void
    {
        $this->actingAsAdmin();
        $ing = $this->makeIngredient(['name' => 'Hoa Ly']);
        $id = $this->postJson('/api/v1/products', [
            'name' => 'SP có thành phần', 'price' => 100000,
            'bouquets' => [['id' => $ing->id, 'quantity' => 2]],
        ])->json('data.id');

        $this->getJson("/api/v1/products/$id")
            ->assertOk()
            ->assertJsonPath('data.bouquets.0.name', 'Hoa Ly')
            ->assertJsonPath('data.bouquets.0.quantity', 2);
    }

    public function test_admin_can_update_and_delete_product(): void
    {
        $this->actingAsAdmin();
        $p = $this->makeProduct(['name' => 'Cũ', 'price' => 100000]);

        $this->putJson("/api/v1/products/{$p->id}", ['name' => 'Đã sửa', 'price' => 120000])
            ->assertOk()
            ->assertJsonPath('data.name', 'Đã sửa');

        $this->deleteJson("/api/v1/products/{$p->id}")->assertOk();
    }
}
