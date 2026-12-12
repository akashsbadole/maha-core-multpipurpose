<?php

namespace Tests\Feature;

use App\Models\Party;
use App\Models\Tenant;
use App\Models\User;
use App\Society\Models\ChargeHead;
use App\Society\Models\Complaint;
use App\Society\Models\Flat;
use App\Society\Models\Notice;
use App\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SocietyCrudTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    private User $owner;

    private function societyOwner(): User
    {
        $this->tenant = Tenant::create(['name' => 'Sai Society', 'slug' => 'sai-society', 'business_type' => 'society']);
        app(TenantContext::class)->set($this->tenant);

        $this->owner = User::create(['tenant_id' => $this->tenant->id, 'name' => 'Secretary', 'phone' => '919876543210', 'password' => 'secret-pass-1']);

        return $this->owner;
    }

    private function member(string $name = 'Suresh Patil', string $phone = '9822012345'): Party
    {
        return Party::create(['name' => $name, 'phone' => $phone]);
    }

    private function flat(?Party $party = null, string $wing = 'A', string $number = '101'): Flat
    {
        return Flat::create([
            'wing' => $wing,
            'number' => $number,
            'area_sqft' => 850,
            'party_id' => $party?->id,
            'occupancy' => $party ? 'owner' : 'vacant',
        ]);
    }

    private function chargeHead(array $overrides = []): ChargeHead
    {
        return ChargeHead::create($overrides + [
            'name' => 'Maintenance',
            'calc_type' => 'per_sqft',
            'amount_paise' => 350,
            'gst_rate' => '0',
            'active' => true,
        ]);
    }

    public function test_flat_show_displays_wing_number_and_member_and_import_route_still_works(): void
    {
        $owner = $this->societyOwner();
        $flat = $this->flat($this->member());

        $this->actingAs($owner)
            ->get(route('society.flats.show', $flat))
            ->assertOk()
            ->assertSee('A-101', false)
            ->assertSee('101', false)
            ->assertSee('Suresh Patil', false);

        // "/flats/import" must not be swallowed by the "/flats/{flat}" route.
        $this->actingAs($owner)
            ->get(route('society.flats.import'))
            ->assertOk()
            ->assertSee('name="rows"', false);
    }

    public function test_clean_flat_can_be_deleted(): void
    {
        $owner = $this->societyOwner();
        $flat = $this->flat($this->member());

        $this->actingAs($owner)
            ->delete(route('society.flats.destroy', $flat))
            ->assertRedirect(route('society.flats.index'))
            ->assertSessionHas('status')
            ->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('flats', ['id' => $flat->id]);
        $this->assertSame(0, Flat::count());
    }

    public function test_flat_with_complaint_cannot_be_deleted(): void
    {
        $owner = $this->societyOwner();
        $flat = $this->flat($this->member());
        Complaint::create([
            'flat_id' => $flat->id,
            'category' => 'plumbing',
            'title' => 'Tap leaking in kitchen',
            'description' => 'Kitchen tap leaking since morning',
            'status' => 'open',
        ]);

        $this->actingAs($owner)
            ->from(route('society.flats.show', $flat))
            ->delete(route('society.flats.destroy', $flat))
            ->assertRedirect(route('society.flats.show', $flat))
            ->assertSessionHas('error', __('society.flat_delete_blocked'));

        $this->assertDatabaseHas('flats', ['id' => $flat->id]);
    }

    public function test_flat_with_maintenance_bill_cannot_be_deleted(): void
    {
        $owner = $this->societyOwner();
        $flat = $this->flat($this->member());
        $this->chargeHead(['calc_type' => 'fixed', 'amount_paise' => 50000]);

        $this->actingAs($owner)
            ->from(route('society.billing.index'))
            ->post(route('society.billing.store'), [
                'period' => '2026-12',
                'issue_date' => '2026-12-01',
                'due_date' => '2026-12-15',
            ])
            ->assertRedirect(route('society.billing.index'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('maintenance_bills', ['flat_id' => $flat->id, 'period' => '2026-12']);

        $this->actingAs($owner)
            ->from(route('society.flats.show', $flat))
            ->delete(route('society.flats.destroy', $flat))
            ->assertRedirect(route('society.flats.show', $flat))
            ->assertSessionHas('error', __('society.flat_delete_blocked'));

        $this->assertDatabaseHas('flats', ['id' => $flat->id]);
    }

    public function test_charge_head_edit_page_and_update_preserves_active(): void
    {
        $owner = $this->societyOwner();
        $head = $this->chargeHead();

        $this->actingAs($owner)
            ->get(route('society.charges.edit', $head))
            ->assertOk()
            ->assertSee('Maintenance', false);

        $this->actingAs($owner)
            ->put(route('society.charges.update', $head), [
                'name' => 'Maintenance Revised',
                'calc_type' => 'fixed',
                'amount' => '600.50',
                'gst_rate' => '5',
            ])
            ->assertRedirect(route('society.charges.index'))
            ->assertSessionHas('status')
            ->assertSessionHasNoErrors();

        $head->refresh();
        $this->assertSame('Maintenance Revised', $head->name);
        $this->assertSame('fixed', $head->calc_type);
        $this->assertSame(60050, $head->amount_paise);
        $this->assertSame(5.0, (float) $head->gst_rate);
        $this->assertTrue($head->active);
    }

    public function test_charge_head_edit_of_other_tenant_is_not_found(): void
    {
        $owner = $this->societyOwner();

        $other = Tenant::create(['name' => 'Beta Society', 'slug' => 'beta-society', 'business_type' => 'society']);
        $foreignId = app(TenantContext::class)->run($other, fn () => $this->chargeHead(['name' => 'Foreign Charge'])->id);

        $payload = [
            'name' => 'Hijacked Charge',
            'calc_type' => 'fixed',
            'amount' => '600.50',
            'gst_rate' => '5',
        ];

        $this->actingAs($owner)
            ->get(route('society.charges.edit', $foreignId))
            ->assertNotFound();

        $this->actingAs($owner)
            ->put(route('society.charges.update', $foreignId), $payload)
            ->assertNotFound();

        $this->assertDatabaseHas('charge_heads', ['id' => $foreignId, 'name' => 'Foreign Charge']);
    }

    public function test_complaint_create_show_edit_and_update(): void
    {
        $owner = $this->societyOwner();
        $member = $this->member();
        $firstFlat = $this->flat($member, 'A', '101');
        $secondFlat = $this->flat($member, 'B', '202');

        $this->actingAs($owner)
            ->post(route('society.complaints.store'), [
                'flat_id' => $firstFlat->id,
                'category' => 'plumbing',
                'title' => 'Tap leaking in kitchen',
                'description' => 'Kitchen tap leaking since morning',
            ])
            ->assertRedirect(route('society.complaints.index'))
            ->assertSessionHas('status')
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('complaints', [
            'flat_id' => $firstFlat->id,
            'category' => 'plumbing',
            'title' => 'Tap leaking in kitchen',
            'status' => 'open',
        ]);

        $complaint = Complaint::where('title', 'Tap leaking in kitchen')->firstOrFail();

        $this->actingAs($owner)
            ->get(route('society.complaints.show', $complaint))
            ->assertOk()
            ->assertSee('Tap leaking in kitchen', false)
            ->assertSee('Kitchen tap leaking since morning', false)
            ->assertSee('A-101', false);

        $this->actingAs($owner)
            ->get(route('society.complaints.edit', $complaint))
            ->assertOk()
            ->assertSee('Tap leaking in kitchen', false);

        $this->actingAs($owner)
            ->put(route('society.complaints.update', $complaint), [
                'flat_id' => $secondFlat->id,
                'category' => 'electrical',
                'title' => 'Kitchen lights flickering',
                'description' => 'Lights flicker every evening',
                'status' => 'in_progress',
                'resolution_note' => 'Checking the wiring',
            ])
            ->assertRedirect(route('society.complaints.show', $complaint))
            ->assertSessionHas('status')
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('complaints', [
            'id' => $complaint->id,
            'flat_id' => $secondFlat->id,
            'category' => 'electrical',
            'title' => 'Kitchen lights flickering',
            'description' => 'Lights flicker every evening',
            'status' => 'in_progress',
        ]);

        $complaint->refresh();
        $this->assertSame('Checking the wiring', $complaint->resolution_note);
        $this->assertNull($complaint->resolved_at);
    }

    public function test_complaint_quick_status_form_and_delete(): void
    {
        $owner = $this->societyOwner();
        $flat = $this->flat($this->member());
        $complaint = Complaint::create([
            'flat_id' => $flat->id,
            'category' => 'lift',
            'title' => 'Lift stuck between floors',
            'description' => 'Lift stops near the first floor',
            'status' => 'open',
        ]);

        $this->actingAs($owner)
            ->from(route('society.complaints.index'))
            ->post(route('society.complaints.status', $complaint), [
                'status' => 'resolved',
                'resolution_note' => 'Lift repaired and tested',
            ])
            ->assertRedirect(route('society.complaints.index'))
            ->assertSessionHas('status')
            ->assertSessionHasNoErrors();

        $complaint->refresh();
        $this->assertSame('resolved', $complaint->status);
        $this->assertSame('Lift repaired and tested', $complaint->resolution_note);
        $this->assertNotNull($complaint->resolved_at);

        $this->actingAs($owner)
            ->delete(route('society.complaints.destroy', $complaint))
            ->assertRedirect(route('society.complaints.index'))
            ->assertSessionHas('status')
            ->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('complaints', ['id' => $complaint->id]);
        $this->assertSame(0, Complaint::count());
    }

    public function test_notice_create_edit_update_show_reflects_changes_and_delete(): void
    {
        $owner = $this->societyOwner();

        $this->actingAs($owner)
            ->post(route('society.notices.store'), [
                'title' => 'Water supply notice',
                'body' => 'Water supply will remain available as usual.',
                'posted_on' => '2026-12-01',
            ])
            ->assertSessionHas('status')
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('notices', [
            'title' => 'Water supply notice',
            'pinned' => 0,
        ]);

        $notice = Notice::where('title', 'Water supply notice')->firstOrFail();

        $this->actingAs($owner)
            ->get(route('society.notices.edit', $notice))
            ->assertOk()
            ->assertSee('Water supply notice', false);

        $this->actingAs($owner)
            ->put(route('society.notices.update', $notice), [
                'title' => 'Water supply rescheduled',
                'body' => 'Water supply will be off on Sunday for maintenance.',
                'posted_on' => '2026-12-02',
                'pinned' => '1',
            ])
            ->assertRedirect(route('society.notices.show', $notice))
            ->assertSessionHas('status')
            ->assertSessionHasNoErrors();

        $notice->refresh();
        $this->assertSame('Water supply rescheduled', $notice->title);
        $this->assertSame('Water supply will be off on Sunday for maintenance.', $notice->body);
        $this->assertSame('2026-12-02', $notice->posted_on->toDateString());
        $this->assertTrue($notice->pinned);

        $this->actingAs($owner)
            ->get(route('society.notices.show', $notice))
            ->assertOk()
            ->assertSee('Water supply rescheduled', false)
            ->assertSee('Water supply will be off on Sunday for maintenance.', false)
            ->assertDontSee('Water supply notice', false);

        $this->actingAs($owner)
            ->delete(route('society.notices.destroy', $notice))
            ->assertRedirect(route('society.notices.index'))
            ->assertSessionHas('status')
            ->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('notices', ['id' => $notice->id]);
        $this->assertSame(0, Notice::count());
    }
}
