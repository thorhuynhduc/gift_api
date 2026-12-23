<?php

namespace Tests\Unit;

use Tests\TestCase;
use Core\Models\Ingredient;

class IngredientComputedFieldTest extends TestCase
{
    public function test_days_since_update_calculated_correctly()
    {
        $ing = new Ingredient(['last_updated_at' => now()->subDays(5)]);
        $this->assertEquals(5, $ing->days_since_update);

        $ing2 = new Ingredient(['last_updated_at' => now()->subDays(0)]);
        $this->assertEquals(0, $ing2->days_since_update);

        $ing3 = new Ingredient(['last_updated_at' => null]);
        $this->assertNull($ing3->days_since_update);
    }

    public function test_update_status_badge_new()
    {
        $ing = new Ingredient(['last_updated_at' => now()->subDays(3)]);
        $this->assertEquals('Mới (≤7 ngày)', $ing->update_status);
    }

    public function test_update_status_badge_old()
    {
        $ing = new Ingredient(['last_updated_at' => now()->subDays(15)]);
        $this->assertEquals('Hơi lâu (8–30 ngày)', $ing->update_status);

        $ing2 = new Ingredient(['last_updated_at' => now()->subDays(40)]);
        $this->assertEquals('Lâu rồi (>30 ngày)', $ing2->update_status);
    }

    public function test_update_status_badge_never()
    {
        $ing = new Ingredient(['last_updated_at' => null]);
        $this->assertEquals('Chưa cập nhật', $ing->update_status);
    }
}
