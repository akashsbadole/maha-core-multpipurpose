<?php

namespace Tests\Feature;

use App\Clinic\Models\Appointment;
use App\Clinic\Models\Patient;
use App\Clinic\Models\Visit;
use App\Clinic\Services\AppointmentService;
use App\Clinic\Services\ConsultationService;
use App\Clinic\Services\PatientService;
use App\Models\Invoice;
use App\Models\Party;
use App\Models\Payment;
use App\Models\Tenant;
use App\Models\User;
use App\Retail\Models\Item;
use App\Retail\Models\Promise;
use App\Retail\Services\BillService;
use App\Support\InvoiceCalculator;
use App\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class RetailClinicCrudTest extends TestCase
{
    use RefreshDatabase;

    private int $seq = 0;

    /** @return array{Tenant,User} Tenant is made the active tenant in context; acting user is NOT set. */
    private function tenantWithUser(string $type, string $name): array
    {
        $this->seq++;
        $tenant = Tenant::create([
            'name' => $name,
            'slug' => $type . '-' . $this->seq,
            'business_type' => $type,
        ]);
        app(TenantContext::class)->set($tenant);

        $user = User::create([
            'tenant_id' => $tenant->id,
            'name' => $name . ' Owner',
            'phone' => sprintf('9198765%05d', $this->seq),
            'password' => 'secret-pass-1',
        ]);

        return [$tenant, $user];
    }

    /** @return array{Tenant,User} */
    private function retailShop(): array
    {
        [$tenant, $user] = $this->tenantWithUser('retail', 'Patil Traders');
        $this->actingAs($user);

        return [$tenant, $user];
    }

    /** @return array{Tenant,User} */
    private function clinicShop(): array
    {
        [$tenant, $user] = $this->tenantWithUser('clinic', 'Dr Joshi Clinic');
        $this->actingAs($user);

        return [$tenant, $user];
    }

    /** @return array<int,array{description:string,qty:string,rate:string,gst_rate:string}> */
    private function billLines(): array
    {
        return [
            ['description' => 'Rice 25kg', 'qty' => '1', 'rate' => '1000', 'gst_rate' => '5'],
        ];
    }

    /** Party with an unpaid retail bill, so they appear on the collections page. */
    private function retailPartyWithDue(string $name): Party
    {
        $party = Party::create(['name' => $name]);

        app(BillService::class)->create(
            $party,
            $this->billLines(),
            false,
            0,
            'cash',
            today()->addDays(7)->toDateString(),
        );

        return $party;
    }

    private function clinicPatient(string $name = 'Suresh Patil', string $phone = '9822012345'): Patient
    {
        return app(PatientService::class)->create($name, $phone, 40, 'male', null, 'Penicillin');
    }

    private function book(Patient $patient, string $date, ?string $time = null, ?string $reason = null): Appointment
    {
        return app(AppointmentService::class)->book($patient, $date, $time, $reason);
    }

    // ---------------------------------------------------------------- Retail: items

    public function test_item_destroy_removes_item(): void
    {
        $this->retailShop();

        $item = Item::create([
            'name' => 'Sugar 1kg', 'unit' => 'kg', 'rate_paise' => 4500, 'gst_rate' => '5', 'active' => true,
        ]);

        $this->delete(route('retail.items.destroy', $item))
            ->assertRedirect(route('retail.items.index'));

        $this->assertModelMissing($item);
        $this->assertDatabaseMissing('retail_items', ['id' => $item->id]);
    }

    public function test_item_destroy_other_tenant_item_returns_404(): void
    {
        $this->retailShop();

        $item = Item::create([
            'name' => 'Sugar 1kg', 'unit' => 'kg', 'rate_paise' => 4500, 'gst_rate' => '5', 'active' => true,
        ]);

        // Second retail tenant/user; the request runs as them, so the first tenant's item must not resolve.
        [, $otherUser] = $this->tenantWithUser('retail', 'Other Traders');
        $this->actingAs($otherUser);

        $this->delete(route('retail.items.destroy', $item))->assertNotFound();

        $this->assertTrue(DB::table('retail_items')->where('id', $item->id)->exists());
    }

    // ---------------------------------------------------------------- Retail: bills index

    public function test_bills_index_lists_filters_by_status_and_searches_by_party_and_number(): void
    {
        $this->retailShop();

        $lines = $this->billLines();
        $total = InvoiceCalculator::calculate($lines, false)['total_paise'];

        $paidParty = Party::create(['name' => 'Alpha Traders']);
        $unpaidParty = Party::create(['name' => 'Beta Stores']);

        $paid = app(BillService::class)->create($paidParty, $lines, false, $total, 'cash', null);
        $unpaid = app(BillService::class)->create(
            $unpaidParty, $lines, false, 0, 'cash', today()->addDays(5)->toDateString(),
        );

        $this->assertSame(Invoice::STATUS_PAID, $paid->status);
        $this->assertSame(Invoice::STATUS_UNPAID, $unpaid->status);

        $this->get(route('retail.bills.index'))
            ->assertOk()
            ->assertSee('Alpha Traders')
            ->assertSee('Beta Stores')
            ->assertSee($paid->number)
            ->assertSee($unpaid->number);

        $this->get(route('retail.bills.index', ['status' => 'paid']))
            ->assertOk()
            ->assertSee('Alpha Traders')
            ->assertDontSee('Beta Stores');

        $this->get(route('retail.bills.index', ['status' => 'unpaid']))
            ->assertOk()
            ->assertSee('Beta Stores')
            ->assertDontSee('Alpha Traders');

        $this->get(route('retail.bills.index', ['q' => 'Beta']))
            ->assertOk()
            ->assertSee('Beta Stores')
            ->assertSee($unpaid->number)
            ->assertDontSee('Alpha Traders');

        $this->get(route('retail.bills.index', ['q' => $paid->number]))
            ->assertOk()
            ->assertSee($paid->number)
            ->assertSee('Alpha Traders')
            ->assertDontSee('Beta Stores')
            ->assertDontSee($unpaid->number);
    }

    public function test_bills_index_shows_empty_state_when_no_bills(): void
    {
        $this->retailShop();

        $this->get(route('retail.bills.index'))
            ->assertOk()
            ->assertSee(__('retail.no_bills'));

        $this->get(route('retail.bills.index', ['q' => 'NoSuchParty']))
            ->assertOk()
            ->assertSee(__('retail.no_bills'));
    }

    // ---------------------------------------------------------------- Retail: promises

    public function test_promise_create_then_fulfil_updates_status_and_collections_page(): void
    {
        $this->retailShop();
        $party = $this->retailPartyWithDue('Promise Customer');
        $promisedOn = today()->addDay();

        $this->from(route('retail.collections.index'))
            ->post(route('retail.collections.promise', $party), [
                'promised_on' => $promisedOn->toDateString(),
                'note' => 'Will pay tomorrow',
            ])
            ->assertRedirect(route('retail.collections.index'));

        $promise = Promise::sole();
        $this->assertSame(Promise::STATUS_PENDING, $promise->status);
        $this->assertNull($promise->fulfilled_at);
        $this->assertSame($promisedOn->toDateString(), $promise->promised_on->toDateString());

        $this->get(route('retail.collections.index'))
            ->assertOk()
            ->assertSee(__('retail.promise_pending', ['date' => $promisedOn->format('d/m/Y')]))
            ->assertSee(__('retail.promise_status_pending'));

        $this->from(route('retail.collections.index'))
            ->post(route('retail.collections.fulfil', $promise))
            ->assertRedirect(route('retail.collections.index'));

        $promise->refresh();
        $this->assertSame(Promise::STATUS_FULFILLED, $promise->status);
        $this->assertNotNull($promise->fulfilled_at);

        $this->get(route('retail.collections.index'))
            ->assertOk()
            ->assertSee(__('retail.promise_fulfilled_on', ['date' => $promise->fulfilled_at->format('d/m/Y')]))
            ->assertDontSee(__('retail.promise_status_pending'))
            ->assertDontSee(__('retail.fulfil'))
            ->assertDontSee(route('retail.collections.fulfil', $promise));
    }

    public function test_new_pending_promise_takes_precedence_over_fulfilled_on_collections_page(): void
    {
        $this->retailShop();
        $party = $this->retailPartyWithDue('Precedence Customer');

        // First promise, fulfilled.
        $this->from(route('retail.collections.index'))
            ->post(route('retail.collections.promise', $party), [
                'promised_on' => today()->addDay()->toDateString(),
                'note' => 'First promise',
            ])
            ->assertRedirect(route('retail.collections.index'));

        $first = Promise::sole();
        $this->from(route('retail.collections.index'))
            ->post(route('retail.collections.fulfil', $first))
            ->assertRedirect(route('retail.collections.index'));
        $first->refresh();
        $fulfilledText = __('retail.promise_fulfilled_on', ['date' => $first->fulfilled_at->format('d/m/Y')]);

        // A fresh pending promise after the fulfilment.
        $secondOn = today()->addDays(3);
        $this->from(route('retail.collections.index'))
            ->post(route('retail.collections.promise', $party), [
                'promised_on' => $secondOn->toDateString(),
                'note' => 'Second promise',
            ])
            ->assertRedirect(route('retail.collections.index'));

        $this->assertSame(2, Promise::count());
        $second = Promise::whereKeyNot($first->id)->sole();
        $this->assertSame(Promise::STATUS_PENDING, $second->status);

        $this->get(route('retail.collections.index'))
            ->assertOk()
            ->assertSee(__('retail.promise_pending', ['date' => $secondOn->format('d/m/Y')]))
            ->assertSee(__('retail.promise_status_pending'))
            ->assertSee('Second promise')
            ->assertDontSee($fulfilledText);
    }

    public function test_promise_cancel_then_delete_removes_row(): void
    {
        $this->retailShop();
        $party = $this->retailPartyWithDue('Cancel Customer');
        $promisedOn = today()->addDays(2);

        $this->from(route('retail.collections.index'))
            ->post(route('retail.collections.promise', $party), [
                'promised_on' => $promisedOn->toDateString(),
                'note' => 'To be cancelled',
            ])
            ->assertRedirect(route('retail.collections.index'));

        $promise = Promise::sole();

        $this->from(route('retail.collections.index'))
            ->post(route('retail.collections.cancel', $promise))
            ->assertRedirect(route('retail.collections.index'));

        $promise->refresh();
        $this->assertSame(Promise::STATUS_CANCELLED, $promise->status);
        $this->assertNull($promise->fulfilled_at);

        $this->get(route('retail.collections.index'))
            ->assertOk()
            ->assertSee(__('retail.promise_cancelled', ['date' => $promisedOn->format('d/m/Y')]));

        $this->from(route('retail.collections.index'))
            ->delete(route('retail.collections.promise.destroy', $promise))
            ->assertRedirect(route('retail.collections.index'));

        $this->assertModelMissing($promise);
        $this->assertDatabaseMissing('promises', ['id' => $promise->id]);
        $this->assertSame(0, Promise::count());
    }

    // ---------------------------------------------------------------- Clinic: patient create / update

    public function test_patient_standalone_create_normalizes_phone_and_appears_in_index(): void
    {
        $this->clinicShop();

        // Must be served by patients.create, not captured by patients/{patient}.
        $this->get(route('clinic.patients.create'))
            ->assertOk()
            ->assertSee(__('clinic.new_patient'));

        $response = $this->post(route('clinic.patients.store'), [
            'name' => 'Standalone Patient',
            'phone' => '+91 98220 12345',
            'age' => '40',
            'sex' => 'male',
            'address' => 'Pune',
            'allergies' => 'Penicillin',
        ]);

        $patient = Patient::with('party')->sole();
        $response->assertRedirect(route('clinic.patients.show', $patient));

        $this->assertSame(1, Patient::count());
        $this->assertSame(1, Party::count());
        $this->assertSame('919822012345', $patient->party->phone);
        $this->assertDatabaseHas('parties', [
            'id' => $patient->party_id,
            'name' => 'Standalone Patient',
            'phone' => '919822012345',
        ]);
        $this->assertDatabaseHas('patients', ['id' => $patient->id, 'party_id' => $patient->party_id]);

        $this->get(route('clinic.patients.index'))
            ->assertOk()
            ->assertSee('Standalone Patient')
            ->assertSee('+919822012345');
    }

    public function test_patient_update_normalizes_formatted_phone_on_party(): void
    {
        $this->clinicShop();
        $patient = $this->clinicPatient('Update Patient', '9822012345');
        $this->assertSame('919822012345', $patient->party->phone);

        $this->put(route('clinic.patients.update', $patient), [
            'name' => 'Update Patient',
            'phone' => '+91 98900 54321',
            'age' => '41',
            'sex' => 'male',
            'address' => 'Nashik',
            'allergies' => 'Dust',
        ])->assertRedirect(route('clinic.patients.show', $patient));

        // Phone lives on the party row (patients has no phone column), so patient and party must agree.
        $fresh = Patient::with('party')->findOrFail($patient->id);
        $this->assertSame('919890054321', $fresh->party->phone);
        $this->assertDatabaseHas('parties', ['id' => $fresh->party_id, 'phone' => '919890054321']);
        $this->assertSame('Dust', $fresh->allergies);
    }

    public function test_patient_update_rejects_invalid_phone(): void
    {
        $this->clinicShop();
        $patient = $this->clinicPatient('Invalid Phone Patient', '9822012345');

        $this->put(route('clinic.patients.update', $patient), [
            'name' => 'Invalid Phone Patient',
            'phone' => '12345',
            'age' => '40',
            'sex' => 'male',
            'address' => '',
            'allergies' => '',
        ])->assertSessionHasErrors('phone');

        $fresh = Patient::with('party')->findOrFail($patient->id);
        $this->assertSame('919822012345', $fresh->party->phone);
    }

    // ---------------------------------------------------------------- Clinic: patient destroy

    public function test_patient_without_appointments_can_be_deleted_but_party_remains(): void
    {
        $this->clinicShop();
        $patient = $this->clinicPatient('Deletable Patient', '9822012345');
        $partyId = $patient->party_id;

        $this->delete(route('clinic.patients.destroy', $patient))
            ->assertRedirect(route('clinic.patients.index'));

        $this->assertModelMissing($patient);
        $this->assertDatabaseMissing('patients', ['id' => $patient->id]);
        $this->assertDatabaseHas('parties', ['id' => $partyId]);
        $this->assertNotNull(Party::find($partyId));
    }

    public function test_patient_with_appointment_cannot_be_deleted(): void
    {
        $this->clinicShop();
        $patient = $this->clinicPatient('History Patient', '9822012345');
        $this->book($patient, today()->toDateString(), null, 'fever');

        $this->from(route('clinic.patients.show', $patient))
            ->delete(route('clinic.patients.destroy', $patient))
            ->assertRedirect(route('clinic.patients.show', $patient))
            ->assertSessionHas('error');

        $this->assertModelExists($patient);
        $this->assertDatabaseHas('patients', ['id' => $patient->id]);
    }

    // ---------------------------------------------------------------- Clinic: appointment reschedule

    public function test_appointment_reschedule_same_date_keeps_token_and_updates_time_and_reason(): void
    {
        $this->clinicShop();
        $appointment = $this->book(
            $this->clinicPatient('Reschedule Same Day', '9822012345'),
            today()->toDateString(),
            '10:00',
            'fever',
        );
        $token = $appointment->token;

        $this->get(route('clinic.appointments.edit', $appointment))->assertOk();

        $this->put(route('clinic.appointments.update', $appointment), [
            'appointment_date' => today()->toDateString(),
            'time' => '11:30',
            'reason' => 'follow-up fever',
        ])->assertRedirect(route('clinic.today', ['date' => today()->toDateString()]));

        $fresh = $appointment->fresh();
        $this->assertSame($token, $fresh->token);
        $this->assertSame(today()->toDateString(), $fresh->appointment_date->toDateString());
        $this->assertSame('11:30', $fresh->time);
        $this->assertSame('follow-up fever', $fresh->reason);
    }

    public function test_appointment_reschedule_new_date_assigns_next_token_for_that_date(): void
    {
        $this->clinicShop();
        $tomorrow = today()->addDay()->toDateString();

        // Token 1 on the target date is already taken by another patient.
        $existing = $this->book($this->clinicPatient('Tomorrow First', '9822012345'), $tomorrow, null, null);
        $this->assertSame(1, $existing->token);

        $appointment = $this->book(
            $this->clinicPatient('Moving Patient', '9890012345'),
            today()->toDateString(),
            '10:00',
            'fever',
        );

        $this->put(route('clinic.appointments.update', $appointment), [
            'appointment_date' => $tomorrow,
            'time' => '12:00',
            'reason' => 'moved',
        ])->assertRedirect(route('clinic.today', ['date' => $tomorrow]));

        $fresh = $appointment->fresh();
        $this->assertSame($tomorrow, $fresh->appointment_date->toDateString());
        $this->assertSame(2, $fresh->token);
        $this->assertSame('12:00', $fresh->time);
        $this->assertSame('moved', $fresh->reason);
    }

    public function test_cancelled_appointment_cannot_be_rescheduled(): void
    {
        $this->clinicShop();
        $appointment = $this->book(
            $this->clinicPatient('Cancelled Patient', '9822012345'),
            today()->toDateString(),
            '10:00',
            'fever',
        );
        app(AppointmentService::class)->changeStatus($appointment, 'cancelled');
        $before = $appointment->fresh();

        $this->from(route('clinic.today'))
            ->put(route('clinic.appointments.update', $appointment), [
                'appointment_date' => today()->addDay()->toDateString(),
                'time' => '11:30',
                'reason' => 'should not apply',
            ])
            ->assertRedirect(route('clinic.today'))
            ->assertSessionHas('error');

        $fresh = $appointment->fresh();
        $this->assertSame($before->token, $fresh->token);
        $this->assertSame($before->appointment_date->toDateString(), $fresh->appointment_date->toDateString());
        $this->assertSame($before->time, $fresh->time);
        $this->assertSame($before->reason, $fresh->reason);
        $this->assertSame('cancelled', $fresh->status);
    }

    public function test_consulted_appointment_cannot_be_rescheduled(): void
    {
        $this->clinicShop();
        $appointment = $this->book(
            $this->clinicPatient('Done Patient', '9822012345'),
            today()->toDateString(),
            '10:00',
            'fever',
        );
        app(ConsultationService::class)->complete(
            $appointment,
            ['diagnosis' => 'Viral fever'],
            30000,
            'cash',
            'Consultation fee',
        );
        $before = $appointment->fresh();
        $this->assertSame('done', $before->status);

        $this->from(route('clinic.today'))
            ->put(route('clinic.appointments.update', $appointment), [
                'appointment_date' => today()->addDay()->toDateString(),
                'time' => '11:30',
                'reason' => 'should not apply',
            ])
            ->assertRedirect(route('clinic.today'))
            ->assertSessionHas('error');

        $fresh = $appointment->fresh();
        $this->assertSame($before->token, $fresh->token);
        $this->assertSame($before->appointment_date->toDateString(), $fresh->appointment_date->toDateString());
        $this->assertSame($before->time, $fresh->time);
        $this->assertSame($before->reason, $fresh->reason);
        $this->assertSame('done', $fresh->status);
    }

    // ---------------------------------------------------------------- Clinic: visits

    private function consultViaHttp(Appointment $appointment, array $overrides = []): \Illuminate\Testing\TestResponse
    {
        return $this->post(route('clinic.consult.store', $appointment), array_merge([
            'complaints' => 'Cough',
            'diagnosis' => 'Old diagnosis',
            'prescription' => 'Old prescription',
            'advice' => 'Rest',
            'fee' => '300',
            'pay_mode' => 'cash',
        ], $overrides));
    }

    public function test_visit_edit_updates_clinical_notes_but_not_fee_invoice(): void
    {
        $this->clinicShop();
        $appointment = $this->book(
            $this->clinicPatient('Visit Edit Patient', '9822012345'),
            today()->toDateString(),
            null,
            'cough',
        );

        $this->consultViaHttp($appointment)
            ->assertRedirect(route('clinic.visits.show', Visit::sole()));

        $visit = Visit::with('invoice')->sole();
        $this->assertNotNull($visit->invoice_id);
        $invoiceTotalBefore = $visit->invoice->total_paise;
        $this->assertSame(30000, $visit->fee_paise);
        $this->assertSame(1, Invoice::count());

        $this->get(route('clinic.visits.edit', $visit))
            ->assertOk()
            ->assertSee('Old diagnosis');

        $this->put(route('clinic.visits.update', $visit), [
            'complaints' => 'Cough and cold',
            'diagnosis' => 'New diagnosis',
            'prescription' => 'New prescription',
            'advice' => 'Review in a week',
        ])->assertRedirect(route('clinic.visits.show', $visit));

        $fresh = $visit->fresh();
        $this->assertSame('New diagnosis', $fresh->diagnosis);
        $this->assertSame('New prescription', $fresh->prescription);
        $this->assertSame('Cough and cold', $fresh->complaints);
        $this->assertSame('Review in a week', $fresh->advice);

        $this->assertSame(30000, $fresh->fee_paise);
        $this->assertSame($invoiceTotalBefore, $fresh->invoice->total_paise);
        $this->assertSame(1, Invoice::count());
    }

    public function test_duplicate_consult_does_not_create_second_visit_or_invoice(): void
    {
        $this->clinicShop();
        $appointment = $this->book(
            $this->clinicPatient('Duplicate Consult Patient', '9822012345'),
            today()->toDateString(),
            null,
            'cough',
        );

        $this->consultViaHttp($appointment)
            ->assertRedirect(route('clinic.visits.show', Visit::sole()));

        $this->assertSame(1, Visit::count());
        $this->assertSame(1, Invoice::count());
        $this->assertSame(1, Payment::count());
        $this->assertSame('done', $appointment->fresh()->status);

        // Second consult for the same appointment: friendly redirect with an error, never a 500 / duplicate rows.
        $this->from(route('clinic.today'))
            ->post(route('clinic.consult.store', $appointment), [
                'complaints' => 'Cough',
                'diagnosis' => 'Second diagnosis',
                'prescription' => 'Second prescription',
                'fee' => '300',
                'pay_mode' => 'cash',
            ])
            ->assertRedirect(route('clinic.today'))
            ->assertSessionHas('error');

        $this->assertSame(1, Visit::count());
        $this->assertSame(1, Invoice::count());
        $this->assertSame(1, Payment::count());
        $this->assertSame('Old diagnosis', Visit::sole()->diagnosis);
    }
}
