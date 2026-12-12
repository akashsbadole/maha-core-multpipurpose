<?php

namespace Tests\Unit;

use App\Clinic\Support\AppointmentStatus;
use App\Clinic\Support\PatientAge;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class ClinicSupportTest extends TestCase
{
    public function test_status_transitions(): void
    {
        $this->assertTrue(AppointmentStatus::canTransition('booked', 'arrived'));
        $this->assertTrue(AppointmentStatus::canTransition('arrived', 'done'));
        $this->assertTrue(AppointmentStatus::canTransition('booked', 'no_show'));
        $this->assertSame(false, AppointmentStatus::canTransition('done', 'cancelled'));
        $this->assertSame(false, AppointmentStatus::canTransition('cancelled', 'arrived'));
        $this->assertSame(false, AppointmentStatus::canTransition('arrived', 'no_show'));
        $this->assertSame(false, AppointmentStatus::canTransition('bogus', 'done'));
    }

    public function test_only_open_appointments_can_be_consulted(): void
    {
        $this->assertTrue(AppointmentStatus::canConsult('booked'));
        $this->assertTrue(AppointmentStatus::canConsult('arrived'));
        foreach (['done', 'cancelled', 'no_show'] as $s) {
            $this->assertSame(false, AppointmentStatus::canConsult($s));
        }
    }

    public function test_age_and_birth_year(): void
    {
        $this->assertSame(1986, PatientAge::birthYearFromAge(40, 2026));
        $this->assertSame(40, PatientAge::ageFromBirthYear(1986, 2026));
        $this->assertNull(PatientAge::ageFromBirthYear(null, 2026));
        $this->assertSame(0, PatientAge::ageFromBirthYear(2027, 2026));

        $threw = false;
        try {
            PatientAge::birthYearFromAge(121, 2026);
        } catch (InvalidArgumentException) {
            $threw = true;
        }
        $this->assertTrue($threw);
    }
}
