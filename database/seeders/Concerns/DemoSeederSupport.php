<?php

namespace Database\Seeders\Concerns;

use App\Models\CreditNote;
use App\Models\Invoice;
use App\Models\Party;
use App\Models\Payable;
use App\Models\PayablePayment;
use App\Models\Tenant;
use App\Models\User;
use App\Services\CreditNoteService;
use App\Services\InvoiceService;
use App\Services\PayableService;
use App\Services\PaymentService;
use App\Support\Gstin;
use App\Tenancy\TenantContext;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Shared helpers for idempotent, reset-aware demo data. */
class DemoSeederSupport
{
    public function __construct(private readonly TenantContext $context)
    {
    }

    public function tenant(string $slug): Tenant
    {
        return Tenant::where('slug', $slug)->firstOrFail();
    }

    /** Deterministic, checksum-valid GSTIN for an Indian state code. */
    public function gstin(string $state = '27'): string
    {
        $chars = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $first14 = $state.'ABCDE1234F1Z';

        for ($i = 0; $i < 36; $i++) {
            $candidate = $first14.$chars[$i];
            if (Gstin::isValid($candidate)) {
                return $candidate;
            }
        }

        throw new \RuntimeException('Unable to generate a valid GSTIN.');
    }

    public function ensureTenant(Tenant $tenant, string $gstinState = '27', bool $catalogue = true): Tenant
    {
        $tenant->fill([
            'gstin' => $this->gstin($gstinState),
            'address' => 'Plot 12, Demo Business Park, Andheri East, Mumbai - 400059',
            'invoice_prefix' => 'DMY',
            'plan' => 'trial',
            'trial_ends_at' => now()->addDays(30),
            'is_active' => true,
            'catalog_published' => $catalogue,
        ])->save();

        return $tenant->fresh();
    }

    public function party(string $name, array $attributes = []): Party
    {
        $party = Party::where('name', $name)->first();
        if ($party instanceof Party) {
            return $party;
        }

        return Party::create($attributes + ['name' => $name]);
    }

    public function partyWithGstin(string $name, string $state = '29', array $attributes = []): Party
    {
        return $this->party($name, $attributes + [
            'gstin' => $this->gstin($state),
            'state_code' => $state,
        ]);
    }

    /** Create or return the invoice identified by a stable seed key. */
    public function invoice(Party $party, array $lines, array $data, string $key): Invoice
    {
        return $this->withModel('invoice', $key, fn (): Invoice => app(InvoiceService::class)->create($party, $data + ['lines' => $lines]));
    }

    /** Create or return a payment identified by a stable seed key. */
    public function payment(Party $party, int $amountPaise, array $meta, string $key, ?int $preferInvoiceId = null): int
    {
        return $this->withId('payment', $key, fn (): int => app(PaymentService::class)
            ->record($party, $amountPaise, $meta, $preferInvoiceId)
            ->id);
    }

    public function reminder(Party $party, ?int $invoiceId, string $channel, string $message, string $status, ?string $sentAt, string $key): int
    {
        return $this->withId('reminder', $key, fn (): int => (int) DB::table('reminders')->insertGetId([
            'tenant_id' => $this->context->id(),
            'party_id' => $party->id,
            'invoice_id' => $invoiceId,
            'channel' => $channel,
            'message' => $message,
            'status' => $status,
            'sent_at' => $sentAt,
            'created_at' => now(),
            'updated_at' => now(),
        ]));
    }

    public function creditNote(Invoice $invoice, int $amountPaise, string $issueDate, string $reason, string $key): CreditNote
    {
        return $this->withModel('credit_note', $key, fn (): CreditNote => app(CreditNoteService::class)
            ->issue($invoice, \App\Support\Money::rupees($amountPaise), $issueDate, $reason));
    }

    public function payable(Model $payee, int $amountPaise, ?string $dueOn, ?Model $source, string $notes, string $key): Payable
    {
        return $this->withModel('payable', $key, fn (): Payable => app(PayableService::class)
            ->recordPayable($payee, $amountPaise, $dueOn, $source, $notes));
    }

    public function payablePayment(Model $payee, int $amountPaise, array $meta, string $key, ?int $preferPayableId = null): PayablePayment
    {
        return $this->withModel('payable_payment', $key, fn (): PayablePayment => app(PayableService::class)
            ->recordOutboundPayment($payee, $amountPaise, $meta, $preferPayableId));
    }

    /** Generic guarded insert for module tables. Returns the new or existing id. */
    public function row(string $table, array $data, string $entity, string $key, bool $timestamps = true): int
    {
        return $this->withId($entity, $key, function () use ($table, $data, $timestamps): int {
            $row = $timestamps ? $data + ['created_at' => now(), 'updated_at' => now()] : $data;

            return (int) DB::table($table)->insertGetId($row);
        });
    }

    public function first(string $table, array $conditions): ?object
    {
        return Schema::hasTable($table) ? DB::table($table)->where($conditions)->first() : null;
    }

    public function findModel(string $class, int $id): ?Model
    {
        return $class::find($id);
    }

    public function ownerUser(Tenant $tenant): User
    {
        return User::where('tenant_id', $tenant->id)->where('role', 'owner')->where('is_active', true)->firstOrFail();
    }

    public function staffUser(Tenant $tenant): User
    {
        return User::where('tenant_id', $tenant->id)->where('role', 'staff')->where('is_active', true)->firstOrFail();
    }

    public function adminUser(): User
    {
        return User::where('role', 'super_admin')->orderBy('id')->firstOrFail();
    }

    public function withId(string $entity, string $key, callable $create): int
    {
        return DB::transaction(function () use ($entity, $key, $create): int {
            $existing = $this->markerRow($entity, $key);
            if ($existing !== null) {
                return (int) $existing->ref_id;
            }

            $id = (int) $create();
            $this->insertMarker($entity, $key, null, $id);

            return $id;
        });
    }

    public function withModel(string $entity, string $key, callable $create): Model
    {
        return DB::transaction(function () use ($entity, $key, $create): Model {
            $existing = $this->markerRow($entity, $key);
            if ($existing !== null) {
                $class = (string) ($existing->ref_type ?? '');
                if ($class !== '' && class_exists($class) && is_a($class, Model::class, true)) {
                    return $class::findOrFail((int) $existing->ref_id);
                }

                throw new \RuntimeException("Demo marker [$entity/$key] points at a missing model record.");
            }

            $created = $create();
            if (! $created instanceof Model) {
                throw new \InvalidArgumentException('withModel() requires a model-creating callback.');
            }

            $this->insertMarker($entity, $key, $created::class, (int) $created->getKey());

            return $created;
        });
    }

    private function markerRow(string $entity, string $key): ?object
    {
        return DB::table('demo_seed_markers')
            ->where('tenant_id', $this->context->id())
            ->where('entity', $entity)
            ->where('seed_key', $key)
            ->first();
    }

    private function insertMarker(string $entity, string $key, ?string $refType, int $refId): void
    {
        DB::table('demo_seed_markers')->insert([
            'tenant_id' => $this->context->id(),
            'entity' => $entity,
            'seed_key' => $key,
            'ref_type' => $refType,
            'ref_id' => $refId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /** Delete demo tenants and every row owned by them in FK-safe order. */
    public function resetAll(): void
    {
        $ids = Tenant::where('slug', 'like', 'demo-%')->pluck('id')->all();
        if ($ids === []) {
            return;
        }

        DB::transaction(function () use ($ids) {
            // Driving-school restrictOnDelete chains first.
            foreach ([
                'driving_lesson_attendances', 'driving_lessons', 'driving_enrollments',
                'driving_students', 'driving_instructors', 'driving_vehicles', 'driving_courses',
            ] as $table) {
                if (Schema::hasTable($table)) {
                    DB::table($table)->whereIn('tenant_id', $ids)->delete();
                }
            }

            foreach ($this->moduleTables() as $table) {
                if (Schema::hasTable($table) && ! in_array($table, [
                    'driving_lesson_attendances', 'driving_lessons', 'driving_enrollments',
                    'driving_students', 'driving_instructors', 'driving_vehicles', 'driving_courses',
                ], true)) {
                    DB::table($table)->whereIn('tenant_id', $ids)->delete();
                }
            }

            foreach ([
                'invoice_adjustments', 'credit_notes', 'payment_allocations', 'payments',
                'invoices', 'invoice_sequences', 'reminders',
                'payables', 'payable_payments', 'payable_allocations',
                'support_tickets', 'catalogue_enquiries', 'catalogue_entries',
                'parties', 'users',
            ] as $table) {
                if (! Schema::hasTable($table)) {
                    continue;
                }

                if ($table === 'payment_allocations') {
                    // This table has no tenant_id; scope it through its payment.
                    $paymentIds = DB::table('payments')->whereIn('tenant_id', $ids)->pluck('id');
                    if ($paymentIds->isNotEmpty()) {
                        DB::table('payment_allocations')->whereIn('payment_id', $paymentIds)->delete();
                    }
                    continue;
                }

                DB::table($table)->whereIn('tenant_id', $ids)->delete();
            }

            if (Schema::hasTable('error_issues')) {
                DB::table('error_issues')->whereIn('last_tenant_id', $ids)->delete();
            }

            DB::table('demo_seed_markers')->whereIn('tenant_id', $ids)->delete();
            DB::table('tenants')->whereIn('id', $ids)->delete();
        });
    }

    /** @return array<int, string> */
    public function moduleTables(): array
    {
        return [
            'retail_items', 'promises',
            'maintenance_bills', 'complaints', 'bill_runs', 'flats', 'charge_heads', 'notices',
            'sale_lines', 'refills', 'batches', 'products',
            'visits', 'appointments', 'patients',
            'coaching_attendance', 'coaching_bills', 'coaching_lectures',
            'coaching_notices', 'coaching_homework', 'coaching_enrollments', 'coaching_students',
            'coaching_batches', 'coaching_teachers', 'coaching_test_marks', 'coaching_tests',
            'coaching_enquiries',
            'gym_class_bookings', 'gym_measurements', 'gym_freezes', 'gym_checkins',
            'gym_pt_packs', 'gym_memberships', 'gym_classes', 'gym_plans',
            'events_quote_lines', 'events_quotes', 'events_schedules', 'events_vendor_payments',
            'events_checklist_items', 'events_bookings', 'events_resources',
            'events_packages', 'events_auspicious_dates',
            'tailor_order_items', 'tailor_orders', 'tailor_profiles',
            'tailor_workers', 'tailor_settings', 'tailor_fabrics',
            'salon_lines', 'salon_appointments', 'salon_packages', 'salon_customer_notes',
            'salon_job_cards', 'salon_services', 'salon_staff', 'salon_products', 'salon_settings',
            'agri_credit_sales', 'agri_purchases', 'agri_targets', 'agri_advisories',
            'agri_seasons', 'agri_profiles', 'agri_products',
            'dairy_deductions', 'dairy_cycles', 'dairy_rate_lines', 'dairy_rates',
            'dairy_slips', 'dairy_share_ledger', 'dairy_collections', 'dairy_farmers',
            'dairy_rate_charts', 'dairy_commodities',
            'transport_expenses', 'transport_vehicle_maintenance', 'transport_lrs',
            'transport_trips', 'transport_lr_sequences', 'transport_drivers',
            'transport_vehicles',
            'builder_running_bills', 'builder_boq_items', 'builder_attendance',
            'builder_stock_entries', 'builder_expenses', 'builder_budgets',
            'builder_reports', 'builder_milestones', 'builder_workers', 'builder_projects',
            'photo_quote_lines', 'photo_quotes', 'photo_assignments',
            'photo_deliverables', 'photo_expenses', 'photo_gear', 'photo_bookings',
            'photo_packages', 'photo_crew',
            'broker_lead_properties', 'broker_visits', 'broker_deals',
            'broker_rentals', 'broker_leads', 'broker_properties',
            'driving_courses', 'driving_students', 'driving_enrollments', 'driving_instructors',
            'driving_vehicles', 'driving_lessons', 'driving_lesson_attendances',
            'driving_license_milestones',
        ];
    }
}