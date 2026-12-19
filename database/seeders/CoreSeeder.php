<?php

namespace Database\Seeders;

use App\Models\Tenant;
use App\Tenancy\TenantContext;
use Database\Seeders\Concerns\DemoSeederSupport;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/** Core baseline for the tenant in the current TenantContext. */
class CoreSeeder extends Seeder
{
    public function run(): void
    {
        $tenant = app(TenantContext::class)->get() ?? throw new \RuntimeException('No active tenant for core seeding.');
        $support = app(DemoSeederSupport::class);

        $support->ensureTenant($tenant);
        $parties = $this->parties($support, $tenant);
        $this->invoices($support, $tenant, $parties);
        $this->moneyOut($support, $tenant, $parties);
        $this->support($support, $tenant);
        $this->reminders($support, $tenant);
        $this->catalogue($support, $tenant);
        $this->errors($support, $tenant);
    }

    /** @return array<int, \App\Models\Party> */
    private function parties(DemoSeederSupport $support, Tenant $tenant): array
    {
        $defs = [
            ['name' => 'रोख ग्राहक (Walk-in)', 'phone' => '9820000001', 'address' => 'Shop 1, Demo Market, Mumbai - 400001', 'gstin' => null, 'state' => null, 'opening' => 0],
            ['name' => 'श्री. पाटील स्टोअर्स', 'phone' => '9820000002', 'address' => '12, Market Road, Pune - 411001', 'gstin' => '29', 'state' => '29', 'opening' => 250000],
            ['name' => 'शिंदे किराणा', 'phone' => '9820000003', 'address' => '4, Flower Street, Nagpur - 440001', 'gstin' => '27', 'state' => '27', 'opening' => 0],
            ['name' => 'देशमुख हार्डवेअर', 'phone' => '9820000004', 'address' => '8, Station Road, Kolhapur - 415001', 'gstin' => null, 'state' => null, 'opening' => 0],
            ['name' => 'फामिली टाइम्स', 'phone' => '9820000005', 'address' => 'Flat 202, Demo Nagar, Thane - 400601', 'gstin' => null, 'state' => null, 'opening' => 50000],
            ['name' => 'कॉर्पोरेट ग्राहक', 'phone' => '9820000006', 'address' => 'B/9, Business District, Mumbai - 400002', 'gstin' => '27', 'state' => '27', 'opening' => 0],
            ['name' => 'स्टूडेंट स्रोत', 'phone' => '9820000007', 'address' => 'Hostel 3, Demo Campus, Pune - 411001', 'gstin' => null, 'state' => null, 'opening' => 0],
            ['name' => 'सिनर जीन', 'phone' => '9820000008', 'address' => '5, Old Port, Goa - 403001', 'gstin' => '29', 'state' => '29', 'opening' => 0],
            ['name' => 'हस्तियार सप्लाई', 'phone' => '9820000009', 'address' => '77, Industrial Area, Rajkot - 360001', 'gstin' => '27', 'state' => '27', 'opening' => 0],
            ['name' => 'दूरभाग ग्राहक', 'phone' => '9820000010', 'address' => '3, Lake Road, Bhopal - 462001', 'gstin' => '29', 'state' => '29', 'opening' => 120000],
        ];

        $parties = [];
        foreach ($defs as $i => $def) {
            $attributes = [
                'phone' => $def['phone'],
                'address' => $def['address'],
                'opening_balance_paise' => $def['opening'],
                'notes' => $i === 0 ? 'Counter customer; no GST registration.' : 'Demo ledger party.',
            ];
            if ($def['gstin'] !== null) {
                $attributes['gstin'] = $support->gstin($def['state']);
                $attributes['state_code'] = $def['state'];
            }

            $parties[] = $support->party($def['name'], $attributes);
        }

        return $parties;
    }

    /** @param array<int, \App\Models\Party> $parties */
    private function invoices(DemoSeederSupport $support, Tenant $tenant, array $parties): void
    {
        $catalog = [
            ['description' => 'तुकड़े मिठाई', 'qty' => 2, 'rate' => 180, 'gst' => 5, 'hsn' => '0710'],
            ['description' => 'अपार्टमेंट किराया (मासिक)', 'qty' => 1, 'rate' => 45000, 'gst' => 12, 'hsn' => '9951'],
            ['description' => 'हार्डवेअर सेट', 'qty' => 1, 'rate' => 3200, 'gst' => 18, 'hsn' => '8471'],
            ['description' => 'किराना सामान', 'qty' => 5, 'rate' => 240, 'gst' => 0, 'hsn' => '0401'],
            ['description' => 'कॉर्पोरेट सेवा शुल्क', 'qty' => 3, 'rate' => 1500, 'gst' => 18, 'hsn' => '9984'],
            ['description' => 'सिलाई और अल्टरेशन', 'qty' => 2, 'rate' => 650, 'gst' => 28, 'hsn' => '9999'],
            ['description' => 'ड्राइविंग लेसन', 'qty' => 4, 'rate' => 800, 'gst' => 18, 'hsn' => '9984'],
            ['description' => 'फिटनेस जॉइनिंग', 'qty' => 1, 'rate' => 5000, 'gst' => 18, 'hsn' => '9984'],
        ];

        $statuses = ['paid', 'paid', 'partial', 'unpaid', 'overdue', 'void'];
        $methods = ['cash', 'upi', 'bank', 'cheque'];

        foreach ($parties as $p => $party) {
            $count = 3 + ($p % 2);
            foreach (range(0, $count - 1) as $j) {
                $key = "core-invoice-{$p}-{$j}";
                $status = $statuses[($p + $j) % 6];
                $issue = today()->subDays(10 + (($p * 7 + $j * 11) % 120))->toDateString();
                $due = match ($status) {
                    'overdue' => today()->subDays(5 + (($p + $j) % 20))->toDateString(),
                    'void' => null,
                    default => today()->addDays(15 + (($p + $j) % 30))->toDateString(),
                };

                $lines = [];
                $picked = array_slice($catalog, ($p * 3 + $j) % count($catalog), 1 + (($p + $j) % 3));
                foreach ($picked as $i => $item) {
                    $lines[] = [
                        'description' => $item['description'],
                        'qty' => (string) $item['qty'],
                        'rate' => (string) ($item['rate'] * (1 + ($i % 2))),
                        'gst_rate' => (string) $item['gst'],
                        'hsn_sac_code' => $item['gst'] > 0 ? $item['hsn'] : null,
                    ];
                }

                $invoice = $support->invoice($party, $lines, [
                    'issue_date' => $issue,
                    'due_date' => $due,
                    'notes' => 'Demo invoice ' . ($status === 'void' ? '(voided)' : $status),
                    'tax_inclusive' => ($p + $j) % 4 === 0,
                ], $key);

                if ($status === 'void') {
                    app(\App\Services\InvoiceService::class)->void($invoice);
                    continue;
                }

                if ($status === 'paid' || $status === 'partial') {
                    $amount = $status === 'paid'
                        ? (int) $invoice->total_paise
                        : max(1, intdiv((int) $invoice->total_paise, 2));
                    $support->payment($party, $amount, [
                        'method' => $methods[($p + $j) % 4],
                        'paid_on' => today()->subDays(3 + (($p + $j) % 20))->toDateString(),
                        'reference' => 'DEMO-'.strtoupper(substr($tenant->slug, 0, 8)).'-'.($p + 1).'0'.($j + 1),
                        'notes' => 'Demo ' . $status . ' payment',
                    ], "core-payment-{$p}-{$j}", $invoice->id);
                }
            }
        }

        // A few unallocated advances and one discount / credit note per tenant.
        foreach (array_slice($parties, 0, 3) as $p => $party) {
            $support->payment($party, 15000 + ($p * 2500), [
                'method' => 'upi',
                'paid_on' => today()->subDays(7)->toDateString(),
                'reference' => 'DEMO-ADVANCE-'.($p + 1),
                'notes' => 'Demo advance',
            ], "core-advance-{$p}");
        }

        $partial = \App\Models\Invoice::where('party_id', $parties[1]->id)->where('status', \App\Models\Invoice::STATUS_PARTIAL)->orderByDesc('id')->first();
        if ($partial !== null) {
            $discount = max(1, intdiv((int) $partial->total_paise, 10));
            if ((int) $partial->total_paise - $discount >= (int) $partial->paid_paise
                && ! DB::table('invoice_adjustments')
                    ->where('invoice_id', $partial->id)
                    ->where('reason', 'discount')
                    ->where('notes', 'Demo loyalty discount')
                    ->exists()) {
                app(\App\Services\InvoiceService::class)->applyAdjustment($partial, -$discount, 'discount', 'Demo loyalty discount', $support->ownerUser($tenant)->id);
            }
        }

        $creditTarget = \App\Models\Invoice::where('party_id', $parties[2]->id)
            ->where('status', \App\Models\Invoice::STATUS_PARTIAL)
            ->whereColumn('total_paise', '>', 'paid_paise')
            ->orderByDesc('id')->first();
        if ($creditTarget !== null) {
            $due = (int) $creditTarget->duePaise();
            if ($due > 5000) {
                $support->creditNote($creditTarget, min(5000, intdiv($due, 2)), today()->subDays(2)->toDateString(), 'demo-return', "core-credit-note-{$creditTarget->id}");
            }
        }
    }

    /** @param array<int, \App\Models\Party> $parties */
    private function moneyOut(DemoSeederSupport $support, Tenant $tenant, array $parties): void
    {
        $vendor = $parties[4];
        $payable = $support->payable($vendor, 250000, today()->subDays(10)->toDateString(), null, 'Demo shop rent', 'core-payable-1');
        $support->payablePayment($vendor, 100000, [
            'method' => 'bank',
            'paid_on' => today()->subDays(5)->toDateString(),
            'reference' => 'DEMO-VENDOR-1',
            'notes' => 'Demo rent part-payment',
        ], 'core-payable-payment-1', $payable->id);

        $support->payable($parties[8], 75000, today()->addDays(15)->toDateString(), null, 'Demo utility bill', 'core-payable-2');
    }

    private function support(DemoSeederSupport $support, Tenant $tenant): void
    {
        $owner = $support->ownerUser($tenant);
        $staff = $support->staffUser($tenant);
        $admin = $support->adminUser();

        $ticket = $support->row('support_tickets', [
            'tenant_id' => $tenant->id,
            'created_by' => $staff->id,
            'subject' => 'Demo invoice not appearing in reports',
            'category' => 'billing',
            'priority' => 'normal',
            'status' => 'answered',
            'last_reply_at' => now()->subHours(3)->toDateTimeString(),
            'tenant_read_at' => now()->subHours(2)->toDateTimeString(),
            'admin_read_at' => now()->subHours(4)->toDateTimeString(),
            'closed_at' => null,
        ], 'support_ticket', "core-ticket-1");

        $support->row('support_replies', [
            'ticket_id' => $ticket,
            'author_type' => 'tenant',
            'user_id' => $staff->id,
            'body' => 'We raised the invoice yesterday but the report still shows it as unpaid.',
            'is_internal_note' => false,
        ], 'support_reply', 'core-ticket-1-tenant');

        $support->row('support_replies', [
            'ticket_id' => $ticket,
            'author_type' => 'admin',
            'user_id' => $admin->id,
            'body' => 'Please share the invoice number; we are checking the report filters.',
            'is_internal_note' => false,
        ], 'support_reply', 'core-ticket-1-admin');

        $closed = $support->row('support_tickets', [
            'tenant_id' => $tenant->id,
            'created_by' => $owner->id,
            'subject' => 'How do I register GSTIN in settings?',
            'category' => 'how_to',
            'priority' => 'low',
            'status' => 'closed',
            'last_reply_at' => now()->subDays(2)->toDateTimeString(),
            'tenant_read_at' => now()->subDays(2)->toDateTimeString(),
            'admin_read_at' => now()->subDays(3)->toDateTimeString(),
            'closed_at' => now()->subDays(2)->toDateTimeString(),
        ], 'support_ticket', 'core-ticket-2');

        $support->row('support_replies', [
            'ticket_id' => $closed,
            'author_type' => 'admin',
            'user_id' => $admin->id,
            'body' => 'Open Settings > Business and update the GSTIN; it is validated before invoices are issued.',
            'is_internal_note' => true,
        ], 'support_reply', 'core-ticket-2-internal');
    }

    private function reminders(DemoSeederSupport $support, Tenant $tenant): void
    {
        $overdue = \App\Models\Invoice::overdue()->with('party')->first();
        if ($overdue !== null) {
            $support->reminder(
                $overdue->party,
                $overdue->id,
                'whatsapp_link',
                'Demo reminder: invoice '.$overdue->number.' is overdue by '. \App\Support\Money::inr($overdue->duePaise()) . '. Please pay at your earliest convenience.',
                \App\Models\Reminder::STATUS_OPENED,
                null,
                'core-reminder-overdue'
            );
        }

        $partial = \App\Models\Invoice::where('status', \App\Models\Invoice::STATUS_PARTIAL)->with('party')->first();
        if ($partial !== null && ($overdue === null || $partial->id !== $overdue->id)) {
            $support->reminder(
                $partial->party,
                $partial->id,
                'whatsapp_api',
                'Demo reminder: a partial payment has been received; the remaining balance is due.',
                \App\Models\Reminder::STATUS_SENT,
                now()->subDay()->toDateTimeString(),
                'core-reminder-partial'
            );
        }
    }

    private function catalogue(DemoSeederSupport $support, Tenant $tenant): void
    {
        $entry = $support->row('catalogue_entries', [
            'tenant_id' => $tenant->id,
            'profile_name' => 'Demo Business Profile',
            'company_name' => $tenant->name,
            'url' => 'https://demo.example.com/'.$tenant->slug,
            'description' => 'A representative product from the demo catalogue.',
            'price_paise' => 125000,
            'photo_path' => null,
            'is_active' => true,
            'sort_order' => 1,
        ], 'catalogue_entry', "core-catalogue-1");

        $support->row('catalogue_entries', [
            'tenant_id' => $tenant->id,
            'profile_name' => 'Demo Business Profile',
            'company_name' => $tenant->name,
            'url' => 'https://demo.example.com/'.$tenant->slug.'/services',
            'description' => 'A service listing for catalogue enquiries.',
            'price_paise' => 75000,
            'photo_path' => null,
            'is_active' => true,
            'sort_order' => 2,
        ], 'catalogue_entry', 'core-catalogue-2');

        $support->row('catalogue_enquiries', [
            'tenant_id' => $tenant->id,
            'catalogue_entry_id' => $entry,
            'entry_title' => 'Demo product enquiry',
            'source' => 'public_form',
            'kind' => 'enquiry',
            'name' => 'अनाम जानने वाला',
            'phone' => '9820000099',
            'message' => 'Is this available in bulk?',
            'status' => 'follow_up',
            'follow_up_on' => today()->addDays(2)->toDateString(),
            'party_id' => null,
            'notes' => 'Demo public enquiry.',
        ], 'catalogue_enquiry', 'core-enquiry-1');

        $support->row('catalogue_enquiries', [
            'tenant_id' => $tenant->id,
            'catalogue_entry_id' => null,
            'entry_title' => 'General demo message',
            'source' => 'manual',
            'kind' => 'message',
            'name' => 'Demo Follow-up',
            'phone' => '9820000098',
            'message' => 'Called back after the catalogue visit.',
            'status' => 'converted',
            'follow_up_on' => today()->toDateString(),
            'party_id' => $support->party('फामिली टाइमズ')->id,
            'notes' => 'Converted to a demo party.',
        ], 'catalogue_enquiry', 'core-enquiry-2');
    }

    private function errors(DemoSeederSupport $support, Tenant $tenant): void
    {
        $fingerprint = sha1($tenant->slug.'-demo-error');
        $exists = DB::table('error_issues')->where('fingerprint', $fingerprint)->exists();
        if ($exists) {
            return;
        }

        DB::table('error_issues')->insert([
            'fingerprint' => $fingerprint,
            'exception_class' => \RuntimeException::class,
            'message' => 'Demo error issue for verifying the support/error list.',
            'context' => json_encode(['tenant' => $tenant->slug, 'demo' => true]),
            'trace' => json_encode(['demo' => true]),
            'status' => 'unresolved',
            'occurrences' => 1,
            'first_seen_at' => now()->subDay(),
            'last_seen_at' => now(),
            'last_tenant_id' => $tenant->id,
            'last_user_id' => $support->staffUser($tenant)->id,
            'route_name' => 'demo.error',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}