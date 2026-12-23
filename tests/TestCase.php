<?php

namespace Tests;

use Core\Models\Category;
use Core\Models\Ingredient;
use Core\Models\Product;
use Core\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Laravel\Passport\Passport;
use Ramsey\Uuid\Uuid;

abstract class TestCase extends BaseTestCase
{
    protected function actingAsAdmin(): User
    {
        return $this->actingAsRole('admin');
    }

    /** Biên tập sản phẩm (App\Services\RolePermissions::EDITOR). */
    protected function actingAsEditor(): User
    {
        return $this->actingAsRole('bien_tap');
    }

    protected function actingAsRole(?string $role): User
    {
        $user = User::create([
            'name' => 'Test Admin',
            'email' => 'test_'.uniqid().'@example.com',
            'password' => bcrypt('secret123'),
            'role' => $role,
            'status' => 'active',
            'email_verified_at' => now(),
        ]);

        Passport::actingAs($user);

        return $user;
    }

    protected function makeProduct(array $attrs = []): Product
    {
        return Product::create(array_merge([
            'uuid' => (string) Uuid::uuid4(),
            'name' => 'SP Test '.uniqid(),
            'price' => 150000,
            'status' => 1,
            'is_sale' => 0,
            'is_new' => 0,
            'is_sold' => 0,
        ], $attrs));
    }

    protected function makeCategory(array $attrs = []): Category
    {
        return Category::create(array_merge([
            'name' => 'DM Test '.uniqid(),
            'description' => 'Mô tả danh mục',
            'status' => 1,
        ], $attrs));
    }

    protected function makeIngredient(array $attrs = []): Ingredient
    {
        return Ingredient::create(array_merge([
            'uuid' => (string) Uuid::uuid4(),
            'name' => 'Hoa Test '.uniqid(),
            'price' => 20000,
            'status' => 1,
        ], $attrs));
    }
}
