<?php

namespace Tests\Unit;

use App\Salon\Support\Commission;
use App\Salon\Support\Loyalty;
use PHPUnit\Framework\TestCase;

class SalonSupportTest extends TestCase
{
    public function test_loyalty(): void
    {
        $this->assertSame(500, Loyalty::pointsFor(50000, 1));
        $this->assertSame(0, Loyalty::pointsFor(99, 1));
        $this->assertSame(10000, Loyalty::valuePaise(100, 100));
    }

    public function test_commission(): void
    {
        $this->assertSame(25000, Commission::amountFor(250000, 10));
        $this->assertSame(0, Commission::amountFor(1000, 0));
    }
}
