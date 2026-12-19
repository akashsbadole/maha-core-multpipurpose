<?php

namespace Database\Seeders;

use App\Clinic\Services\ConsultationService;
use App\Clinic\Support\AppointmentStatus;
use App\Tenancy\TenantContext;
use Database\Seeders\Concerns\DemoSeederSupport;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/** Clinic patients, token appointments, visits, follow-ups and invoice links. */
class ClinicSeeder extends Seeder
{
    public function run(): void
    {
        $tenant = app(TenantContext::class)->get() ?? throw new \RuntimeException('No active tenant for clinic seeding.');
        $support = app(DemoSeederSupport::class);

        $names = [
            'रोगी 1', 'रोगी 2', 'रोगी 3', 'रोगी 4', 'रोगी 5', 'रोगी 6',
            'रोगी 7', 'रोगी 8', 'रोगी 9', 'रोगी 10', 'रोगी 11', 'रोगी 12',
        ];
        $patients = [];

        foreach ($names as $i => $name) {
            $party = $support->party($name, [
                'address' => "Flat ".($i + 1).", Demo Clinic Housing, Pune - 411001",
                'phone' => '9830000'.str_pad((string) ($i + 1), 4, '0', STR_PAD_LEFT),
            ]);
            $patients[] = $support->row('patients', [
                'tenant_id' => $tenant->id,
                'party_id' => $party->id,
                'birth_year' => 1950 + ($i % 45),
                'sex' => ['male', 'female', 'other'][$i % 3],
                'allergies' => match (true) {
                    $i % 5 === 0 => 'Penicillin',
                    $i % 7 === 0 => 'Sulphites',
                    default => null,
                },
            ], 'patient', "clinic-patient-{$i}");
        }

        $appointments = [];
        $slots = [
            ['date' => today()->subDays(25), 'time' => '09:30', 'status' => 'done', 'reason' => 'फेफड़ों की जांच'],
            ['date' => today()->subDays(18), 'time' => '10:15', 'status' => 'done', 'reason' => 'पीठ का दर्द'],
            ['date' => today()->subDays(12), 'time' => '11:00', 'status' => 'done', 'reason' => 'उल्टी/दस्त'],
            ['date' => today()->subDays(8), 'time' => '16:45', 'status' => 'no_show', 'reason' => 'टीका'],
            ['date' => today()->subDays(5), 'time' => '09:00', 'status' => 'cancelled', 'reason' => 'परामर्श'],
            ['date' => today()->subDays(3), 'time' => '12:30', 'status' => 'done', 'reason' => 'एलर्जी'],
            ['date' => today()->subDays(2), 'time' => '15:30', 'status' => 'booked', 'reason' => 'दवा समीक्षा'],
            ['date' => today()->subDays(1), 'time' => '17:15', 'status' => 'done', 'reason' => 'चेहरे की जांच'],
            ['date' => today(), 'time' => '09:45', 'status' => 'booked', 'reason' => 'नियमित जांच'],
            ['date' => today(), 'time' => '11:30', 'status' => 'arrived', 'reason' => 'दवा की समीक्षा'],
            ['date' => today()->addDays(3), 'time' => '10:00', 'status' => 'booked', 'reason' => 'फॉलो-अप'],
            ['date' => today()->addDays(7), 'time' => '18:00', 'status' => 'booked', 'reason' => 'टीका'],
            ['date' => today()->addDays(12), 'time' => '15:00', 'status' => 'booked', 'reason' => 'सामान्य जांच'],
        ];

        foreach ($slots as $i => $slot) {
            $appointments[] = $support->row('appointments', [
                'tenant_id' => $tenant->id,
                'patient_id' => $patients[$i % count($patients)],
                'appointment_date' => $slot['date']->toDateString(),
                'time' => $slot['time'],
                'token' => $i + 1,
                'status' => $slot['status'],
                'reason' => $slot['reason'],
                'reminded_at' => in_array($slot['status'], ['booked', 'arrived'], true) ? now()->subDays(1)->toDateTimeString() : null,
            ], 'appointment', "clinic-appointment-{$i}");
        }

        $service = app(ConsultationService::class);
        $completed = 0;
        foreach ($appointments as $appointmentId) {
            $appointment = DB::table('appointments')->where('id', $appointmentId)->first();
            if ($appointment === null || ! in_array($appointment->status, ['booked', 'arrived'], true)) {
                continue;
            }
            if (\Carbon\Carbon::parse($appointment->appointment_date)->gt(today())) {
                continue;
            }

            $service->complete(
                \App\Clinic\Models\Appointment::findOrFail($appointmentId),
                [
                    'complaints' => 'Demo consultation complaints.',
                    'diagnosis' => 'Demo clinical impression.',
                    'prescription' => 'Demo prescription notes.',
                    'advice' => 'Rest and follow up if symptoms persist.',
                    'follow_up_on' => today()->addDays(7)->toDateString(),
                ],
                30000 + ($completed % 4) * 15000,
                $completed % 3 === 2 ? 'unpaid' : 'cash',
                'Demo consultation fee',
                '12'
            );

            $completed++;
            if ($completed >= 3) {
                break;
            }
        }

        // Historical visits for the remaining past done appointments, with optional invoices.
        $visitIndex = 0;
        foreach ($appointments as $appointmentId) {
            $appointment = DB::table('appointments')->where('id', $appointmentId)->first();
            if ($appointment === null || $appointment->status !== 'done') {
                continue;
            }
            if (DB::table('visits')->where('appointment_id', $appointmentId)->exists()) {
                continue;
            }

            $invoice = null;
            if ($visitIndex % 3 === 0) {
                $patient = DB::table('patients')->where('id', $appointment->patient_id)->first();
                $party = $patient !== null ? \App\Models\Party::find($patient->party_id) : null;
                if ($party !== null) {
                    $invoice = $support->invoice($party, [
                        ['description' => 'Demo consultation fee', 'qty' => 1, 'rate' => '300', 'gst_rate' => '12', 'hsn_sac_code' => '9999'],
                    ], [
                        'issue_date' => today()->subDays(3)->toDateString(),
                        'notes' => 'Demo clinic visit invoice',
                    ], "clinic-visit-invoice-{$visitIndex}");
                }
            }

            $support->row('visits', [
                'tenant_id' => $tenant->id,
                'patient_id' => $appointment->patient_id,
                'appointment_id' => $appointmentId,
                'visited_on' => $appointment->appointment_date,
                'complaints' => 'Demo historical complaint.',
                'diagnosis' => 'Demo historical diagnosis.',
                'prescription' => 'Demo historical prescription.',
                'advice' => 'Follow up as needed.',
                'follow_up_on' => $visitIndex % 4 === 0 ? today()->subDays(2)->toDateString() : null,
                'follow_up_status' => $visitIndex % 4 === 0 ? 'pending' : null,
                'fee_paise' => 30000,
                'invoice_id' => $invoice?->id,
            ], 'visit', "clinic-visit-{$visitIndex}");

            $visitIndex++;
        }
    }
}