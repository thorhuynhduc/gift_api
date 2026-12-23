<?php

namespace Tests\Feature;

use Core\Models\Ingredient;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Ramsey\Uuid\Uuid;
use Tests\TestCase;

class QuickPriceRecalcTest extends TestCase
{
    use DatabaseTransactions;

    private function ing(string $name, int $price, string $kind = 'hoa', ?string $aliases = null): Ingredient
    {
        return Ingredient::create(['uuid' => (string) Uuid::uuid4(), 'name' => $name, 'aliases' => $aliases, 'unit' => 'bông', 'kind' => $kind, 'price' => $price, 'status' => 1]);
    }

    public function test_recalculate_prices_edited_components_without_ai(): void
    {
        $this->ing('QP Hồng Test', 20000);

        $res = $this->postJson('/api/v1/quick-price/calculate', ['components' => [['name' => 'QP Hồng Test', 'quantity' => 10, 'unit' => 'bông']]])->assertOk();

        $this->assertGreaterThan(200000, $res->json('data.price'));
        $this->assertFalse($res->json('data.partial'));
        $this->assertSame(['name', 'quantity', 'unit', 'is_new'], array_keys($res->json('data.components.0')));
        $this->assertNull($res->json('data.cost'));
    }

    public function test_recalculate_matches_alias_and_flags_unknown_names(): void
    {
        $this->ing('QP Sao Xanh Test', 14000, 'hoa', 'QP Oxypetalum Test');

        $res = $this->postJson('/api/v1/quick-price/calculate', ['components' => [
            ['name' => 'qp oxypetalum test', 'quantity' => 3, 'unit' => 'nhánh'],
            ['name' => 'Hoa Không Có Trong Kho', 'quantity' => 2, 'unit' => 'bông'],
        ]])->assertOk();

        $this->assertSame('QP Sao Xanh Test', $res->json('data.components.0.name'));
        $this->assertFalse($res->json('data.components.0.is_new'));
        $this->assertTrue($res->json('data.components.1.is_new'));
        $this->assertTrue($res->json('data.partial'));
        $this->assertSame(['Hoa Không Có Trong Kho'], $res->json('data.missing'));
    }

    public function test_recalculate_rejects_empty_and_bad_quantity(): void
    {
        $this->postJson('/api/v1/quick-price/calculate', ['components' => []])->assertStatus(422);
        $this->postJson('/api/v1/quick-price/calculate', ['components' => [['name' => 'X', 'quantity' => 0, 'unit' => 'bông']]])->assertStatus(422);
    }

    public function test_ingredient_suggestions_are_public_and_hide_prices_and_accessories(): void
    {
        $this->ing('QP Gợi Ý Hoa', 9000);
        $this->ing('QP Gợi Ý Phụ Kiện', 9000, 'phu_kien');

        $res = $this->getJson('/api/v1/quick-price/ingredients')->assertOk();
        $rows = collect($res->json('data'));

        $this->assertTrue($rows->pluck('name')->contains('QP Gợi Ý Hoa'));
        $this->assertFalse($rows->pluck('name')->contains('QP Gợi Ý Phụ Kiện'));
        $this->assertSame(['name', 'unit'], array_keys($rows->first()));
    }
}
