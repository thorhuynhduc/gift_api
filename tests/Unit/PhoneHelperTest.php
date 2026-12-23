<?php

namespace Tests\Unit;

use Core\Helpers\PhoneHelper;
use PHPUnit\Framework\TestCase;

class PhoneHelperTest extends TestCase
{
    public function test_chuan_hoa(): void
    {
        $this->assertSame('+85298159195', PhoneHelper::normalize('+852 9815 9195'));
        $this->assertSame('+85298159195', PhoneHelper::normalize(' +852-9815.9195 '));
        $this->assertSame('+14155550123', PhoneHelper::normalize('+1 (415) 555-0123'));
        $this->assertSame('0905123456', PhoneHelper::normalize('0905 123 456'));
        // "00" quốc tế → "+"
        $this->assertSame('+85298159195', PhoneHelper::normalize('00852 9815 9195'));
    }

    public function test_hop_le(): void
    {
        foreach (['+85298159195', '+14155550123', '+6591234567', '0905123456', '0822802411', '84905123456'] as $ok) {
            $this->assertMatchesRegularExpression(PhoneHelper::REGEX, $ok, $ok);
        }
        foreach (['+123', '12345678', '+85298159195123456', '090512345a', '++85298159195', ''] as $sai) {
            $this->assertDoesNotMatchRegularExpression(PhoneHelper::REGEX, $sai, $sai);
        }
    }
}
