<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\Party;
use App\Models\Payment;
use App\Models\PaymentAllocation;
use App\Models\Tenant;
use App\Models\User;
use App\Retail\Models\Promise;
use App\Services\InvoiceService;
use App\Services\LedgerService;
use App\Services\SummaryService;
use App\Services\WalkInCustomer;
use App\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CoreCrudTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::create(['name' => 'Crud Shop', 'slug' => 'crud-shop', 'business_type' => 'retail']);
        $this->owner = User::create([
            'tenant_id' => $this->tenant->id, 'name' => 'Owner', 'phone' => '919876543210',
            'role' => 'owner', 'password' => 'secret-pass-1',
        ]);

        app(TenantContext::class)->set($this->tenant);
        $this->actingAs($this->owner);
    }

    private function party(array $attributes = []): Party
    {
        return Party::create(array_merge(['name' => 'Test Party'], $attributes));
    }

    /** @return array<string, string> */
    private function line(string $description = 'Item', string $qty = '1', string $rate = '100', string $gstRate = '0'): array
    {
        return ['description' => $description, 'qty' => $qty, 'rate' => $rate, 'gst_rate' => $gstRate];
    }

    private function createInvoiceViaHttp(Party $party, array $lines, array $overrides = []): Invoice
    {
        $data = array_merge([
            'party_id' => $party->id,
            'issue_date' => today()->toDateString(),
            'lines' => $lines,
        ], $overrides);

        $response = $this->post(route('invoices.store'), $data);
        $response->assertSessionHasNoErrors();

        $invoice = Invoice::latest('id')->firstOrFail();
        $response->assertRedirect(route('invoices.show', $invoice));

        return $invoice;
    }

    private function recordPaymentViaHttp(Party $party, string $amount, ?int $invoiceId = null, array $overrides = []): Payment
    {
        $data = array_merge([
            'amount' => $amount,
            'method' => 'cash',
            'paid_on' => today()->toDateString(),
        ], $overrides);

        if ($invoiceId !== null) {
            $data['invoice_id'] = $invoiceId;
        }

        $response = $this->post(route('payments.store', $party), $data);
        $response->assertSessionHasNoErrors();
        $response->assertRedirect(route('parties.show', $party));

        return Payment::latest('id')->firstOrFail();
    }

    private function balanceOf(Party $party): int
    {
        return (int) Party::withBalance()->whereKey($party->id)->firstOrFail()->balance_paise;
    }

    private function makeStaff(string $name = 'Clerk', string $phone = '919876500009'): User
    {
        return User::create([
            'tenant_id' => $this->tenant->id, 'name' => $name, 'phone' => $phone,
            'role' => 'staff', 'password' => 'clerk-pass-1',
        ]);
    }

    // 1. Party destroy ----------------------------------------------------

    public function test_free_party_can_be_deleted(): void
    {
        $party = $this->party();

        $this->delete(route('parties.destroy', $party))
            ->assertRedirect(route('parties.index'))
            ->assertSessionHas('status');

        $this->assertDatabaseMissing('parties', ['id' => $party->id]);
    }

    public function test_party_with_invoice_cannot_be_deleted(): void
    {
        $party = $this->party();
        $this->createInvoiceViaHttp($party, [$this->line(rate: '100')]);

        $this->delete(route('parties.destroy', $party))
            ->assertRedirect(route('parties.show', $party))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('parties', ['id' => $party->id]);
    }

    public function test_party_with_only_a_payment_cannot_be_deleted(): void
    {
        $party = $this->party();
        $this->recordPaymentViaHttp($party, '100');

        $this->delete(route('parties.destroy', $party))
            ->assertRedirect(route('parties.show', $party))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('parties', ['id' => $party->id]);
        $this->assertDatabaseHas('payments', ['party_id' => $party->id]);
    }

    public function test_walk_in_party_cannot_be_deleted(): void
    {
        $walkIn = WalkInCustomer::get();
        $this->assertSame(WalkInCustomer::NAME, $walkIn->name);

        $this->delete(route('parties.destroy', $walkIn))
            ->assertRedirect(route('parties.show', $walkIn))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('parties', ['id' => $walkIn->id]);
    }

    // 2. Opening balance lock ----------------------------------------------

    public function test_opening_balance_is_locked_once_party_has_an_invoice(): void
    {
        $party = $this->party(['opening_balance_paise' => 10000]);
        $this->createInvoiceViaHttp($party, [$this->line(rate: '100')]);

        $this->put(route('parties.update', $party), [
            'name' => 'Renamed Should Not Save',
            'phone' => '',
            'gstin' => '',
            'opening_balance' => '250',
            'address' => '',
            'notes' => '',
        ])->assertSessionHasErrors('opening_balance');

        $fresh = $party->fresh();
        $this->assertSame('Test Party', $fresh->name);
        $this->assertSame(10000, (int) $fresh->opening_balance_paise);
    }

    public function test_opening_balance_can_change_when_party_has_no_transactions(): void
    {
        $party = $this->party(['opening_balance_paise' => 10000]);

        $this->put(route('parties.update', $party), [
            'name' => 'Renamed Party',
            'phone' => '',
            'gstin' => '',
            'opening_balance' => '250',
            'address' => '',
            'notes' => '',
        ])->assertSessionHasNoErrors()
            ->assertRedirect(route('parties.show', $party));

        $fresh = $party->fresh();
        $this->assertSame('Renamed Party', $fresh->name);
        $this->assertSame(25000, (int) $fresh->opening_balance_paise);
    }

    // 3. Invoice edit (unpaid / void) --------------------------------------

    public function test_unpaid_invoice_can_be_edited_via_http(): void
    {
        $original = $this->party(['name' => 'Original Customer']);
        $replacement = $this->party(['name' => 'Replacement Customer']);

        $invoice = $this->createInvoiceViaHttp($original, [
            $this->line('Item', '1', '100', '18'),
        ]);
        $number = $invoice->number;
        $this->assertSame(10000, $invoice->fresh()->subtotal_paise);
        $this->assertSame(1800, $invoice->fresh()->tax_paise);
        $this->assertSame(11800, $invoice->fresh()->total_paise);

        $this->get(route('invoices.edit', $invoice))
            ->assertOk()
            ->assertSee($number);

        $newDueDate = today()->addDays(7)->toDateString();

        $this->put(route('invoices.update', $invoice), [
            'party_id' => $replacement->id,
            'issue_date' => today()->toDateString(),
            'due_date' => $newDueDate,
            'notes' => 'Updated notes',
            'tax_inclusive' => '1',
            'lines' => [
                $this->line('Edited item', '2', '110', '18'),
            ],
        ])->assertSessionHasNoErrors()
            ->assertRedirect(route('invoices.show', $invoice));

        $fresh = $invoice->fresh();
        $this->assertSame($number, $fresh->number);
        $this->assertSame($replacement->id, $fresh->party_id);
        $this->assertSame('Updated notes', $fresh->notes);
        $this->assertSame($newDueDate, $fresh->due_date->toDateString());
        $this->assertTrue((bool) $fresh->tax_inclusive);
        // Inclusive: gross 2 x 110.00 = 22000 paise; tax 22000*18/118 = 3356; subtotal 18644.
        $this->assertSame(18644, (int) $fresh->subtotal_paise);
        $this->assertSame(3356, (int) $fresh->tax_paise);
        $this->assertSame(22000, (int) $fresh->total_paise);

        $items = $fresh->items()->orderBy('id')->get();
        $this->assertCount(1, $items);
        $this->assertSame('Edited item', $items[0]->description);
        $this->assertEqualsWithDelta(2.0, (float) $items[0]->qty, 0.001);
        $this->assertSame(11000, (int) $items[0]->rate_paise);
        $this->assertSame(18644, (int) $items[0]->amount_paise);
        $this->assertSame(3356, (int) $items[0]->tax_paise);
    }

    public function test_create_invoice_with_tax_inclusive_stores_inclusive_totals(): void
    {
        $party = $this->party();

        $this->get(route('invoices.create'))
            ->assertOk()
            ->assertSee('name="tax_inclusive"', false);

        $invoice = $this->createInvoiceViaHttp($party, [
            $this->line('MRP item', '1', '118', '18'),
            $this->line('Zero GST item', '1', '100', '0'),
        ], ['tax_inclusive' => '1']);

        $fresh = $invoice->fresh();
        $this->assertTrue((bool) $fresh->tax_inclusive);
        // Inclusive: 118.00 @18% => tax 1800, taxable 10000; 100.00 @0% => tax 0, taxable 10000.
        $this->assertSame(20000, (int) $fresh->subtotal_paise);
        $this->assertSame(1800, (int) $fresh->tax_paise);
        $this->assertSame(21800, (int) $fresh->total_paise);

        $items = $fresh->items()->orderBy('id')->get();
        $this->assertCount(2, $items);
        $this->assertSame(10000, (int) $items[0]->amount_paise);
        $this->assertSame(1800, (int) $items[0]->tax_paise);
        $this->assertSame(10000, (int) $items[1]->amount_paise);
        $this->assertSame(0, (int) $items[1]->tax_paise);
        $this->assertSame(
            (int) $items->sum(fn ($item) => (int) $item->amount_paise + (int) $item->tax_paise),
            (int) $fresh->total_paise
        );
    }

    public function test_void_invoice_cannot_be_edited(): void
    {
        $party = $this->party();
        $other = $this->party(['name' => 'Other Customer']);
        $invoice = $this->createInvoiceViaHttp($party, [$this->line(rate: '100')]);

        $this->from(route('invoices.show', $invoice))
            ->post(route('invoices.void', $invoice))
            ->assertRedirect(route('invoices.show', $invoice));
        $this->assertSame(Invoice::STATUS_VOID, $invoice->fresh()->status);

        $this->get(route('invoices.edit', $invoice))
            ->assertRedirect(route('invoices.show', $invoice))
            ->assertSessionHas('error');

        $this->put(route('invoices.update', $invoice), [
            'party_id' => $other->id,
            'issue_date' => today()->toDateString(),
            'due_date' => today()->addDays(7)->toDateString(),
            'notes' => 'Should not save',
            'lines' => [$this->line('Changed', '9', '999', '0')],
        ])->assertRedirect(route('invoices.show', $invoice))
            ->assertSessionHas('error');

        $fresh = $invoice->fresh();
        $this->assertSame(Invoice::STATUS_VOID, $fresh->status);
        $this->assertSame($party->id, $fresh->party_id);
        $this->assertSame(10000, (int) $fresh->total_paise);
        $items = $fresh->items()->orderBy('id')->get();
        $this->assertCount(1, $items);
        $this->assertSame('Item', $items[0]->description);
    }

    // 4. Invoice edit (paid / partial) --------------------------------------

    public function test_partial_invoice_edit_only_changes_notes_and_due_date(): void
    {
        $party = $this->party();
        $other = $this->party(['name' => 'Other Customer']);
        $dueDate = today()->toDateString();

        $invoice = $this->createInvoiceViaHttp($party, [$this->line(rate: '1000')], [
            'due_date' => $dueDate,
            'notes' => 'Original notes',
        ]);

        $this->recordPaymentViaHttp($party, '400', $invoice->id);
        $this->assertSame(Invoice::STATUS_PARTIAL, $invoice->fresh()->status);
        $this->assertSame(40000, (int) $invoice->fresh()->paid_paise);

        $newDueDate = today()->addDays(7)->toDateString();

        $this->put(route('invoices.update', $invoice), [
            'party_id' => $other->id,
            'issue_date' => today()->toDateString(),
            'due_date' => $newDueDate,
            'notes' => 'Updated notes',
            'tax_inclusive' => '1',
            'lines' => [$this->line('Attempted change', '9', '999', '28')],
        ])->assertSessionHasNoErrors()
            ->assertRedirect(route('invoices.show', $invoice));

        $fresh = $invoice->fresh();
        $this->assertSame('Updated notes', $fresh->notes);
        $this->assertSame($newDueDate, $fresh->due_date->toDateString());

        // Everything money-related must be untouched.
        $this->assertSame($party->id, $fresh->party_id);
        $this->assertSame(today()->toDateString(), $fresh->issue_date->toDateString());
        $this->assertSame(100000, (int) $fresh->subtotal_paise);
        $this->assertSame(0, (int) $fresh->tax_paise);
        $this->assertSame(100000, (int) $fresh->total_paise);
        $this->assertSame(40000, (int) $fresh->paid_paise);
        $this->assertFalse((bool) $fresh->tax_inclusive);

        $items = $fresh->items()->orderBy('id')->get();
        $this->assertCount(1, $items);
        $this->assertSame('Item', $items[0]->description);
        $this->assertEqualsWithDelta(1.0, (float) $items[0]->qty, 0.001);
        $this->assertSame(100000, (int) $items[0]->rate_paise);
    }

    // 5. Invoice search ------------------------------------------------------

    public function test_invoice_search_by_number_fragment_and_party_name(): void
    {
        $zephyr = $this->party(['name' => 'Zephyr Traders']);
        $marigold = $this->party(['name' => 'Marigold Supplies']);

        $first = $this->createInvoiceViaHttp($zephyr, [$this->line(rate: '100')]);
        $second = $this->createInvoiceViaHttp($marigold, [$this->line(rate: '200')]);

        // Fragment at the tail of the first invoice number (…/0001).
        $fragment = substr($first->number, -4);
        $this->assertSame('0001', $fragment);

        $this->get(route('invoices.index', ['q' => $fragment]))
            ->assertOk()
            ->assertSee($first->number)
            ->assertDontSee($second->number);

        $this->get(route('invoices.index', ['q' => 'Zephyr']))
            ->assertOk()
            ->assertSee($first->number)
            ->assertSee('Zephyr Traders')
            ->assertDontSee($second->number);
    }

    // 6. Payment edit ---------------------------------------------------------

    public function test_payment_edit_with_smaller_amount_reallocates_oldest_first(): void
    {
        $party = $this->party();

        $old = $this->createInvoiceViaHttp($party, [$this->line(rate: '1000')], [
            'issue_date' => today()->subDays(10)->toDateString(),
        ]);
        $new = $this->createInvoiceViaHttp($party, [$this->line(rate: '500')], [
            'issue_date' => today()->subDay()->toDateString(),
        ]);

        $payment = $this->recordPaymentViaHttp($party, '1200');

        // Oldest-first: old invoice fully paid, newer invoice partly paid.
        $this->assertSame(Invoice::STATUS_PAID, $old->fresh()->status);
        $this->assertSame(100000, (int) $old->fresh()->paid_paise);
        $this->assertSame(Invoice::STATUS_PARTIAL, $new->fresh()->status);
        $this->assertSame(20000, (int) $new->fresh()->paid_paise);
        $this->assertSame(30000, $this->balanceOf($party));

        $this->put(route('payments.update', $payment), [
            'amount' => '600',
            'method' => 'upi',
            'paid_on' => today()->toDateString(),
        ])->assertSessionHasNoErrors()
            ->assertRedirect(route('payments.index', $party));

        $freshPayment = $payment->fresh();
        $this->assertSame(60000, (int) $freshPayment->amount_paise);
        $this->assertSame('upi', $freshPayment->method);

        // Reversal + reallocation: only the oldest invoice keeps money.
        $freshOld = $old->fresh();
        $this->assertSame(60000, (int) $freshOld->paid_paise);
        $this->assertSame(Invoice::STATUS_PARTIAL, $freshOld->status);

        $freshNew = $new->fresh();
        $this->assertSame(0, (int) $freshNew->paid_paise);
        $this->assertSame(Invoice::STATUS_UNPAID, $freshNew->status);

        $allocations = PaymentAllocation::where('payment_id', $payment->id)->orderBy('id')->get();
        $this->assertCount(1, $allocations);
        $this->assertSame($old->id, (int) $allocations[0]->invoice_id);
        $this->assertSame(60000, (int) $allocations[0]->amount_paise);
        $this->assertDatabaseHas('payment_allocations', [
            'payment_id' => $payment->id,
            'invoice_id' => $old->id,
            'amount_paise' => 60000,
        ]);
        $this->assertDatabaseMissing('payment_allocations', [
            'payment_id' => $payment->id,
            'invoice_id' => $new->id,
        ]);

        // 100000 + 50000 billed - 60000 received = 90000 still owed.
        $this->assertSame(90000, $this->balanceOf($party));
        $this->assertSame(90000, app(LedgerService::class)->balance($party));
        $this->assertSame(0, app(LedgerService::class)->advance($party));
    }

    // 7. Payment delete --------------------------------------------------------

    public function test_payment_delete_reverses_allocations_and_restores_balance(): void
    {
        $party = $this->party();
        $invoice = $this->createInvoiceViaHttp($party, [$this->line(rate: '1000')]);
        $payment = $this->recordPaymentViaHttp($party, '1000', $invoice->id);

        $this->assertSame(Invoice::STATUS_PAID, $invoice->fresh()->status);
        $this->assertSame(0, $this->balanceOf($party));

        $this->delete(route('payments.destroy', $payment))
            ->assertRedirect(route('payments.index', $party))
            ->assertSessionHas('status');

        $this->assertDatabaseMissing('payments', ['id' => $payment->id]);
        $this->assertDatabaseMissing('payment_allocations', ['payment_id' => $payment->id]);

        $fresh = $invoice->fresh();
        $this->assertSame(0, (int) $fresh->paid_paise);
        $this->assertSame(Invoice::STATUS_UNPAID, $fresh->status);
        $this->assertSame(100000, $this->balanceOf($party));
    }

    // 8. Advance auto-apply ------------------------------------------------------

    public function test_advance_larger_than_new_invoice_pays_it_in_full_without_overallocating(): void
    {
        $party = $this->party();
        $advance = $this->recordPaymentViaHttp($party, '1200'); // no invoices yet: pure advance
        $this->assertSame(0, PaymentAllocation::where('payment_id', $advance->id)->count());
        $this->assertSame(120000, app(LedgerService::class)->advance($party));

        $invoice = $this->createInvoiceViaHttp($party, [$this->line(rate: '1000')]);

        $fresh = $invoice->fresh();
        $this->assertSame(100000, (int) $fresh->paid_paise);
        $this->assertSame(Invoice::STATUS_PAID, $fresh->status);

        $allocated = (int) PaymentAllocation::where('payment_id', $advance->id)->sum('amount_paise');
        $this->assertSame(100000, $allocated);
        $this->assertSame(1, PaymentAllocation::where('invoice_id', $invoice->id)->count());
        $this->assertSame(20000, app(LedgerService::class)->advance($party));
        $this->assertSame(-20000, $this->balanceOf($party));
    }

    public function test_advance_smaller_than_new_invoice_partially_pays_it(): void
    {
        $party = $this->party();
        $advance = $this->recordPaymentViaHttp($party, '400'); // no invoices yet: pure advance

        $invoice = $this->createInvoiceViaHttp($party, [$this->line(rate: '1000')]);

        $fresh = $invoice->fresh();
        $this->assertSame(40000, (int) $fresh->paid_paise);
        $this->assertSame(Invoice::STATUS_PARTIAL, $fresh->status);

        $allocated = (int) PaymentAllocation::where('payment_id', $advance->id)->sum('amount_paise');
        $this->assertSame(40000, $allocated);
        $this->assertSame(0, app(LedgerService::class)->advance($party));
        $this->assertSame(60000, $this->balanceOf($party));
    }

    // 9. Staff update -------------------------------------------------------------

    public function test_owner_can_update_staff_name_and_phone(): void
    {
        $staff = $this->makeStaff('Old Name', '919876500020');

        $this->from(route('staff.index'))
            ->put(route('staff.update', $staff->id), [
                'name' => 'New Name',
                'phone' => '98220 12345',
            ])->assertSessionHasNoErrors()
            ->assertRedirect(route('staff.index'));

        $fresh = $staff->fresh();
        $this->assertSame('New Name', $fresh->name);
        $this->assertSame('919822012345', $fresh->phone);
    }

    public function test_staff_user_cannot_update_staff(): void
    {
        $actor = $this->makeStaff('Actor Clerk', '919876500030');
        $target = $this->makeStaff('Target Clerk', '919876500031');

        $this->actingAs($actor)
            ->put(route('staff.update', $target->id), [
                'name' => 'Hijacked Name',
                'phone' => '98220 12345',
            ])->assertForbidden();

        $this->assertSame('Target Clerk', $target->fresh()->name);
        $this->assertSame('919876500031', $target->fresh()->phone);
    }

    public function test_staff_update_rejects_duplicate_phone_of_another_user_in_the_tenant(): void
    {
        $otherStaff = $this->makeStaff('Other Clerk', '919876500021');
        $target = $this->makeStaff('Target Clerk', '919876500022');
        $this->assertNotSame($otherStaff->id, $target->id);

        $this->put(route('staff.update', $target->id), [
            'name' => 'Target Clerk',
            'phone' => '9876500021', // normalises to the other staff member's phone
        ])->assertSessionHasErrors('phone');

        $this->assertSame('919876500022', $target->fresh()->phone);
    }

    public function test_staff_update_rejects_phone_of_a_user_in_another_tenant(): void
    {
        $otherTenant = Tenant::create(['name' => 'Other Shop', 'slug' => 'other-shop', 'business_type' => 'retail']);
        $otherUser = User::create([
            'tenant_id' => $otherTenant->id, 'name' => 'Other Tenant Owner', 'phone' => '919876500099',
            'role' => 'owner', 'password' => 'other-pass-1',
        ]);

        $target = $this->makeStaff('Target Clerk', '919876500023');

        $this->put(route('staff.update', $target->id), [
            'name' => 'Should Not Save',
            'phone' => '9876500099', // normalises to the other tenant user's phone
        ])->assertSessionHasErrors('phone');

        $fresh = $target->fresh();
        $this->assertSame('Target Clerk', $fresh->name);
        $this->assertSame('919876500023', $fresh->phone);
        $this->assertDatabaseHas('users', ['id' => $otherUser->id, 'phone' => '919876500099']);
    }

    // 10. Own password page --------------------------------------------------------

    public function test_staff_can_open_own_password_page(): void
    {
        $staff = $this->makeStaff();

        $this->actingAs($staff)
            ->get(route('account.password.edit'))
            ->assertOk()
            ->assertSee('current_password')
            ->assertSee('password_confirmation');
    }

    public function test_staff_can_change_own_password_and_wrong_current_password_is_rejected(): void
    {
        $staff = $this->makeStaff();

        $this->actingAs($staff)
            ->post(route('account.password'), [
                'current_password' => 'not-the-password',
                'password' => 'new-clerk-pass',
                'password_confirmation' => 'new-clerk-pass',
            ])->assertSessionHasErrors('current_password');
        $this->assertTrue(Hash::check('clerk-pass-1', $staff->fresh()->password));

        $this->actingAs($staff)
            ->post(route('account.password'), [
                'current_password' => 'clerk-pass-1',
                'password' => 'new-clerk-pass',
                'password_confirmation' => 'new-clerk-pass',
            ])->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('new-clerk-pass', $staff->fresh()->password));
    }

    // 11. Dashboard recent excludes void -------------------------------------------

    public function test_dashboard_recent_invoices_exclude_void_invoices(): void
    {
        $party = $this->party();

        $kept = $this->createInvoiceViaHttp($party, [$this->line(rate: '100')]);
        $voided = $this->createInvoiceViaHttp($party, [$this->line(rate: '200')]);

        app(InvoiceService::class)->void($voided->fresh());
        $this->assertSame(Invoice::STATUS_VOID, $voided->fresh()->status);

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee($kept->number)
            ->assertDontSee($voided->number);
    }

    // SummaryService: retail promises_due is pending-only --------------------------

    public function test_retail_promises_due_counts_pending_promises_only(): void
    {
        $party = $this->party();
        $today = today()->toDateString();

        Promise::create([
            'party_id' => $party->id, 'promised_on' => $today,
            'note' => 'Pending today', 'status' => Promise::STATUS_PENDING,
        ]);
        Promise::create([
            'party_id' => $party->id, 'promised_on' => $today,
            'note' => 'Fulfilled today', 'status' => Promise::STATUS_FULFILLED,
        ]);
        Promise::create([
            'party_id' => $party->id, 'promised_on' => $today,
            'note' => 'Cancelled today', 'status' => Promise::STATUS_CANCELLED,
        ]);
        Promise::create([
            'party_id' => $party->id, 'promised_on' => today()->subDay()->toDateString(),
            'note' => 'Pending yesterday', 'status' => Promise::STATUS_PENDING,
        ]);

        $summary = app(SummaryService::class)->build($today, 'retail');
        $extras = collect($summary['extras']);
        $this->assertSame('promises_due', $extras->firstWhere('key', 'promises_due')['key']);
        $this->assertSame(1, (int) $extras->firstWhere('key', 'promises_due')['value']);
    }
}
