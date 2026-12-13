<?php

namespace Tests\Unit;

use App\Coaching\Support\ProRata;
use App\Coaching\Support\Rank;
use App\Coaching\Support\StudentCsv;
use PHPUnit\Framework\TestCase;

class CoachingSupportTest extends TestCase
{
    public function test_pro_rata(): void
    {
        $this->assertSame(31, ProRata::overlapDays('2026-12', '2026-11-15', null));
        $this->assertSame(16, ProRata::overlapDays('2026-12', '2026-12-16', null));
        $this->assertSame(51613, ProRata::feeFor(100000, '2026-12', '2026-12-16', null));
        $this->assertSame(100000, ProRata::feeFor(100000, '2026-12', '2026-12-01', '2026-12-31'));
        $this->assertSame(0, ProRata::feeFor(100000, '2026-12', '2027-01-01', null));
    }

    public function test_rank_competition(): void
    {
        $this->assertSame([1 => 1, 2 => 2, 3 => 2, 4 => 4], Rank::ranks([1 => 45, 2 => 40, 3 => 40, 4 => 30]));
    }

    public function test_csv_parse(): void
    {
        $r = StudentCsv::parse("Asha\t9822012345\t9th\tBatch A\nOnlyOne\n");
        $this->assertCount(1, $r['rows']);
        $this->assertCount(1, $r['errors']);
        $this->assertSame('919822012345', $r['rows'][0]['phone']);
    }
}
