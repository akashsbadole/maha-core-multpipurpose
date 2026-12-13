<?php

namespace Tests\Unit;

use App\Gym\Support\MembershipDates;
use PHPUnit\Framework\TestCase;

class GymSupportTest extends TestCase
{
    public function test_end_date_clamps_overflow(): void
    {
        $this->assertSame('2026-02-28', MembershipDates::endDate('2026-01-31', 1)->toDateString());
        $this->assertSame('2027-01-31', MembershipDates::endDate('2026-01-31', 12)->toDateString());
    }

    public function test_renewal_start_early_vs_lapsed(): void
    {
        $this->assertSame('2027-01-02', MembershipDates::renewalStart('2027-01-01', '2026-12-10')->toDateString());
        $this->assertSame('2026-03-15', MembershipDates::renewalStart('2026-02-01', '2026-03-15')->toDateString());
    }

    public function test_birthday_within_week(): void
    {
        $this->assertTrue(MembershipDates::isBirthdayWithin('1990-12-25', '2026-12-20', 7));
        $this->assertFalse(MembershipDates::isBirthdayWithin('1990-12-25', '2026-12-01', 7));
    }
}
