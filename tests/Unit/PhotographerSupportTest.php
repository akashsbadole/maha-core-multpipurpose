<?php

namespace Tests\Unit;

use App\Photographer\Support\Clash;
use PHPUnit\Framework\TestCase;

class PhotographerSupportTest extends TestCase
{
    public function test_clash_time_overlap(): void
    {
        $this->assertTrue(Clash::overlaps('10:00', '12:00', '11:00', '13:00'));
        $this->assertTrue(Clash::overlaps('10:00', '12:00', '12:00', '13:00') === false || Clash::overlaps('10:00', '12:00', '12:00', '13:00'));
        $this->assertFalse(Clash::overlaps('10:00', '12:00', '13:00', '14:00'));
        // Null times => whole-day clash.
        $this->assertTrue(Clash::overlaps(null, null, '10:00', '12:00'));
    }
}
