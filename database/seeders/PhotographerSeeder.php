<?php

namespace Database\Seeders;

use App\Tenancy\TenantContext;
use Database\Seeders\Concerns\DemoSeederSupport;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/** Photo packages, crew, bookings, quotes, assignments, deliverables, expenses and gear. */
class PhotographerSeeder extends Seeder
{
    public function run(): void
    {
        $tenant = app(TenantContext::class)->get() ?? throw new \RuntimeException('No active tenant for photographer seeding.');
        $support = app(DemoSeederSupport::class);

        $packages = [];
        foreach ([['Wedding Package', 1500000, 18], ['Pre-wedding', 1200000, 18], ['Birthday', 500000, 18], ['Corporate event', 2500000, 18]] as $i => $def) {
            $packages[] = $support->row('photo_packages', [
                'tenant_id' => $tenant->id,
                'name' => $def[0],
                'price_paise' => $def[1],
                'includes' => 'Photographer, lighting and basic edits',
                'gst_rate' => $def[2],
                'active' => true,
            ], 'photo_package', "photo-package-{$i}");
        }

        $crew = [];
        foreach (['अ. शेटे', 'प. कदम', 'ग. भोसले', 'र. नाईं'] as $i => $name) {
            $crew[] = $support->row('photo_crew', [
                'tenant_id' => $tenant->id,
                'name' => $name,
                'phone' => '9880040'.str_pad((string) ($i + 1), 4, '0', STR_PAD_LEFT),
                'role_note' => ['Photographer', 'Assistant', 'Lightman', 'Editor'][$i],
            ], 'photo_crew', "photo-crew-{$i}");
        }

        $gear = [];
        foreach ([['Canon body', 'available', null], ['Lens kit', 'available', null], ['Lighting kit', 'maintenance', null], ['Gimbal', 'available', null]] as $i => $def) {
            $gear[] = $support->row('photo_gear', [
                'tenant_id' => $tenant->id,
                'name' => $def[0],
                'status' => $def[1],
                'assigned_booking_id' => $def[2],
                'note' => 'Demo gear',
            ], 'photo_gear', "photo-gear-{$i}");
        }

        $clients = [];
        for ($i = 1; $i <= 8; $i++) {
            $clients[] = $support->party("फोटो ग्राहक $i", [
                'address' => "Flat $i, Demo Photo Apartments, Pune - 411001",
                'phone' => '9880050'.str_pad((string) $i, 4, '0', STR_PAD_LEFT),
            ]);
        }

        $bookingDefs = [
            ['kind' => 'wedding', 'offset' => 30, 'stage' => 'confirmed', 'package' => 0],
            ['kind' => 'pre_wedding', 'offset' => 45, 'stage' => 'confirmed', 'package' => 1],
            ['kind' => 'birthday', 'offset' => 7, 'stage' => 'delivered', 'package' => 2],
            ['kind' => 'other', 'offset' => -10, 'stage' => 'delivered', 'package' => 2],
            ['kind' => 'wedding', 'offset' => 60, 'stage' => 'enquiry', 'package' => 0],
            ['kind' => 'corporate', 'offset' => 14, 'stage' => 'cancelled', 'package' => 3],
        ];

        $bookingIds = [];
        foreach ($bookingDefs as $i => $def) {
            $bookingId = $support->row('photo_bookings', [
                'tenant_id' => $tenant->id,
                'party_id' => $clients[$i % count($clients)]->id,
                'package_id' => $packages[$def['package']],
                'event_kind' => $def['kind'],
                'event_on' => today()->addDays($def['offset'])->toDateString(),
                'time_from' => '10:00:00',
                'time_to' => '16:00:00',
                'venue' => 'Demo Venue '.($i + 1),
                'stage' => $def['stage'],
                'gallery_url' => $def['stage'] === 'delivered' ? 'https://demo.example.com/gallery/'.$i : null,
                'approval_status' => $def['stage'] === 'delivered' ? 'approved' : null,
            ], 'photo_booking', "photo-booking-{$i}");
            $bookingIds[] = $bookingId;
        }

        foreach ([0, 1, 2] as $i) {
            $quoteId = $support->row('photo_quotes', [
                'tenant_id' => $tenant->id,
                'booking_id' => $bookingIds[$i],
                'status' => $i === 1 ? 'accepted' : 'sent',
            ], 'photo_quote', "photo-quote-{$i}");

            $support->row('photo_quote_lines', [
                'tenant_id' => $tenant->id,
                'quote_id' => $quoteId,
                'description' => 'Photo coverage and edits',
                'qty' => 1,
                'rate_paise' => 1000000 + $i * 200000,
                'gst_rate' => 18,
            ], 'photo_quote_line', "photo-quote-line-{$i}");
        }

        foreach ([0, 1, 2] as $i) {
            $invoice = $support->invoice($clients[$i % count($clients)], [
                ['description' => 'Photo booking package', 'qty' => 1, 'rate' => '1200000', 'gst_rate' => '18', 'hsn_sac_code' => '9984'],
            ], [
                'issue_date' => today()->subDays(10)->toDateString(),
                'notes' => 'Demo photo booking invoice',
            ], "photo-invoice-{$i}");

            DB::table('photo_bookings')->where('id', $bookingIds[$i])->update(['invoice_id' => $invoice->id]);
        }

        foreach ([0, 1, 2] as $i) {
            $support->row('photo_assignments', [
                'tenant_id' => $tenant->id,
                'booking_id' => $bookingIds[$i],
                'crew_id' => $crew[$i % count($crew)],
                'role' => ['Photographer', 'Assistant', 'Lightman'][$i],
                'payout_paise' => 80000 + $i * 40000,
            ], 'photo_assignment', "photo-assignment-{$i}");
        }

        $stageDefs = ['shortlist', 'edit', 'album_design', 'client_approval', 'print', 'delivered'];
        foreach ([2, 3] as $i) {
            foreach ($stageDefs as $j => $stage) {
                $support->row('photo_deliverables', [
                    'tenant_id' => $tenant->id,
                    'booking_id' => $bookingIds[$i],
                    'stage' => $stage,
                    'due_on' => today()->addDays(10 + $j)->toDateString(),
                    'done_on' => in_array($stage, ['shortlist', 'edit', 'album_design'], true) ? today()->subDays(5)->toDateString() : null,
                    'notes' => 'Demo deliverable',
                ], 'photo_deliverable', "photo-deliverable-{$i}-{$stage}");
            }
        }

        $vendor = $support->party('फोटो वेंडर डेमो', ['address' => 'Vendor Unit, Demo Market, Pune - 411001']);
        foreach ([0, 1] as $i) {
            $payable = $support->payable($vendor, 100000 + $i * 50000, today()->addDays(10)->toDateString(), null, 'Demo photo expense', "photo-payable-{$i}");

            $support->row('photo_expenses', [
                'tenant_id' => $tenant->id,
                'booking_id' => $bookingIds[$i],
                'label' => 'Studio and travel',
                'amount_paise' => 100000 + $i * 50000,
                'payable_id' => $payable->id,
                'spent_on' => today()->subDays(5)->toDateString(),
            ], 'photo_expense', "photo-expense-{$i}");
        }

        // Assign a gear item to the first delivered booking.
        DB::table('photo_gear')->where('id', $gear[0])->update([
            'status' => 'issued',
            'assigned_booking_id' => $bookingIds[3],
        ]);
    }
}