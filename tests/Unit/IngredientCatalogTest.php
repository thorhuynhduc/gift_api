<?php

namespace Tests\Unit;

use App\Services\IngredientCatalog;
use App\Services\ProductAiAssistant;
use Core\Models\Ingredient;
use Tests\TestCase;

class IngredientCatalogTest extends TestCase
{
    private function catalog(): IngredientCatalog
    {
        $mk = fn (int $id, string $name, ?string $aliases, string $unit = 'bông') => (new Ingredient)->forceFill(['id' => $id, 'name' => $name, 'aliases' => $aliases, 'unit' => $unit]);

        return new IngredientCatalog(collect([
            $mk(1, 'Hoa Cát Tường', 'Lisianthus, Cánh bướm'),
            $mk(2, 'Hồng Đỏ Ecuador', null),
            $mk(3, 'Lá Bạc', null, 'nhánh'),
        ]));
    }

    public function test_alias_matches_existing_ingredient(): void
    {
        $this->assertSame(1, $this->catalog()->find('Lisianthus')->id);
        $this->assertSame(1, $this->catalog()->find('canh buom')->id);
    }

    public function test_exact_name_ignores_accents_and_case(): void
    {
        $this->assertSame(2, $this->catalog()->findExact('hong do ecuador')->id);
    }

    public function test_unknown_flower_is_not_matched(): void
    {
        $this->assertNull($this->catalog()->find('Hoa Tulip Vàng'));
    }

    public function test_resolve_recipe_reuses_existing_and_keeps_new_with_aliases(): void
    {
        $rows = $this->catalog()->resolveRecipe([
            ['name' => 'Lisianthus', 'quantity' => 5, 'unit' => 'bông', 'aliases' => []],
            ['name' => 'Cát tường', 'quantity' => 3, 'unit' => 'bông', 'aliases' => []],
            ['name' => 'Hoa Tulip Vàng', 'quantity' => 4, 'unit' => 'bông', 'aliases' => ['Yellow tulip']],
        ]);

        $this->assertCount(2, $rows);
        $this->assertSame([1, 'Hoa Cát Tường', 8], [$rows[0]['id'], $rows[0]['name'], $rows[0]['quantity']]);
        $this->assertNull($rows[1]['id']);
        $this->assertSame('Yellow tulip', $rows[1]['aliases']);
    }

    public function test_prompt_list_shows_aliases(): void
    {
        $this->assertStringContainsString('- Hoa Cát Tường (còn gọi: Lisianthus; Cánh bướm) — bông', $this->catalog()->promptList());
        $this->assertStringContainsString('- Lá Bạc — nhánh', $this->catalog()->promptList());
    }

    public function test_prompt_list_groups_by_kind_and_hides_generic_leaf(): void
    {
        $mk = fn (int $id, string $name, string $kind) => (new Ingredient)->forceFill(['id' => $id, 'name' => $name, 'aliases' => null, 'unit' => 'nhánh', 'kind' => $kind]);
        $list = (new IngredientCatalog(collect([$mk(1, 'Lá', 'la'), $mk(2, 'Lá Bạch Đàn', 'la'), $mk(3, 'Hoa Hồng Trắng', 'hoa')])))->promptList();

        $this->assertStringNotContainsString('- Lá —', $list);
        $this->assertStringContainsString("## LÁ / CÀNH XANH / QUẢ TRANG TRÍ\n- Lá Bạch Đàn — nhánh", $list);
        $this->assertStringContainsString('## HOA', $list);
    }

    public function test_prompt_list_can_drop_accessories(): void
    {
        $mk = fn (int $id, string $name, string $kind) => (new Ingredient)->forceFill(['id' => $id, 'name' => $name, 'aliases' => null, 'unit' => 'bông', 'kind' => $kind]);
        $cat = new IngredientCatalog(collect([$mk(1, 'Hoa Hồng Trắng', 'hoa'), $mk(2, 'Nơ Nhung Đỏ', 'phu_kien')]));

        $this->assertStringContainsString('## PHỤ KIỆN', $cat->promptList());
        $this->assertStringNotContainsString('Nơ Nhung Đỏ', $cat->promptList(withAccessories: false));
        $this->assertStringNotContainsString('PHỤ KIỆN', $cat->promptList(withAccessories: false));
        $this->assertStringContainsString('Hoa Hồng Trắng', $cat->promptList(withAccessories: false));
    }

    public function test_clean_recipe_drops_bad_rows(): void
    {
        $rows = ProductAiAssistant::cleanRecipe([
            ['name' => 'Hồng', 'quantity' => '7', 'unit' => 'cành'],
            ['name' => '', 'quantity' => 3],
            ['name' => 'Lá', 'quantity' => 0],
        ]);
        $this->assertCount(1, $rows);
        $this->assertSame(['Hồng', 7, 'nhánh'], [$rows[0]['name'], $rows[0]['quantity'], $rows[0]['unit']]);
    }

    public function test_parse_object_strips_markdown_fence(): void
    {
        $this->assertSame(['a' => 1], ProductAiAssistant::parseObject("```json\n{\"a\":1}\n```"));
    }
}
