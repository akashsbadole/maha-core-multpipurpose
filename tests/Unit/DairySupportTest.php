<?php

namespace Tests\Unit;

use App\Dairy\Support\RateLookup;
use App\Dairy\Support\SlipMath;
use PHPUnit\Framework\TestCase;

class DairySupportTest extends TestCase
{
    public function test_rate_lookup_inclusive_boundaries(): void
    {
        $lines = [['fat_min' => 3.0, 'fat_max' => 3.4, 'snf_min' => null, 'snf_max' => null, 'rate_paise_per_litre' => 3000]];
        $this->assertSame(3000, RateLookup::findRate($lines, 3.0, 8.0));
        $this->assertSame(3000, RateLookup::findRate($lines, 3.4, 8.0));
        $this->assertNull(RateLookup::findRate($lines, 3.41, 8.0));
    }

    public function test_slip_math_tare_guard_and_amounts(): void
    {
        $this->assertSame('1000', SlipMath::netKg(1100, 100));
        $this->assertSame(2500000, SlipMath::amountPaise('1000', 2500));
        $this->assertSame(35700, SlipMath::collectionAmountPaise('10.5', 3400));
        $this->expectException(\InvalidArgumentException::class);
        SlipMath::netKg(100, 200);
    }
}
