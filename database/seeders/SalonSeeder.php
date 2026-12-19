<?php

namespace Database\Seeders;

use App\Tenancy\TenantContext;
use Database\Seeders\Concerns\DemoSeederSupport;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/** Salon services, staff, packages, appointments, lines, notes, job cards and products. */
class SalonSeeder extends Seeder
{
    public function run(): void
    {
        $tenant = app(TenantContext::class)->get() ?? throw new \RuntimeException('No active tenant for salon seeding.');
        $support = app(DemoSeederSupport::class);

        $services = [];
        $serviceDefs = [];
        foreach ([
            ['Haircut', 30, 35000, 18], ['Hair colour', 90, 120000, 18], ['Facial', 60, 80000, 18],
            ['Waxing', 45, 60000, 18], ['Mehndi', 60, 45000, 18], ['Spa therapy', 90, 1500000, 18],
            ['Skin consultation', 30, 50000, 18], ['Threading', 30, 25000, 18],
        ] as $i => $def) {
            $serviceDefs[] = $def;
            $services[] = $support->row('salon_services', [
                'tenant_id' => $tenant->id,
                'name' => $def[0],
                'duration_minutes' => $def[1],
                'price_paise' => $def[2],
                'gst_rate' => $def[3],
                'active' => true,
            ], 'salon_service', "salon-service-{$i}");
        }

        $staff = [];
        foreach (['अनुका शेरे', 'ग. कुलकर्णी', 'न. जाधव', 'प. भोसले'] as $i => $name) {
            $staff[] = $support->row('salon_staff', [
                'tenant_id' => $tenant->id,
                'name' => $name,
                'phone' => '9870000'.str_pad((string) ($i + 1), 4, '0', STR_PAD_LEFT),
                'commission_pct' => 30 + $i * 5,
                'working_hours' => '09:00-21:00',
            ], 'salon_staff', "salon-staff-{$i}");
        }

        $support->row('salon_settings', [
            'tenant_id' => $tenant->id,
            'earn_points_per_rupee' => 1,
            'redeem_paise_per_point' => 1000000,
            'review_url' => 'https://demo.example.com/review',
        ], 'salon_settings', 'salon-settings-1');

        $products = [];
        foreach ([['Hair serum', 45000, 18, 12], ['Face pack', 32000, 18, 8], ['Bleach', 28000, 18, 5], ['Threading wax', 18000, 12, 20]] as $i => $def) {
            $products[] = $support->row('salon_products', [
                'tenant_id' => $tenant->id,
                'name' => $def[0],
                'price_paise' => $def[1],
                'gst_rate' => $def[2],
                'qty_in_stock' => $def[3],
                'active' => true,
            ], 'salon_product', "salon-product-{$i}");
        }

        $customers = [];
        for ($i = 1; $i <= 10; $i++) {
            $customers[] = $support->party("सालॉन ग्राहक $i", [
                'address' => "Flat $i, Demo Salon Apartments, Mumbai - 400001",
                'phone' => '9870010'.str_pad((string) $i, 4, '0', STR_PAD_LEFT),
            ]);
        }

        // Prepaid packages for three customers, with one partly used.
        foreach ([0, 1, 2] as $i) {
            $invoice = $support->invoice($customers[$i], [
                ['description' => 'Salon package', 'qty' => 1, 'rate' => '2000000', 'gst_rate' => '18', 'hsn_sac_code' => '9984'],
            ], [
                'issue_date' => today()->subDays(30)->toDateString(),
                'notes' => 'Demo prepaid package',
            ], "salon-package-invoice-{$i}");

            $support->row('salon_packages', [
                'tenant_id' => $tenant->id,
                'party_id' => $customers[$i]->id,
                'name' => '5-session beauty package',
                'total_sessions' => 5,
                'sessions_used' => $i === 0 ? 2 : 0,
                'price_paise' => 2000000,
                'invoice_id' => $invoice->id,
            ], 'salon_package', "salon-package-{$i}");
        }

        $appointmentDefs = [
            ['offset' => -20, 'hour' => 10, 'minute' => 0, 'status' => 'done', 'walkin' => false, 'staff' => 0],
            ['offset' => -12, 'hour' => 14, 'minute' => 30, 'status' => 'done', 'walkin' => true, 'staff' => 1],
            ['offset' => -6, 'hour' => 11, 'minute' => 0, 'status' => 'done', 'walkin' => false, 'staff' => 2],
            ['offset' => -3, 'hour' => 16, 'minute' => 0, 'status' => 'no_show', 'walkin' => false, 'staff' => 3],
            ['offset' => -1, 'hour' => 9, 'minute' => 30, 'status' => 'done', 'walkin' => false, 'staff' => 0],
            ['offset' => 0, 'hour' => 12, 'minute' => 0, 'status' => 'waiting', 'walkin' => true, 'staff' => 1],
            ['offset' => 1, 'hour' => 10, 'minute' => 30, 'status' => 'booked', 'walkin' => false, 'staff' => 2],
            ['offset' => 2, 'hour' => 15, 'minute' => 0, 'status' => 'booked', 'walkin' => false, 'staff' => 3],
            ['offset' => 3, 'hour' => 11, 'minute' => 0, 'status' => 'cancelled', 'walkin' => false, 'staff' => 0],
        ];

        $appointmentIds = [];
        foreach ($appointmentDefs as $i => $def) {
            $starts = today()->addDays($def['offset'])->setTime($def['hour'], $def['minute'], 0);
            $ends = $starts->copy()->addMinutes($serviceDefs[$i % count($serviceDefs)][1]);

            $appointmentIds[] = $support->row('salon_appointments', [
                'tenant_id' => $tenant->id,
                'party_id' => $customers[$i % count($customers)]->id,
                'staff_id' => $staff[$def['staff']],
                'starts_at' => $starts->toDateTimeString(),
                'ends_at' => $ends->toDateTimeString(),
                'status' => $def['status'],
                'walkin' => $def['walkin'],
                'queue_seq' => $def['walkin'] ? 1 : null,
                'notes' => 'Demo salon appointment.',
            ], 'salon_appointment', "salon-appointment-{$i}");
        }

        foreach ($appointmentIds as $i => $appointmentId) {
            $def = $appointmentDefs[$i];
            $support->row('salon_lines', [
                'tenant_id' => $tenant->id,
                'appointment_id' => $appointmentId,
                'service_id' => $services[$i % count($services)],
                'product_id' => $i % 4 === 0 ? $products[$i % count($products)] : null,
                'qty' => 1,
                'description' => $serviceDefs[$i % count($serviceDefs)][0].($i % 4 === 0 ? ' + product' : ''),
                'price_paise' => $serviceDefs[$i % count($serviceDefs)][2] + ($i % 4 === 0 ? 45000 : 0),
                'gst_rate' => $serviceDefs[$i % count($serviceDefs)][3],
                'staff_id' => $staff[$def['staff']],
                'prepaid_package_id' => $i % 3 === 0 ? (int) DB::table('salon_packages')->where('tenant_id', $tenant->id)->orderBy('id')->skip($i % 3)->value('id') : null,
            ], 'salon_line', "salon-line-{$i}");
        }

        $notes = [
            ['party' => 0, 'body' => 'Allergic to coconut oil; use fragrance-free products.', 'author' => $support->staffUser($tenant)->id],
            ['party' => 2, 'body' => 'Prefers evening slots and gentle exfoliation.', 'author' => $support->staffUser($tenant)->id],
            ['party' => 4, 'body' => 'Hair fall issue; follow up after 2 weeks.', 'author' => $support->ownerUser($tenant)->id],
            ['party' => 6, 'body' => 'Pregnant client; patch test before any service.', 'author' => null],
        ];

        foreach ($notes as $i => $note) {
            $support->row('salon_customer_notes', [
                'tenant_id' => $tenant->id,
                'party_id' => $customers[$note['party'] % count($customers)]->id,
                'body' => $note['body'],
                'author_id' => $note['author'],
            ], 'salon_customer_note', "salon-note-{$i}");
        }

        // Job cards: received, ready and delivered, with estimates and one invoice.
        $jobCardDefs = [
            ['party' => 3, 'desc' => 'Haircut and beard trim', 'received' => -5, 'estimate' => 80000, 'status' => 'delivered', 'warranty' => today()->addDays(90)],
            ['party' => 5, 'desc' => 'Facial and threading', 'received' => -2, 'estimate' => 120000, 'status' => 'ready', 'warranty' => today()->addDays(60)],
            ['party' => 7, 'desc' => 'Colour correction', 'received' => -1, 'estimate' => 250000, 'status' => 'received', 'warranty' => null],
        ];

        foreach ($jobCardDefs as $i => $def) {
            $invoice = null;
            if ($i === 0) {
                $invoice = $support->invoice($customers[$def['party']], [
                    ['description' => 'Job card services', 'qty' => 1, 'rate' => '80000', 'gst_rate' => '18', 'hsn_sac_code' => '9984'],
                ], [
                    'issue_date' => today()->subDays(5)->toDateString(),
                    'notes' => 'Demo salon job card invoice',
                ], "salon-job-invoice-{$i}");
            }

            $support->row('salon_job_cards', [
                'tenant_id' => $tenant->id,
                'party_id' => $customers[$def['party']]->id,
                'item_desc' => $def['desc'],
                'received_on' => today()->subDays(5 - $i)->toDateString(),
                'estimate_paise' => $def['estimate'],
                'approved_at' => now()->subDays(5 - $i)->toDateTimeString(),
                'warranty_until' => $def['warranty']?->toDateString(),
                'status' => $def['status'],
                'delivered_on' => $def['status'] === 'delivered' ? today()->subDays(1)->toDateString() : null,
                'invoice_id' => $invoice?->id,
            ], 'salon_job_card', "salon-job-card-{$i}");
        }
    }
}