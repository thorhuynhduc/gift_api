<?php

namespace Tests\Unit;

use App\Services\ProductSizes;
use PHPUnit\Framework\TestCase;

class ProductSizesTest extends TestCase
{
    public function test_normalize_bo_dong_trong_va_sinh_key(): void
    {
        $out = ProductSizes::normalize([
            ['name' => ' M ', 'dimension' => ' cao 90cm ', 'note' => '', 'extra_price' => '300000'],
            ['name' => '   ', 'extra_price' => 5],
            ['key' => 'abc', 'name' => 'L', 'extra_price' => null],
        ]);

        $this->assertCount(2, $out);
        $this->assertSame('M', $out[0]['name']);
        $this->assertSame('cao 90cm', $out[0]['dimension']);
        $this->assertNull($out[0]['note']);
        $this->assertSame(300000, $out[0]['extra_price']);
        $this->assertMatchesRegularExpression('/^[a-z0-9]{6}$/', $out[0]['key']);
        $this->assertSame('abc', $out[1]['key']);
        $this->assertSame(0, $out[1]['extra_price']);
    }

    public function test_normalize_rong_thanh_null(): void
    {
        $this->assertNull(ProductSizes::normalize([]));
        $this->assertNull(ProductSizes::normalize(null));
        $this->assertNull(ProductSizes::normalize([['name' => '']]));
    }

    public function test_normalize_key_trung_thi_sinh_key_moi(): void
    {
        $out = ProductSizes::normalize([['key' => 'a', 'name' => 'S'], ['key' => 'a', 'name' => 'M']]);

        $this->assertSame('a', $out[0]['key']);
        $this->assertNotSame('a', $out[1]['key']);
    }

    public function test_bien_tap_giu_phu_thu_cu_theo_key(): void
    {
        $old = [['key' => 'm1', 'name' => 'M', 'extra_price' => 300000]];

        $out = ProductSizes::normalize([
            ['key' => 'm1', 'name' => 'M to', 'extra_price' => 0],
            ['name' => 'XL', 'extra_price' => 999999],
        ], $old, keepExtraPrice: true);

        $this->assertSame('M to', $out[0]['name']);
        $this->assertSame(300000, $out[0]['extra_price']);
        // Size mới do biên tập thêm: không có giá cũ → phụ thu 0, admin đặt sau
        $this->assertSame(0, $out[1]['extra_price']);
    }
}
