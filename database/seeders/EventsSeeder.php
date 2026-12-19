<?php

namespace Database\Seeders;

use App\Tenancy\TenantContext;
use Database\Seeders\Concerns\DemoSeederSupport;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/** Event resources, bookings, quotes, schedules, packages, vendors and checklists. */
class EventsSeeder extends Seeder
{
    public function run(): void
    {
        $tenant = app(TenantContext::class)->get() ?? throw new \RuntimeException('No active tenant for events seeding.');
        $support = app(DemoSeederSupport::class);

        $resources = [];
        foreach ([
            ['name' => 'मुख्य हॉल', 'kind' => 'hall', 'capacity' => 200],
            ['name' => 'बगीचा', 'kind' => 'lawn', 'capacity' => 120],
            ['name' => 'कॉन्फ्रेंस रूम', 'kind' => 'room', 'capacity' => 40],
            ['name' => 'संगीत कक्ष', 'kind' => 'room', 'capacity' => 30],
        ] as $i => $resource) {
            $resources[] = $support->row('events_resources', [
                'tenant_id' => $tenant->id,
                'name' => $resource['name'],
                'kind' => $resource['kind'],
                'capacity' => $resource['capacity'],
                'active' => true,
            ], 'events_resource', "events-resource-{$i}");
        }

        $clientParty = $support->party('श्री. विजय मेहता', ['address' => '14, Pink Street, Nashik - 422001']);
        $vendorParties = [
            $support->party('डेकोर सर्विस डेमो', ['address' => 'Vendor Unit 1, Demo Industrial Area, Pune - 411001']),
            $support->party('कैटरिंग डेमो', ['address' => 'Vendor Unit 2, Demo Industrial Area, Pune - 411001']),
        ];

        $bookingDefs = [
            ['title' => 'शादी', 'kind' => 'wedding', 'from' => today()->addDays(30), 'to' => today()->addDays(30), 'slot' => 'full_day', 'stage' => 'confirmed', 'deposit' => 5000000, 'received' => 5000000, 'retained' => 10],
            ['title' => 'रिसर्च आयोजन', 'kind' => 'corporate', 'from' => today()->addDays(10), 'to' => today()->addDays(10), 'slot' => 'morning', 'stage' => 'tentative', 'deposit' => 1000000, 'received' => 0, 'retained' => 0],
            ['title' => 'जन्मदिन', 'kind' => 'birthday', 'from' => today()->addDays(5), 'to' => today()->addDays(5), 'slot' => 'evening', 'stage' => 'completed', 'deposit' => 500000, 'received' => 500000, 'retained' => 0],
            ['title' => 'प्री-वेडिंग सेशन', 'kind' => 'pre_wedding', 'from' => today()->addDays(45), 'to' => today()->addDays(45), 'slot' => 'full_day', 'stage' => 'enquiry', 'deposit' => 0, 'received' => 0, 'retained' => 0],
            ['title' => 'सोसाइटी फ़ैसला', 'kind' => 'corporate', 'from' => today()->addDays(3), 'to' => today()->addDays(4), 'slot' => 'full_day', 'stage' => 'cancelled', 'deposit' => 250000, 'received' => 100000, 'retained' => 25],
            ['title' => 'पूजन', 'kind' => 'family', 'from' => today()->addDays(60), 'to' => today()->addDays(60), 'slot' => 'morning', 'stage' => 'confirmed', 'deposit' => 250000, 'received' => 250000, 'retained' => 0],
        ];

        $bookingIds = [];
        foreach ($bookingDefs as $i => $def) {
            $bookingId = $support->row('events_bookings', [
                'tenant_id' => $tenant->id,
                'party_id' => $clientParty->id,
                'resource_id' => $resources[$i % count($resources)],
                'title' => $def['title'],
                'event_kind' => $def['kind'],
                'date_from' => $def['from']->toDateString(),
                'date_to' => $def['to']->toDateString(),
                'slot' => $def['slot'],
                'stage' => $def['stage'],
                'hold_expires_on' => $def['stage'] === 'tentative' ? today()->addDays(3)->toDateString() : null,
                'deposit_paise' => $def['deposit'],
                'deposit_received_paise' => $def['received'],
                'retained_pct' => $def['retained'],
            ], 'events_booking', "events-booking-{$i}");
            $bookingIds[] = $bookingId;
        }

        // Quotes and lines for the active bookings.
        foreach ([0, 1, 3, 5] as $i) {
            $quoteId = $support->row('events_quotes', [
                'tenant_id' => $tenant->id,
                'booking_id' => $bookingIds[$i],
                'status' => $i === 3 ? 'draft' : 'sent',
            ], 'events_quote', "events-quote-{$i}");

            $support->row('events_quote_lines', [
                'tenant_id' => $tenant->id,
                'quote_id' => $quoteId,
                'description' => 'Hall and decor package',
                'qty' => 1,
                'rate_paise' => 8000000,
                'gst_rate' => '18',
            ], 'events_quote_line', "events-quote-line-{$i}-1");

            $support->row('events_quote_lines', [
                'tenant_id' => $tenant->id,
                'quote_id' => $quoteId,
                'description' => 'Catering (per plate)',
                'qty' => 100,
                'rate_paise' => 450000,
                'gst_rate' => '5',
            ], 'events_quote_line', "events-quote-line-{$i}-2");
        }

        // Schedules, including one linked invoice and one manual schedule.
        foreach ($bookingIds as $i => $bookingId) {
            $scheduleId = $support->row('events_schedules', [
                'tenant_id' => $tenant->id,
                'booking_id' => $bookingId,
                'due_on' => today()->subDays(5)->toDateString(),
                'amount_paise' => 2500000,
                'label' => 'Advance schedule',
            ], 'events_schedule', "events-schedule-{$i}");

            if ($i === 0) {
                $party = \App\Models\Party::find($clientParty->id);
                $invoice = $support->invoice($party, [
                    ['description' => 'Event advance', 'qty' => 1, 'rate' => '25000', 'gst_rate' => '18', 'hsn_sac_code' => '9984'],
                ], [
                    'issue_date' => today()->subDays(5)->toDateString(),
                    'due_date' => today()->addDays(25)->toDateString(),
                    'notes' => 'Demo event advance',
                ], 'events-invoice-0');

                DB::table('events_schedules')->where('id', $scheduleId)->update(['invoice_id' => $invoice->id]);
            }
        }

        // Auspicious dates, packages, vendor payments and checklist items.
        foreach (['शुभ मुहूर्त', 'विवाह मुहूर्त', 'पूजा मुहूर्त'] as $i => $label) {
            $support->row('events_auspicious_dates', [
                'tenant_id' => $tenant->id,
                'on_date' => today()->addDays(10 + $i * 7)->toDateString(),
                'label' => $label,
            ], 'events_auspicious', "events-auspicious-{$i}");
        }

        foreach ([['name' => 'प्यारा पैकेज', 'kind' => 'catering', 'price' => 600000, 'includes' => 'Food and refreshments'], ['name' => 'सजावट पैकेज', 'kind' => 'decor', 'price' => 4500000, 'includes' => 'Floral and lighting']] as $i => $def) {
            $support->row('events_packages', [
                'tenant_id' => $tenant->id,
                'name' => $def['name'],
                'kind' => $def['kind'],
                'price_paise' => $def['price'],
                'includes' => $def['includes'],
                'active' => true,
            ], 'events_package', "events-package-{$i}");
        }

        foreach ([0, 2] as $i) {
            $support->row('events_vendor_payments', [
                'tenant_id' => $tenant->id,
                'booking_id' => $bookingIds[$i],
                'vendor_party_id' => $vendorParties[$i % count($vendorParties)]->id,
                'label' => 'Vendor advance',
                'amount_paise' => 500000,
                'paid_on' => today()->subDays(3)->toDateString(),
            ], 'events_vendor_payment', "events-vendor-payment-{$i}");
        }

        foreach ($bookingIds as $i => $bookingId) {
            foreach ([['label' => 'Contract signed', 'done' => true], ['label' => 'Vendor confirmed', 'done' => $i !== 3]] as $j => $item) {
                $support->row('events_checklist_items', [
                    'tenant_id' => $tenant->id,
                    'booking_id' => $bookingId,
                    'label' => $item['label'],
                    'done' => $item['done'],
                    'done_at' => $item['done'] ? now()->subDays(2 + $j)->toDateTimeString() : null,
                ], 'events_checklist', "events-checklist-{$i}-{$j}");
            }
        }
    }
}