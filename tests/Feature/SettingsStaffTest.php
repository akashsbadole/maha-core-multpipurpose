<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SettingsStaffTest extends TestCase
{
    use RefreshDatabase;

    private function owner(string $name = 'Shop', string $phone = '919876543210'): User
    {
        $t = Tenant::create(['name' => $name, 'slug' => strtolower($name), 'business_type' => 'retail']);

        return User::create(['tenant_id' => $t->id, 'name' => 'Owner', 'phone' => $phone, 'role' => 'owner', 'password' => 'secret-pass-1']);
    }

    public function test_owner_can_update_business_details_with_valid_gstin(): void
    {
        $owner = $this->owner();

        $this->actingAs($owner)->put(route('settings.update'), [
            'name' => 'Patil Traders', 'phone' => '98220 12345', 'address' => 'Nagpur', 'gstin' => '27aapfu0939f1zv', 'invoice_prefix' => 'pt',
        ])->assertRedirect(route('settings.edit'));

        $t = $owner->tenant->fresh();
        $this->assertSame('Patil Traders', $t->name);
        $this->assertSame('919822012345', $t->phone);
        $this->assertSame('27AAPFU0939F1ZV', $t->gstin);
        $this->assertSame('PT', $t->invoice_prefix);
    }

    public function test_invalid_gstin_is_rejected_and_blank_token_keeps_the_stored_one(): void
    {
        $owner = $this->owner();
        $owner->tenant->update(['whatsapp_phone_number_id' => '12345', 'whatsapp_token' => 'secret-token']);

        $this->actingAs($owner)->put(route('settings.update'), [
            'name' => 'Shop', 'gstin' => '27AAPFU0939F1ZX', 'invoice_prefix' => 'INV',
        ])->assertSessionHasErrors('gstin');

        $this->actingAs($owner)->put(route('settings.update'), [
            'name' => 'Shop', 'invoice_prefix' => 'INV', 'whatsapp_token' => '',
        ])->assertSessionHasNoErrors();

        $this->assertSame('secret-token', $owner->tenant->fresh()->whatsapp_token);
    }

    public function test_staff_cannot_open_settings_or_staff_pages_but_can_change_own_password(): void
    {
        $owner = $this->owner();
        $staff = User::create(['tenant_id' => $owner->tenant_id, 'name' => 'Clerk', 'phone' => '919876500009', 'role' => 'staff', 'password' => 'clerk-pass-1']);

        $this->actingAs($staff)->get(route('settings.edit'))->assertForbidden();
        $this->actingAs($staff)->get(route('staff.index'))->assertForbidden();

        $this->actingAs($staff)->post(route('account.password'), [
            'current_password' => 'clerk-pass-1', 'password' => 'new-clerk-pass', 'password_confirmation' => 'new-clerk-pass',
        ])->assertSessionHasNoErrors();
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('new-clerk-pass', $staff->fresh()->password));
    }

    public function test_owner_manages_only_own_staff(): void
    {
        $owner = $this->owner('Alpha', '919876543210');
        $other = $this->owner('Beta', '919876543211');
        $foreignStaff = User::create(['tenant_id' => $other->tenant_id, 'name' => 'Other clerk', 'phone' => '919876500010', 'role' => 'staff', 'password' => 'clerk-pass-1']);

        $this->actingAs($owner)->post(route('staff.store'), ['name' => 'My clerk', 'phone' => '98765 00011', 'password' => 'clerk-pass-2'])
            ->assertSessionHasNoErrors();
        $this->assertSame(1, User::where('tenant_id', $owner->tenant_id)->where('role', 'staff')->count());

        $this->actingAs($owner)->post(route('staff.password', $foreignStaff->id), ['password' => 'hijack-pass-1'])->assertNotFound();
        $this->actingAs($owner)->delete(route('staff.destroy', $foreignStaff->id))->assertNotFound();
        $this->assertSame(1, User::whereKey($foreignStaff->id)->count());
    }
}
