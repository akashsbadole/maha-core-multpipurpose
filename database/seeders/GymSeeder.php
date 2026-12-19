<?php

namespace Database\Seeders;

use App\Gym\Services\MembershipService;
use App\Tenancy\TenantContext;
use Database\Seeders\Concerns\DemoSeederSupport;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/** Gym plans, memberships, freezes, check-ins, PT packs, classes and measurements. */
class GymSeeder extends Seeder
{
    public function run(): void
    {
        $tenant = app(TenantContext::class)->get() ?? throw new \RuntimeException('No active tenant for gym seeding.');
        $support = app(DemoSeederSupport::class);

        $planDefs = [
            ['name' => 'महीना', 'months' => 1, 'price' => 120000, 'joining' => 0, 'gst' => 18],
            ['name' => 'तीन महीने', 'months' => 3, 'price' => 320000, 'joining' => 50000, 'gst' => 18],
            ['name' => 'छह महीने', 'months' => 6, 'price' => 600000, 'joining' => 100000, 'gst' => 18],
            ['name' => 'सालाना', 'months' => 12, 'price' => 1100000, 'joining' => 150000, 'gst' => 18],
            ['name' => 'योग विशेष', 'months' => 3, 'price' => 240000, 'joining' => 0, 'gst' => 18],
        ];

        $plans = [];
        foreach ($planDefs as $i => $def) {
            $plans[] = $support->row('gym_plans', [
                'tenant_id' => $tenant->id,
                'name' => $def['name'],
                'duration_months' => $def['months'],
                'price_paise' => $def['price'],
                'joining_fee_paise' => $def['joining'],
                'gst_rate' => $def['gst'],
                'active' => true,
            ], 'gym_plan', "gym-plan-{$i}");
        }

        $members = [];
        for ($i = 1; $i <= 18; $i++) {
            $members[] = $support->party("जिम सदस्य $i", [
                'address' => "Flat $i, Demo Fitness Apartments, Mumbai - 400001",
                'phone' => '9850000'.str_pad((string) $i, 4, '0', STR_PAD_LEFT),
            ]);
        }

        // One current membership through the domain service (invoice + membership + optional payment).
        $serviceMembership = $support->withModel('gym_join', 'gym-join-1', fn () => app(MembershipService::class)->join(
            $members[0],
            \App\Gym\Models\Plan::find($plans[1]),
            today()->subDays(3)->toDateString(),
            0,
            'cash',
            $members[1],
            'Demo Trainer'
        ));

        $memberships = [$serviceMembership->id];
        for ($i = 1; $i < 18; $i++) {
            $start = today()->subDays(20 + ($i * 13) % 400);
            $planId = $plans[$i % count($plans)];
            $plan = DB::table('gym_plans')->where('id', $planId)->first();
            $end = today()->parse($start)->addMonthsNoOverflow((int) $plan->duration_months)->toDateString();
            if ($i % 7 === 0) {
                $end = today()->subDays(10 + ($i % 30))->toDateString(); // lapsed
            }

            $invoice = $support->invoice($members[$i], [
                ['description' => "{$plan->name} membership", 'qty' => 1, 'rate' => (string) $plan->price_paise, 'gst_rate' => (string) $plan->gst_rate, 'hsn_sac_code' => '9984'],
            ], [
                'issue_date' => $start,
                'due_date' => today()->addDays(30)->toDateString(),
                'notes' => 'Demo gym membership invoice',
            ], "gym-membership-invoice-{$i}");

            $memberships[] = $support->row('gym_memberships', [
                'tenant_id' => $tenant->id,
                'party_id' => $members[$i]->id,
                'plan_id' => $planId,
                'price_paise' => $plan->price_paise,
                'joining_fee_paise' => $i % 4 === 0 ? 100000 : 0,
                'gst_rate' => $plan->gst_rate,
                'start_on' => $start,
                'end_on' => $end,
                'frozen_days_total' => $i % 6 === 0 ? 7 : 0,
                'invoice_id' => $invoice->id,
                'referred_by_party_id' => $i % 5 === 0 ? $members[0]->id : null,
                'trainer_name' => $i % 3 === 0 ? 'Demo Trainer' : null,
            ], 'gym_membership', "gym-membership-{$i}");
        }

        foreach (array_slice($memberships, 0, 5) as $index => $membershipId) {
            $support->row('gym_freezes', [
                'tenant_id' => $tenant->id,
                'membership_id' => $membershipId,
                'from_on' => today()->subDays(20 + $index * 3)->toDateString(),
                'days' => 5 + $index,
            ], 'gym_freeze', "gym-freeze-{$index}");
        }

        // Check-ins on a handful of dates for active memberships.
        $checkinIndex = 0;
        foreach (array_slice($memberships, 0, 12) as $membershipId) {
            $membership = DB::table('gym_memberships')->where('id', $membershipId)->first();
            if ($membership === null) {
                continue;
            }

            for ($d = 1; $d <= 4; $d++) {
                $date = today()->subDays($d * 3)->toDateString();
                if ($date < $membership->start_on || $date > $membership->end_on) {
                    continue;
                }
                if (DB::table('gym_checkins')->where('tenant_id', $tenant->id)
                    ->where('membership_id', $membershipId)
                    ->where('checked_in_on', $date)->exists()) {
                    continue;
                }

                $support->row('gym_checkins', [
                    'tenant_id' => $tenant->id,
                    'membership_id' => $membershipId,
                    'checked_in_at' => today()->subDays($d * 3)->setTime(7 + ($d % 4), 15, 0)->toDateTimeString(),
                    'checked_in_on' => $date,
                ], 'gym_checkin', "gym-checkin-{$membershipId}-{$d}");

                $checkinIndex++;
            }
        }

        $ptPackIndex = 0;
        foreach (array_slice($members, 0, 5) as $i => $party) {
            $invoice = $support->invoice($party, [
                ['description' => 'Personal training pack', 'qty' => 1, 'rate' => '15000', 'gst_rate' => '18', 'hsn_sac_code' => '9984'],
            ], [
                'issue_date' => today()->subDays(15)->toDateString(),
                'notes' => 'Demo PT pack',
            ], "gym-pt-invoice-{$i}");

            $support->row('gym_pt_packs', [
                'tenant_id' => $tenant->id,
                'party_id' => $party->id,
                'name' => '8-session PT pack',
                'total_sessions' => 8,
                'sessions_used' => $i % 3,
                'price_paise' => 1500000,
                'invoice_id' => $invoice->id,
                'trainer_name' => 'Demo Trainer',
            ], 'gym_pt_pack', "gym-pt-pack-{$i}");
            $ptPackIndex++;
        }

        $classIds = [];
        foreach (['Morning Strength', 'Evening Yoga', 'Saturday Boxing'] as $i => $name) {
            $classIds[] = $support->row('gym_classes', [
                'tenant_id' => $tenant->id,
                'name' => $name,
                'schedule_text' => ['06:30', '18:00', '10:00'][$i],
                'capacity' => 20,
            ], 'gym_class', "gym-class-{$i}");
        }

        $bookingIndex = 0;
        foreach (array_slice($memberships, 0, 10) as $membershipId) {
            $support->row('gym_class_bookings', [
                'tenant_id' => $tenant->id,
                'class_id' => $classIds[$bookingIndex % count($classIds)],
                'membership_id' => $membershipId,
                'on_date' => today()->subDays($bookingIndex % 20)->toDateString(),
            ], 'gym_class_booking', "gym-class-booking-{$bookingIndex}");
            $bookingIndex++;
        }

        $measurementIndex = 0;
        foreach (array_slice($memberships, 0, 6) as $membershipId) {
            for ($j = 0; $j < 2; $j++) {
                $support->row('gym_measurements', [
                    'tenant_id' => $tenant->id,
                    'membership_id' => $membershipId,
                    'on_date' => today()->subDays(30 - $j * 20)->toDateString(),
                    'weight_kg' => 78 - $j * 2,
                    'height_cm' => 172,
                    'notes' => $j === 0 ? 'Demo baseline' : 'Demo follow-up',
                ], 'gym_measurement', "gym-measurement-{$membershipId}-{$j}");
                $measurementIndex++;
            }
        }
    }
}