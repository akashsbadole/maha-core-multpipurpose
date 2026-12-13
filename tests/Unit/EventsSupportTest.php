<?php

namespace Tests\Unit;

use App\Events\Support\SlotOverlap;
use PHPUnit\Framework\TestCase;

class EventsSupportTest extends TestCase
{
    public function test_same_slot_same_day_overlaps(): void
    {
        $this->assertTrue(SlotOverlap::overlaps('2026-12-20', '2026-12-20', 'morning', '2026-12-20', '2026-12-20', 'morning'));
    }

    public function test_different_slots_same_day_do_not(): void
    {
        $this->assertFalse(SlotOverlap::overlaps('2026-12-20', '2026-12-20', 'morning', '2026-12-20', '2026-12-20', 'evening'));
    }

    public function test_full_day_clashes_with_any_slot(): void
    {
        $this->assertTrue(SlotOverlap::overlaps('2026-12-20', '2026-12-20', 'full_day', '2026-12-20', '2026-12-20', 'evening'));
    }

    public function test_multi_day_range_intersects(): void
    {
        $this->assertTrue(SlotOverlap::overlaps('2026-12-20', '2026-12-22', 'morning', '2026-12-22', '2026-12-22', 'morning'));
        $this->assertFalse(SlotOverlap::overlaps('2026-12-20', '2026-12-22', 'morning', '2026-12-23', '2026-12-23', 'morning'));
    }
}
