<?php

namespace Tests\Unit;

use App\Transport\Support\Aging;
use App\Transport\Support\DocExpiry;
use PHPUnit\Framework\TestCase;

class TransportSupportTest extends TestCase
{
    public function test_aging_buckets(): void
    {
        $this->assertSame('0-30', Aging::bucket(0));
        $this->assertSame('0-30', Aging::bucket(30));
        $this->assertSame('31-60', Aging::bucket(31));
        $this->assertSame('61-90', Aging::bucket(90));
        $this->assertSame('90+', Aging::bucket(91));
    }

    public function test_doc_expiry_window(): void
    {
        $rows = DocExpiry::alerts([
            ['id' => 1, 'registration' => 'X', 'insurance_on' => '2026-01-01', 'fitness_on' => '2027-06-01', 'permit_on' => null, 'puc_on' => null],
        ], '2026-01-15');
        $this->assertCount(1, $rows);
        $this->assertSame('expired', $rows[0]['status']);
    }
}
