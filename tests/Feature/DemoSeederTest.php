<?php

namespace Tests\Feature;

use App\Models\Tenant;
use Database\Seeders\DemoModuleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DemoSeederTest extends TestCase
{
    use RefreshDatabase;

    private const CORE_TABLES = [
        'tenants', 'users', 'parties', 'invoice_sequences', 'invoices', 'invoice_items',
        'invoice_adjustments', 'payments', 'payment_allocations', 'reminders', 'credit_notes',
        'credit_note_sequences', 'payables', 'payable_payments', 'payable_allocations',
        'support_tickets', 'support_replies', 'error_issues', 'catalogue_entries',
        'catalogue_enquiries', 'demo_seed_markers',
    ];

    private const MODULE_TABLES = [
        'retail_items', 'promises',
        'flats', 'charge_heads', 'bill_runs', 'maintenance_bills', 'complaints', 'notices',
        'products', 'batches', 'sale_lines', 'refills',
        'patients', 'appointments', 'visits',
        'coaching_teachers', 'coaching_batches', 'coaching_students', 'coaching_enrollments',
        'coaching_bills', 'coaching_attendance', 'coaching_tests', 'coaching_test_marks',
        'coaching_lectures', 'coaching_enquiries', 'coaching_notices', 'coaching_homework',
        'gym_plans', 'gym_memberships', 'gym_freezes', 'gym_checkins', 'gym_pt_packs',
        'gym_classes', 'gym_class_bookings', 'gym_measurements',
        'events_resources', 'events_bookings', 'events_quotes', 'events_quote_lines',
        'events_schedules', 'events_auspicious_dates', 'events_packages',
        'events_vendor_payments', 'events_checklist_items',
        'tailor_profiles', 'tailor_workers', 'tailor_orders', 'tailor_order_items',
        'tailor_settings', 'tailor_fabrics',
        'salon_services', 'salon_staff', 'salon_packages', 'salon_appointments', 'salon_lines',
        'salon_customer_notes', 'salon_settings', 'salon_job_cards', 'salon_products',
        'agri_seasons', 'agri_profiles', 'agri_products', 'agri_credit_sales',
        'agri_purchases', 'agri_targets', 'agri_advisories',
        'dairy_farmers', 'dairy_rate_charts', 'dairy_rate_lines', 'dairy_collections',
        'dairy_cycles', 'dairy_deductions', 'dairy_commodities', 'dairy_rates',
        'dairy_slips', 'dairy_share_ledger',
        'transport_vehicles', 'transport_drivers', 'transport_trips', 'transport_lr_sequences',
        'transport_lrs', 'transport_expenses', 'transport_vehicle_maintenance',
        'builder_projects', 'builder_budgets', 'builder_workers', 'builder_expenses',
        'builder_attendance', 'builder_stock_entries', 'builder_milestones',
        'builder_reports', 'builder_boq_items', 'builder_running_bills',
        'photo_packages', 'photo_crew', 'photo_bookings', 'photo_quotes',
        'photo_quote_lines', 'photo_assignments', 'photo_deliverables', 'photo_expenses',
        'photo_gear',
        'broker_leads', 'broker_properties', 'broker_lead_properties', 'broker_visits',
        'broker_deals', 'broker_rentals',
        'driving_courses', 'driving_students', 'driving_enrollments', 'driving_instructors',
        'driving_vehicles', 'driving_lessons', 'driving_lesson_attendances',
        'driving_license_milestones',
    ];

    private const MODULE_TABLES_BY_TYPE = [
        'retail' => ['retail_items', 'promises'],
        'society' => ['flats', 'charge_heads', 'bill_runs', 'maintenance_bills', 'complaints', 'notices'],
        'pharmacy' => ['products', 'batches', 'sale_lines', 'refills'],
        'clinic' => ['patients', 'appointments', 'visits'],
        'coaching' => [
            'coaching_teachers', 'coaching_batches', 'coaching_students', 'coaching_enrollments',
            'coaching_bills', 'coaching_attendance', 'coaching_tests', 'coaching_test_marks',
            'coaching_lectures', 'coaching_enquiries', 'coaching_notices', 'coaching_homework',
        ],
        'gym' => [
            'gym_plans', 'gym_memberships', 'gym_freezes', 'gym_checkins', 'gym_pt_packs',
            'gym_classes', 'gym_class_bookings', 'gym_measurements',
        ],
        'events' => [
            'events_resources', 'events_bookings', 'events_quotes', 'events_quote_lines',
            'events_schedules', 'events_auspicious_dates', 'events_packages',
            'events_vendor_payments', 'events_checklist_items',
        ],
        'tailor' => [
            'tailor_profiles', 'tailor_workers', 'tailor_orders', 'tailor_order_items',
            'tailor_settings', 'tailor_fabrics',
        ],
        'salon' => [
            'salon_services', 'salon_staff', 'salon_packages', 'salon_appointments', 'salon_lines',
            'salon_customer_notes', 'salon_settings', 'salon_job_cards', 'salon_products',
        ],
        'agri' => [
            'agri_seasons', 'agri_profiles', 'agri_products', 'agri_credit_sales',
            'agri_purchases', 'agri_targets', 'agri_advisories',
        ],
        'dairy' => [
            'dairy_farmers', 'dairy_rate_charts', 'dairy_rate_lines', 'dairy_collections',
            'dairy_cycles', 'dairy_deductions', 'dairy_commodities', 'dairy_rates',
            'dairy_slips', 'dairy_share_ledger',
        ],
        'transport' => [
            'transport_vehicles', 'transport_drivers', 'transport_trips', 'transport_lr_sequences',
            'transport_lrs', 'transport_expenses', 'transport_vehicle_maintenance',
        ],
        'builder' => [
            'builder_projects', 'builder_budgets', 'builder_workers', 'builder_expenses',
            'builder_attendance', 'builder_stock_entries', 'builder_milestones',
            'builder_reports', 'builder_boq_items', 'builder_running_bills',
        ],
        'photographer' => [
            'photo_packages', 'photo_crew', 'photo_bookings', 'photo_quotes',
            'photo_quote_lines', 'photo_assignments', 'photo_deliverables', 'photo_expenses',
            'photo_gear',
        ],
        'broker' => [
            'broker_leads', 'broker_properties', 'broker_lead_properties', 'broker_visits',
            'broker_deals', 'broker_rentals',
        ],
        'driving_school' => [
            'driving_courses', 'driving_students', 'driving_enrollments', 'driving_instructors',
            'driving_vehicles', 'driving_lessons', 'driving_lesson_attendances',
            'driving_license_milestones',
        ],
    ];

    public function test_incremental_demo_seed_is_stable_and_ledger_consistent(): void
    {
        $this->seed(DemoModuleSeeder::class);

        $first = $this->snapshot();
        $this->assertSame(17, $first['tenants']);
        $this->assertSame(54, $first['users']);
        $this->assertGreaterThan(0, $first['invoices']);
        $this->assertGreaterThan(0, $first['reminders']);

        $this->seed(DemoModuleSeeder::class);
        $second = $this->snapshot();

        $this->assertSame($first, $second, 'Re-running the demo seeder must not create duplicates.');
        $this->assertSame(0, DB::table('demo_seed_markers')->selectRaw('count(*) - count(distinct tenant_id || "|" || entity || "|" || seed_key) as duplicates')->first()->duplicates);

        foreach (DB::table('invoices')->select('tenant_id', 'number')->get() as $invoice) {
            $this->assertSame(1, DB::table('invoices')->where('tenant_id', $invoice->tenant_id)->where('number', $invoice->number)->count());
        }

        $this->assertLedgerConsistent();
        $this->assertModuleTablesPopulated();
    }

    public function test_reset_clears_only_demo_tenants(): void
    {
        $this->seed(DemoModuleSeeder::class);

        $acme = Tenant::create([
            'name' => 'Acme Non-Demo',
            'slug' => 'acme-non-demo',
            'business_type' => 'retail',
            'phone' => '919999999999',
        ]);

        $oldDemoIds = Tenant::where('slug', 'like', 'demo-%')->pluck('id')->all();
        $before = $this->snapshot();

        $this->artisan('demo:seed', ['--reset' => true])->assertExitCode(0);

        $this->assertDatabaseHas('tenants', ['id' => $acme->id, 'slug' => 'acme-non-demo']);
        $this->assertSame(17, Tenant::where('slug', 'like', 'demo-%')->count());
        $this->assertSame($before['users'], $this->snapshot()['users']);
        $this->assertGreaterThan(0, (int) DB::table('invoices')->whereIn('tenant_id', Tenant::where('slug', 'like', 'demo-%')->pluck('id')->all())->count());

        foreach (array_merge(self::MODULE_TABLES, ['invoices', 'payments', 'parties', 'users', 'reminders', 'demo_seed_markers']) as $table) {
            $this->assertSame(0, DB::table($table)->whereIn('tenant_id', $oldDemoIds)->count(), "Orphan rows left in {$table}.");
        }

        $this->assertModuleTablesPopulated();
        $this->assertLedgerConsistent();
    }

    private function snapshot(): array
    {
        $counts = [];
        foreach (array_merge(self::CORE_TABLES, self::MODULE_TABLES) as $table) {
            $counts[$table] = (int) DB::table($table)->count();
        }

        return $counts;
    }

    private function assertLedgerConsistent(): void
    {
        DB::table('invoices')->orderBy('id')->chunkById(500, function ($invoices): void {
            foreach ($invoices as $invoice) {
                $items = (int) DB::table('invoice_items')->where('invoice_id', $invoice->id)->sum('amount_paise');
                $itemsTax = (int) DB::table('invoice_items')->where('invoice_id', $invoice->id)->sum('tax_paise');
                $adjustments = (int) DB::table('invoice_adjustments')->where('invoice_id', $invoice->id)->sum('amount_paise');
                $allocated = (int) DB::table('payment_allocations')->where('invoice_id', $invoice->id)->sum('amount_paise');

                $this->assertSame((int) $invoice->subtotal_paise + (int) $invoice->tax_paise + $adjustments, (int) $invoice->total_paise, "Invoice {$invoice->number} total mismatch.");
                $this->assertLessThanOrEqual((int) $invoice->total_paise, (int) $invoice->paid_paise, "Invoice {$invoice->number} is overpaid.");
                $this->assertSame($allocated, (int) $invoice->paid_paise, "Invoice {$invoice->number} paid amount does not match allocations.");
                $this->assertSame($items, (int) $invoice->subtotal_paise, "Invoice {$invoice->number} item subtotal mismatch.");
                $this->assertSame($itemsTax, (int) $invoice->tax_paise, "Invoice {$invoice->number} item tax mismatch.");
            }
        });

        DB::table('payments')->orderBy('id')->chunkById(500, function ($payments): void {
            foreach ($payments as $payment) {
                $allocated = (int) DB::table('payment_allocations')->where('payment_id', $payment->id)->sum('amount_paise');
                $this->assertLessThanOrEqual((int) $payment->amount_paise, $allocated, "Payment {$payment->id} allocates more than it receives.");
            }
        });
    }

    private function assertModuleTablesPopulated(): void
    {
        $tenants = Tenant::where('slug', 'like', 'demo-%')->get();
        $this->assertCount(17, $tenants);

        foreach (self::MODULE_TABLES as $table) {
            $count = DB::table($table)->whereIn('tenant_id', $tenants->pluck('id')->all())->count();
            $this->assertGreaterThan(0, $count, "Expected demo rows in {$table}.");
        }

        foreach ($tenants as $tenant) {
            foreach (['users', 'parties', 'invoices', 'payments', 'reminders'] as $table) {
                $count = DB::table($table)->where('tenant_id', $tenant->id)->count();
                $this->assertGreaterThan(0, $count, "Expected demo {$table} for tenant {$tenant->slug}.");
            }

            if ($tenant->business_type === 'other') {
                continue;
            }

            $tables = self::MODULE_TABLES_BY_TYPE[$tenant->business_type] ?? [];
            $this->assertNotEmpty($tables, "No module tables defined for business type {$tenant->business_type}.");

            foreach ($tables as $table) {
                $count = DB::table($table)->where('tenant_id', $tenant->id)->count();
                $this->assertGreaterThan(0, $count, "Expected demo rows in {$table} for tenant {$tenant->slug}.");
            }
        }
    }
}