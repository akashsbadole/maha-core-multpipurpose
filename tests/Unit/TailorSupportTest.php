<?php

namespace Tests\Unit;

use App\Tailor\Support\Capacity;
use App\Tailor\Support\GarmentFields;
use PHPUnit\Framework\TestCase;

class TailorSupportTest extends TestCase
{
    public function test_garment_fields(): void
    {
        $this->assertContains('bust', GarmentFields::for('blouse'));
        $this->assertContains('chest', GarmentFields::for('kurta'));
        $this->assertSame([], GarmentFields::for('other'));
        $this->assertSame([], GarmentFields::for('unknown'));
    }

    public function test_capacity(): void
    {
        $this->assertFalse(Capacity::isOverloaded(10, 10));
        $this->assertTrue(Capacity::isOverloaded(11, 10));
    }
}
