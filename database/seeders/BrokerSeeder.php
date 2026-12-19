<?php

namespace Database\Seeders;

use App\Tenancy\TenantContext;
use Database\Seeders\Concerns\DemoSeederSupport;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/** Broker leads, properties, matches, visits, deals/commissions and managed rentals. */
class BrokerSeeder extends Seeder
{
    public function run(): void
    {
        $tenant = app(TenantContext::class)->get() ?? throw new \RuntimeException('No active tenant for broker seeding.');
        $support = app(DemoSeederSupport::class);

        $leads = [];
        $leadDefs = [
            ['name' => 'नया लीड', 'phone' => '9880060001', 'source' => 'Google', 'intent' => 'buy', 'stage' => 'new', 'follow' => today()->addDays(2)],
            ['name' => 'संपर्क किया', 'phone' => '9880060002', 'source' => 'Walk-in', 'intent' => 'buy', 'stage' => 'contacted', 'follow' => today()->subDays(1)],
            ['name' => 'विज़िट निर्धारित', 'phone' => '9880060003', 'source' => 'Referral', 'intent' => 'rent', 'stage' => 'visit_scheduled', 'follow' => today()->addDays(3)],
            ['name' => 'विज़िट हुआ', 'phone' => '9880060004', 'source' => 'Instagram', 'intent' => 'buy', 'stage' => 'visited', 'follow' => today()->addDays(5)],
            ['name' => 'बातचीत', 'phone' => '9880060005', 'source' => 'Walk-in', 'intent' => 'buy', 'stage' => 'negotiation', 'follow' => today()->subDays(2)],
            ['name' => 'बंद', 'phone' => '9880060006', 'source' => 'Google', 'intent' => 'buy', 'stage' => 'closed', 'follow' => null],
            ['name' => 'खो गया', 'phone' => '9880060007', 'source' => 'Walk-in', 'intent' => 'rent', 'stage' => 'lost', 'follow' => null],
            ['name' => 'डुप्लीकेस की चेतावनी', 'phone' => '9880060001', 'source' => 'Google', 'intent' => 'buy', 'stage' => 'new', 'follow' => today()->addDays(4)],
        ];

        foreach ($leadDefs as $i => $def) {
            $leads[] = $support->row('broker_leads', [
                'tenant_id' => $tenant->id,
                'name' => $def['name'],
                'phone' => $def['phone'],
                'source' => $def['source'],
                'intent' => $def['intent'],
                'budget_min_paise' => 50000000,
                'budget_max_paise' => 120000000,
                'locality' => 'Demo Locality '.($i % 4),
                'bhk' => ['2 BHK', '3 BHK'][$i % 2],
                'stage' => $def['stage'],
                'lost_reason' => $def['stage'] === 'lost' ? 'Budget mismatch' : null,
                'next_follow_up_on' => $def['follow']?->toDateString(),
                'assigned_agent' => 'Demo Agent',
            ], 'broker_lead', "broker-lead-{$i}");
        }

        $properties = [];
        $propertyDefs = [
            ['title' => 'Demo 2 BHK Apartment', 'kind' => 'sale', 'price' => 85000000, 'status' => 'available'],
            ['title' => 'Demo 3 BHK Villa', 'kind' => 'sale', 'price' => 120000000, 'status' => 'under_offer'],
            ['title' => 'Demo 2 BHK Flat for Rent', 'kind' => 'rent', 'price' => 5000000, 'status' => 'available'],
            ['title' => 'Demo Shop', 'kind' => 'sale', 'price' => 45000000, 'status' => 'closed'],
        ];

        foreach ($propertyDefs as $i => $def) {
            $properties[] = $support->row('broker_properties', [
                'tenant_id' => $tenant->id,
                'owner_name' => "मालिक $i",
                'owner_phone' => '9880070'.str_pad((string) ($i + 1), 4, '0', STR_PAD_LEFT),
                'title' => $def['title'],
                'locality' => 'Demo Locality '.($i % 3),
                'bhk' => $def['kind'] === 'rent' ? '1 RK' : '2 BHK',
                'size_sqft' => 800 + $i * 100,
                'price_paise' => $def['price'],
                'kind' => $def['kind'],
                'status' => $def['status'],
            ], 'broker_property', "broker-property-{$i}");
        }

        foreach ([[0, 0], [0, 1], [1, 2], [2, 3], [3, 0]] as [$leadIndex, $propertyIndex]) {
            $support->row('broker_lead_properties', [
                'tenant_id' => $tenant->id,
                'lead_id' => $leads[$leadIndex],
                'property_id' => $properties[$propertyIndex],
            ], 'broker_lead_property', "broker-match-{$leadIndex}-{$propertyIndex}");
        }

        foreach ([0, 2, 4] as $i) {
            $support->row('broker_visits', [
                'tenant_id' => $tenant->id,
                'lead_id' => $leads[$i],
                'property_id' => $properties[$i % count($properties)],
                'scheduled_at' => today()->addDays(3 + $i)->setTime(11, 0, 0)->toDateTimeString(),
                'visited_at' => $i === 2 ? today()->subDays(2)->setTime(11, 0, 0)->toDateTimeString() : null,
                'feedback' => $i === 2 ? 'Demo visit feedback: interested.' : null,
            ], 'broker_visit', "broker-visit-{$i}");
        }

        $payer = $support->party('डेमो कमीशन भुगतानकर्ता', ['address' => 'Payer House, Demo Nagar, Pune - 411001']);
        $dealDefs = [
            ['lead' => 4, 'property' => 1, 'pct' => 2, 'amount' => 2400000, 'due' => today()->addDays(15)],
            ['lead' => 0, 'property' => 0, 'pct' => 1.5, 'amount' => 1275000, 'due' => today()->subDays(5)],
            ['lead' => 2, 'property' => 2, 'pct' => 3, 'amount' => 150000, 'due' => today()->addDays(30)],
        ];

        foreach ($dealDefs as $i => $def) {
            $invoice = $support->invoice($payer, [
                ['description' => 'Broker commission', 'qty' => 1, 'rate' => (string) $def['amount'], 'gst_rate' => '18', 'hsn_sac_code' => '9984'],
            ], [
                'issue_date' => today()->subDays(10)->toDateString(),
                'due_date' => $def['due']->toDateString(),
                'notes' => 'Demo broker commission invoice',
            ], "broker-deal-invoice-{$i}");

            $support->row('broker_deals', [
                'tenant_id' => $tenant->id,
                'lead_id' => $leads[$def['lead']],
                'property_id' => $properties[$def['property']],
                'party_id' => $payer->id,
                'commission_pct' => $def['pct'],
                'commission_paise' => $def['amount'],
                'gst_rate' => 18,
                'due_on' => $def['due']->toDateString(),
                'invoice_id' => $invoice->id,
            ], 'broker_deal', "broker-deal-{$i}");
        }

        $tenantParty = $support->party('डेमो किरायादार', ['address' => 'Tenant House, Demo Nagar, Pune - 411001']);
        $support->row('broker_rentals', [
            'tenant_id' => $tenant->id,
            'property_id' => $properties[2],
            'tenant_party_id' => $tenantParty->id,
            'monthly_rent_paise' => 5000000,
            'gst_rate' => 12,
            'due_day' => 5,
            'starts_on' => today()->subDays(60)->toDateString(),
            'last_paid_on' => today()->subDays(40)->toDateString(),
            'active' => true,
        ], 'broker_rental', 'broker-rental-1');

        $support->row('broker_rentals', [
            'tenant_id' => $tenant->id,
            'property_id' => $properties[0],
            'tenant_party_id' => $tenantParty->id,
            'monthly_rent_paise' => 4000000,
            'gst_rate' => 12,
            'due_day' => 7,
            'starts_on' => today()->subDays(30)->toDateString(),
            'last_paid_on' => null,
            'active' => false,
        ], 'broker_rental', 'broker-rental-2');
    }
}