<?php

namespace Tests\Feature;

use App\Builder\Models\Milestone;
use App\Builder\Models\Project;
use App\Builder\Services\RunningBillService;
use App\Clinic\Services\AppointmentService as ClinicAppointments;
use App\Clinic\Services\ConsultationService;
use App\Clinic\Services\PatientService;
use App\Coaching\Models\Batch;
use App\Coaching\Models\Enrollment;
use App\Coaching\Models\Student;
use App\Coaching\Services\BillingService as CoachingBilling;
use App\Events\Models\Resource;
use App\Events\Services\BookingService as EventsBookings;
use App\Events\Services\QuoteService as EventsQuotes;
use App\Gym\Models\Plan;
use App\Gym\Services\MembershipService;
use App\Models\Invoice;
use App\Models\Party;
use App\Models\Payment;
use App\Models\Tenant;
use App\Pharmacy\Models\Batch as PharmacyBatch;
use App\Pharmacy\Models\Product;
use App\Pharmacy\Services\SaleService;
use App\Pharmacy\Support\ExpiryDate;
use App\Photographer\Services\BookingService as PhotoBookings;
use App\Photographer\Services\QuoteService as PhotoQuotes;
use App\Broker\Models\Lead;
use App\Broker\Models\Property;
use App\Broker\Services\DealService;
use App\Broker\Services\LeadService;
use App\Retail\Services\BillService;
use App\Salon\Models\SalonService;
use App\Salon\Models\Staff;
use App\Salon\Services\AppointmentService as SalonAppointments;
use App\Salon\Services\SettingsService as SalonSettings;
use App\Services\LedgerService;
use App\Services\PaymentService;
use App\Tenancy\TenantContext;
use App\Transport\Services\BillingService as TransportBilling;
use App\Transport\Services\LrService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Regression tests for the billing audit: advance double-count, transport
 * zero-LR linking/collect, discounts lost to advance, idempotency,
 * dropped due dates, and silent coaching skips.
 */
class BillingRegressionTest extends TestCase
{
    use RefreshDatabase;

    private function tenant(string $type, string $slug): Tenant
    {
        $t = Tenant::create(['name' => ucfirst($type) . ' Co', 'slug' => $slug, 'business_type' => $type]);
        app(TenantContext::class)->set($t);

        return $t;
    }

    private function advance(Party $party, int $paise): void
    {
        app(PaymentService::class)->record($party, $paise, ['method' => 'cash', 'paid_on' => today()->toDateString()]);
    }

    // --- Defect 1: advance double-count -------------------------------------

    public function test_clinic_fee_paid_from_advance_records_no_second_payment(): void
    {
        $this->tenant('clinic', 'bill-clinic');
        $patient = app(PatientService::class)->create('Advance Patient', '9822012345', 40, 'male', null, null);
        $this->advance($patient->party, 30000);

        $appt = app(ClinicAppointments::class)->book($patient, today()->toDateString(), null, 'cough');
        $visit = app(ConsultationService::class)->complete($appt, [], 30000, 'cash', 'Consultation fee');

        $this->assertSame(Invoice::STATUS_PAID, $visit->invoice->fresh()->status);
        $this->assertSame(1, Payment::count(), 'fee must be settled from advance only, not recorded again');
        $this->assertSame(0, app(LedgerService::class)->advance($patient->party));
        $this->assertSame(0, app(LedgerService::class)->balance($patient->party));
    }

    public function test_pharmacy_cash_sale_paid_from_advance_records_no_second_payment(): void
    {
        $this->tenant('pharmacy', 'bill-pharmacy');
        $customer = Party::create(['name' => 'Advance Customer', 'phone' => '9822012345']);
        $this->advance($customer, 50000);

        $product = Product::create(['name' => 'Amoxicillin', 'unit' => 'strip', 'gst_rate' => '0', 'reorder_level' => 5, 'active' => true]);
        PharmacyBatch::create([
            'product_id' => $product->id, 'batch_no' => 'A1',
            'expiry_date' => ExpiryDate::endOfMonth(now()->addYear()->format('Y-m')),
            'mrp_paise' => 25000, 'qty_in_stock' => 10,
        ]);

        $invoice = app(SaleService::class)->sell($customer, [['product_id' => $product->id, 'qty' => 2]], 'cash');

        $this->assertSame(50000, $invoice->total_paise);
        $this->assertSame(Invoice::STATUS_PAID, $invoice->fresh()->status);
        $this->assertSame(1, Payment::count(), 'sale must be settled from advance only');
        $this->assertSame(0, app(LedgerService::class)->advance($customer));
    }

    public function test_pharmacy_credit_sale_carries_due_date(): void
    {
        $this->tenant('pharmacy', 'bill-pharmacy-credit');
        $customer = Party::create(['name' => 'Credit Customer', 'phone' => '9822012345']);
        $product = Product::create(['name' => 'Amoxicillin', 'unit' => 'strip', 'gst_rate' => '0', 'reorder_level' => 5, 'active' => true]);
        PharmacyBatch::create([
            'product_id' => $product->id, 'batch_no' => 'A1',
            'expiry_date' => ExpiryDate::endOfMonth(now()->addYear()->format('Y-m')),
            'mrp_paise' => 25000, 'qty_in_stock' => 10,
        ]);

        $invoice = app(SaleService::class)->sell($customer, [['product_id' => $product->id, 'qty' => 1]], 'credit', '2027-01-15');

        $this->assertSame('2027-01-15', $invoice->due_date?->toDateString());
    }

    public function test_retail_received_is_capped_at_due_after_advance(): void
    {
        $this->tenant('retail', 'bill-retail');
        $customer = Party::create(['name' => 'Advance Kirana', 'phone' => '9890012345']);
        $this->advance($customer, 100000); // ₹1,000 advance

        $lines = [
            ['description' => 'Rice 25kg', 'qty' => '2', 'rate' => '1250', 'gst_rate' => '5'],
            ['description' => 'Oil 1L', 'qty' => '3', 'rate' => '180', 'gst_rate' => '5'],
        ];
        $invoice = app(BillService::class)->create($customer, $lines, true, 304000, 'cash', null);

        $this->assertSame(304000, $invoice->total_paise);
        $this->assertSame(Invoice::STATUS_PAID, $invoice->fresh()->status);
        $this->assertSame(304000, (int) Payment::sum('amount_paise'), 'advance + capped receipt must equal the bill, no phantom advance');
        $this->assertSame(0, app(LedgerService::class)->advance($customer));
        $this->assertSame(0, app(LedgerService::class)->balance($customer));
    }

    // --- Defect 1+2: Transport ----------------------------------------------

    private function transportLr(Party $party, array $overrides = [])
    {
        return app(LrService::class)->create(array_merge([
            'lr_date' => today()->toDateString(),
            'consignor_party_id' => $party->id,
            'consignee_name' => 'Receiver',
            'from_place' => 'Pune',
            'to_place' => 'Mumbai',
            'goods_desc' => 'Boxes',
            'packages' => 5,
            'weight_kg' => 100,
            'freight_rupees' => 1000,
            'loading_rupees' => 100,
            'detention_rupees' => 0,
            'freight_type' => 'to_be_billed',
        ], $overrides));
    }

    public function test_transport_zero_value_lr_is_not_linked_to_bill(): void
    {
        $this->tenant('transport', 'bill-transport-zero');
        $consignor = Party::create(['name' => 'Consignor', 'phone' => '9822012345']);
        $valued = $this->transportLr($consignor);
        $zero = $this->transportLr($consignor, ['freight_rupees' => 0, 'loading_rupees' => 0]);

        $invoice = app(TransportBilling::class)->billLrs($consignor->id, [$valued->id, $zero->id], today()->toDateString());

        $this->assertSame(110000, $invoice->total_paise);
        $this->assertSame($invoice->id, $valued->fresh()->invoice_id);
        $this->assertNull($zero->fresh()->invoice_id, 'zero-value LR must stay unbilled, not silently linked');
    }

    public function test_transport_bill_records_collected_amount(): void
    {
        $this->tenant('transport', 'bill-transport-collect');
        $consignor = Party::create(['name' => 'Consignor', 'phone' => '9822012345']);
        $lr = $this->transportLr($consignor);

        $invoice = app(TransportBilling::class)->billLrs($consignor->id, [$lr->id], today()->toDateString(), 1100, 'upi');

        $this->assertSame(Invoice::STATUS_PAID, $invoice->fresh()->status);
        $this->assertSame(110000, (int) Payment::sum('amount_paise'));
        $this->assertSame(0, app(LedgerService::class)->balance($consignor));
    }

    public function test_transport_deliver_collect_capped_after_advance(): void
    {
        $this->tenant('transport', 'bill-transport-deliver');
        $consignor = Party::create(['name' => 'Consignor', 'phone' => '9822012345']);
        $this->advance($consignor, 110000);
        $lr = $this->transportLr($consignor, ['freight_type' => 'to_pay']);

        $delivered = app(LrService::class)->deliver($lr, 1100, 'cash');

        $this->assertSame(Invoice::STATUS_PAID, $delivered->invoice->fresh()->status);
        $this->assertSame(1, Payment::count(), 'delivery collect must not duplicate the advance already applied');
        $this->assertSame(0, app(LedgerService::class)->advance($consignor));
    }

    // --- Defect 3: discounts lost to advance ---------------------------------

    public function test_coaching_scholarship_applies_despite_advance(): void
    {
        $this->tenant('coaching', 'bill-coaching-disc');
        $guardian = Party::create(['name' => 'Parent', 'phone' => '9822012345']);
        $this->advance($guardian, 60000);
        $batch = Batch::create(['name' => '10th Morning', 'fee_paise' => 100000, 'gst_rate' => 0]);
        $student = Student::create(['party_id' => $guardian->id, 'name' => 'Late Joiner']);
        Enrollment::create([
            'student_id' => $student->id, 'batch_id' => $batch->id,
            'joined_on' => '2026-12-16', 'discount_paise' => 10000,
        ]);

        $result = app(CoachingBilling::class)->generateMonthly('2026-12', '2026-12-01');
        $inv = Invoice::first();

        $this->assertSame(41613, $result['total_paise']); // 51613 pro-rata − 10000 scholarship
        $this->assertSame(41613, $inv->total_paise);
        $this->assertSame(Invoice::STATUS_PAID, $inv->fresh()->status);
        $this->assertSame('scholarship', $inv->adjustments()->first()?->reason);
        $this->assertSame(18387, app(LedgerService::class)->advance($guardian));
    }

    public function test_gym_referral_discount_applies_despite_advance(): void
    {
        $this->tenant('gym', 'bill-gym-disc');
        $plan = Plan::create([
            'name' => 'Monthly', 'duration_months' => 1, 'price_paise' => 100000,
            'joining_fee_paise' => 10000, 'gst_rate' => 0, 'active' => true,
        ]);
        $svc = app(MembershipService::class);
        $referrer = Party::create(['name' => 'Referrer', 'phone' => '9890012345']);
        $svc->join($referrer, $plan, today()->toDateString());

        $member = Party::create(['name' => 'Member', 'phone' => '9822012345']);
        $this->advance($member, 110000);

        $m = $svc->join($member, $plan, today()->toDateString(), 0, 'cash', $referrer);

        $this->assertSame(100000, $m->invoice->total_paise); // 110000 − 10% of plan price
        $this->assertSame('discount', $m->invoice->adjustments()->first()?->reason);
        $this->assertSame(10000, app(LedgerService::class)->advance($member));
    }

    public function test_salon_loyalty_redemption_applies_despite_advance(): void
    {
        $this->tenant('salon', 'bill-salon-disc');
        $party = Party::create(['name' => 'Regular', 'phone' => '9822012345']);
        $staff = Staff::create(['name' => 'Kiran', 'phone' => '9890012345', 'commission_pct' => 10]);
        $haircut = SalonService::create(['name' => 'Haircut', 'duration_minutes' => 30, 'price_paise' => 50000, 'gst_rate' => 0, 'active' => true]);
        app(SalonSettings::class)->update(1, 100); // 1 pt per ₹1, ₹1 per point

        $svc = app(SalonAppointments::class);
        $first = $svc->book($party->id, $staff->id, today()->toDateString() . ' 10:00:00', [$haircut->id]);
        $svc->complete($first->id, 500, 0, 0); // earns 500 pts

        $this->advance($party, 50000);

        $second = $svc->book($party->id, $staff->id, today()->toDateString() . ' 12:00:00', [$haircut->id]);
        $svc->complete($second->id, 0, 0, 100); // redeem 100 pts = ₹100 off

        $inv = Invoice::orderByDesc('id')->first();
        $this->assertSame(40000, $inv->total_paise);
        $this->assertSame('loyalty', $inv->adjustments()->first()?->reason);
        $this->assertSame(10000, app(LedgerService::class)->advance($party));
    }

    // --- Defect 4: idempotency ----------------------------------------------

    public function test_broker_double_close_is_refused(): void
    {
        $this->tenant('broker', 'bill-broker');
        $lead = app(LeadService::class)->create([
            'name' => 'Buyer', 'phone' => '9822012345', 'intent' => 'buy', 'stage' => 'new',
        ]);
        $property = Property::create([
            'owner_name' => 'Owner', 'title' => '2BHK', 'price_paise' => 550000000, 'kind' => 'sale', 'status' => 'available',
        ]);
        $payer = Party::create(['name' => 'Buyer Party', 'phone' => '9890098900']);
        $svc = app(DealService::class);

        $svc->close($lead, $property, $payer, 2, today()->addDays(7)->toDateString());

        try {
            $svc->close($lead->fresh(), $property->fresh(), $payer, 2, today()->addDays(7)->toDateString());
            $this->fail('second close must be refused');
        } catch (\InvalidArgumentException) {
            $this->assertSame(1, Invoice::count());
        }
    }

    public function test_photographer_second_quote_accept_does_not_create_second_invoice(): void
    {
        $this->tenant('photographer', 'bill-photo');
        $party = Party::create(['name' => 'Client', 'phone' => '9822012345']);
        $booking = app(PhotoBookings::class)->create($party, [
            'event_kind' => 'wedding',
            'event_on' => today()->addDays(5)->toDateString(),
            'time_from' => '10:00', 'time_to' => '12:00',
        ]);
        $quotes = app(PhotoQuotes::class);
        $q1 = $quotes->createDraft($booking, [['description' => 'Full day', 'qty' => 1, 'rate' => '15000', 'gst_rate' => '0']]);
        $first = $quotes->accept($q1);

        $q2 = $quotes->createDraft($booking, [['description' => 'Extra', 'qty' => 1, 'rate' => '5000', 'gst_rate' => '0']]);
        $second = $quotes->accept($q2);

        $this->assertSame($first->id, $second->id);
        $this->assertSame(1, Invoice::count());
        $this->assertSame($first->id, $booking->fresh()->invoice_id);
    }

    public function test_events_quote_accept_retry_returns_existing_invoice(): void
    {
        $this->tenant('events', 'bill-events');
        $party = Party::create(['name' => 'Host', 'phone' => '9822012345']);
        $resource = Resource::create(['name' => 'Main Hall', 'kind' => 'hall', 'capacity' => 500, 'active' => true]);
        $booking = app(EventsBookings::class)->create([
            'party_id' => $party->id, 'resource_id' => $resource->id, 'title' => 'Wedding',
            'date_from' => '2026-12-20', 'date_to' => '2026-12-20', 'slot' => 'morning',
            'stage' => 'enquiry', 'retained_pct' => 20,
        ]);
        $quote = app(EventsQuotes::class)->create($booking, [
            ['description' => 'Hall rent', 'qty' => 1, 'rate' => '100000', 'gst_rate' => '0'],
        ]);

        $svc = app(EventsQuotes::class);
        $first = $svc->accept($quote, today()->toDateString());
        $second = $svc->accept($quote->fresh(), today()->toDateString());

        $this->assertSame($first->id, $second->id);
        $this->assertSame(1, Invoice::count());
    }

    // --- Defects 5+6: due dates and silent skips -----------------------------

    public function test_builder_running_bill_invoice_uses_milestone_due_date(): void
    {
        $this->tenant('builder', 'bill-builder');
        $client = Party::create(['name' => 'Client', 'phone' => '9822012345']);
        $project = Project::create(['name' => 'House', 'client_party_id' => $client->id, 'contract_paise' => 100000000]);
        $milestone = Milestone::create([
            'project_id' => $project->id, 'label' => 'Slab',
            'amount_paise' => 10000000, 'due_on' => '2027-02-01', 'tds_pct' => 0, 'tds_paise' => 0,
        ]);

        $svc = app(RunningBillService::class);
        $bill = $svc->record($milestone, today()->toDateString(), 40, 25000);
        $invoice = $svc->invoiceEntry($bill, today()->toDateString());

        $this->assertSame('2027-02-01', $invoice->due_date?->toDateString());
    }

    public function test_coaching_billing_reports_skipped_guardians(): void
    {
        $this->tenant('coaching', 'bill-coaching-skip');
        $freeBatch = Batch::create(['name' => 'Free Batch', 'fee_paise' => 0, 'gst_rate' => 0]);
        $guardian = Party::create(['name' => 'Free Parent', 'phone' => '9822012345']);
        $student = Student::create(['party_id' => $guardian->id, 'name' => 'Free Kid']);
        Enrollment::create([
            'student_id' => $student->id, 'batch_id' => $freeBatch->id, 'joined_on' => '2026-11-01',
        ]);

        $result = app(CoachingBilling::class)->generateMonthly('2026-12', '2026-12-01');

        $this->assertSame(0, $result['created']);
        $this->assertSame(1, $result['skipped'] ?? null, 'zero-fee guardian group must be reported as skipped');
        $this->assertSame(0, Invoice::count());
    }
}
