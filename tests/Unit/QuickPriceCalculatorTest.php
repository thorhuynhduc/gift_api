<?php

namespace Tests\Unit;

use App\Services\QuickPriceCalculator;
use Core\Models\Ingredient;
use Tests\TestCase;

class QuickPriceCalculatorTest extends TestCase
{
    private function ing(int $id, string $name, int $price, string $kind = 'hoa'): Ingredient
    {
        return (new Ingredient)->forceFill(['id' => $id, 'name' => $name, 'price' => $price, 'kind' => $kind, 'is_fragile' => false, 'wastage_percent' => null, 'is_container' => false]);
    }

    public function test_price_from_priced_ingredients_only_exposes_name_quantity_and_total(): void
    {
        $ings = collect([1 => $this->ing(1, 'Hồng Đỏ', 20000), 2 => $this->ing(2, 'Lá Bạc', 10000, 'la')]);
        $r = QuickPriceCalculator::compute([
            ['id' => 1, 'name' => 'Hồng Đỏ', 'quantity' => 10, 'unit' => 'bông'],
            ['id' => 2, 'name' => 'Lá Bạc', 'quantity' => 3, 'unit' => 'nhánh'],
        ], $ings, config('pricing'));

        $this->assertGreaterThan(230000, $r['price']);
        $this->assertFalse($r['partial']);
        $this->assertSame(['name', 'quantity', 'unit', 'is_new'], array_keys($r['components'][0]));
        $this->assertArrayNotHasKey('cost', $r);
    }

    public function test_unknown_or_unpriced_ingredient_makes_price_partial_and_is_listed(): void
    {
        $ings = collect([1 => $this->ing(1, 'Hồng Đỏ', 20000), 3 => $this->ing(3, 'Mới Chưa Giá', 0)]);
        $r = QuickPriceCalculator::compute([
            ['id' => 1, 'name' => 'Hồng Đỏ', 'quantity' => 10, 'unit' => 'bông'],
            ['id' => null, 'name' => 'Hoa Lạ', 'quantity' => 2, 'unit' => 'bông'],
            ['id' => 3, 'name' => 'Mới Chưa Giá', 'quantity' => 1, 'unit' => 'bông'],
        ], $ings, config('pricing'));

        $this->assertNotNull($r['price']);
        $this->assertTrue($r['partial']);
        $this->assertSame(['Hoa Lạ', 'Mới Chưa Giá'], $r['missing']);
        $this->assertTrue($r['components'][1]['is_new']);
    }

    public function test_no_priced_ingredient_gives_no_price(): void
    {
        $r = QuickPriceCalculator::compute([['id' => null, 'name' => 'Hoa Lạ', 'quantity' => 2, 'unit' => 'bông']], collect(), config('pricing'));
        $this->assertNull($r['price']);
        $this->assertFalse($r['partial']);
    }
}
