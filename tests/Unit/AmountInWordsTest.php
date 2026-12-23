<?php

namespace Tests\Unit;

use App\Services\AmountInWords;
use PHPUnit\Framework\TestCase;

class AmountInWordsTest extends TestCase
{
    public function test_tieng_viet(): void
    {
        $this->assertSame('Không đồng', AmountInWords::vi(0));
        $this->assertSame('Năm trăm tám mươi bảy nghìn năm trăm đồng', AmountInWords::vi(587500));
        $this->assertSame('Một triệu không trăm linh năm nghìn đồng', AmountInWords::vi(1005000));
        $this->assertSame('Hai mươi mốt nghìn đồng', AmountInWords::vi(21000));
        $this->assertSame('Mười lăm nghìn đồng', AmountInWords::vi(15000));
        $this->assertSame('Hai mươi lăm nghìn đồng', AmountInWords::vi(25000));
        $this->assertSame('Một trăm nghìn đồng', AmountInWords::vi(100000));
        $this->assertSame('Hai tỷ một trăm năm mươi triệu đồng', AmountInWords::vi(2150000000));
        $this->assertSame('Một tỷ không trăm linh một đồng', AmountInWords::vi(1000000001));
    }

    public function test_tieng_anh(): void
    {
        $this->assertSame('Zero dong', AmountInWords::en(0));
        $this->assertSame('Five hundred eighty-seven thousand five hundred dong', AmountInWords::en(587500));
        $this->assertSame('One million dong', AmountInWords::en(1000000));
        $this->assertSame('Two billion one hundred fifty million dong', AmountInWords::en(2150000000));
    }
}
