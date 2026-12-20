<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Tenant;
use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    private int $seq = 0;

    private function makeTenant(): Tenant
    {
        return Tenant::create([
            'name' => 'Reset Shop '.$this->seq,
            'slug' => 'reset-shop-'.(++$this->seq).'-'.Str::lower(Str::random(4)),
            'business_type' => 'retail',
        ]);
    }

    private function makeUser(Tenant $tenant, array $overrides = []): User
    {
        return User::create(array_merge([
            'tenant_id' => $tenant->id,
            'name' => 'Owner '.$this->seq,
            'phone' => (string) (919860000000 + (++$this->seq) * 13),
            'email' => 'owner'.$this->seq.'@example.com',
            'role' => 'owner',
            'password' => 'old-password-1',
            'is_active' => true,
        ], $overrides));
    }

    private function tokenFromNotification(ResetPasswordNotification $notification, User $user): string
    {
        $url = (string) $notification->toMail($user)->actionUrl;
        $path = (string) parse_url($url, PHP_URL_PATH);

        return rawurldecode(basename($path));
    }

    public function test_forgot_password_sends_reset_link_and_valid_token_resets_password(): void
    {
        Notification::fake();
        $tenant = $this->makeTenant();
        $user = $this->makeUser($tenant, ['email' => 'Owner@Example.COM']);
        $this->assertSame('owner@example.com', $user->fresh()->email);

        $this->withSession(['locale' => 'en'])->get('/forgot-password')
            ->assertOk()
            ->assertSee(__('messages.forgot_password'));

        $this->withSession(['locale' => 'en'])->from('/forgot-password')
            ->post('/forgot-password', ['email' => '  OWNER@Example.com '])
            ->assertRedirect('/forgot-password')
            ->assertSessionHas('status', __('messages.reset_link_sent'));

        $sent = null;
        Notification::assertSentTo($user, ResetPasswordNotification::class, function (ResetPasswordNotification $notification, array $channels) use (&$sent) {
            $sent = $notification;

            return $channels === ['mail'];
        });
        $this->assertNotNull($sent);

        $token = $this->tokenFromNotification($sent, $user);
        $this->assertNotSame('', $token);

        $row = DB::table('password_reset_tokens')->where('email', 'owner@example.com')->first();
        $this->assertNotNull($row);
        $this->assertNotSame($token, $row->token, 'The reset token must be stored hashed, not in plain text.');

        app()->setLocale('en');
        $mail = $sent->toMail($user);
        $this->assertSame(__('messages.reset_email_subject'), $mail->subject);
        $this->assertStringContainsString('/reset-password/'.$token, (string) $mail->actionUrl);
        $this->assertStringContainsString('email=owner%40example.com', (string) $mail->actionUrl);

        $this->withSession(['locale' => 'en'])
            ->get(route('password.reset', ['token' => $token, 'email' => 'Owner@Example.com']))
            ->assertOk()
            ->assertSee('value="owner@example.com"', false);

        $oldRemember = $user->remember_token;

        $this->withSession(['locale' => 'en'])
            ->post('/reset-password', [
                'token' => $token,
                'email' => 'OWNER@example.com',
                'password' => 'brand-new-pass-9',
                'password_confirmation' => 'brand-new-pass-9',
            ])
            ->assertRedirect(route('login'))
            ->assertSessionHas('status', __('messages.password_reset_success'));

        $fresh = $user->fresh();
        $this->assertTrue(Hash::check('brand-new-pass-9', $fresh->password));
        $this->assertFalse(Hash::check('old-password-1', $fresh->password));
        $this->assertNotSame($oldRemember, $fresh->remember_token);
        $this->assertNull(DB::table('password_reset_tokens')->where('email', 'owner@example.com')->first());

        $this->assertDatabaseHas('audit_logs', [
            'event' => 'password_reset_requested',
            'auditable_type' => User::class,
            'auditable_id' => $user->id,
            'tenant_id' => $tenant->id,
            'user_id' => null,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'event' => 'password_reset',
            'auditable_type' => User::class,
            'auditable_id' => $user->id,
            'tenant_id' => $tenant->id,
            'user_id' => null,
        ]);
        $this->assertSame(0, AuditLog::where('event', 'updated')
            ->where('auditable_type', User::class)
            ->where('auditable_id', $user->id)
            ->count(), 'Password resets must not also write a generic updated audit row.');

        $this->post('/login', ['phone' => $user->phone, 'password' => 'old-password-1'])
            ->assertSessionHasErrors('phone');
        $this->assertGuest();

        $this->post('/login', ['phone' => $user->phone, 'password' => 'brand-new-pass-9'])
            ->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($fresh);
    }

    public function test_forgot_password_is_neutral_for_unknown_and_inactive_accounts(): void
    {
        Notification::fake();
        $tenant = $this->makeTenant();
        $active = $this->makeUser($tenant, ['email' => 'active@example.com']);
        $inactive = $this->makeUser($tenant, ['email' => 'inactive@example.com', 'is_active' => false]);

        foreach (['nobody@example.com', 'inactive@example.com'] as $email) {
            $this->from('/forgot-password')
                ->post('/forgot-password', ['email' => $email])
                ->assertRedirect('/forgot-password')
                ->assertSessionHasNoErrors()
                ->assertSessionHas('status', __('messages.reset_link_sent'));
        }

        Notification::assertNotSentTo($active, ResetPasswordNotification::class);
        Notification::assertNotSentTo($inactive, ResetPasswordNotification::class);
        Notification::assertNothingSent();
        $this->assertSame(0, AuditLog::where('event', 'password_reset_requested')->count());

        // Even a valid broker token cannot reset an inactive account.
        $token = Password::createToken($inactive);
        $this->post('/reset-password', [
            'token' => $token,
            'email' => 'inactive@example.com',
            'password' => 'new-password-9',
            'password_confirmation' => 'new-password-9',
        ])->assertSessionHasErrors('email');

        $this->assertTrue(Hash::check('old-password-1', $inactive->fresh()->password));
        $this->assertSame(0, AuditLog::where('event', 'password_reset')->count());
    }

    public function test_reset_rejects_invalid_expired_and_reused_tokens(): void
    {
        $tenant = $this->makeTenant();
        $user = $this->makeUser($tenant, ['email' => 'reset@example.com']);

        $this->withSession(['locale' => 'en'])->post('/reset-password', [
            'token' => 'not-a-real-token',
            'email' => 'reset@example.com',
            'password' => 'changed-pass-1',
            'password_confirmation' => 'changed-pass-1',
        ])->assertSessionHasErrors('email');
        $this->assertTrue(Hash::check('old-password-1', $user->fresh()->password));

        $validToken = Password::createToken($user);

        $this->post('/reset-password', [
            'token' => $validToken,
            'email' => 'reset@example.com',
            'password' => 'short',
            'password_confirmation' => 'short',
        ])->assertSessionHasErrors('password');

        $this->post('/reset-password', [
            'token' => $validToken,
            'email' => 'reset@example.com',
            'password' => 'changed-pass-1',
            'password_confirmation' => 'different-pass-1',
        ])->assertSessionHasErrors('password');

        DB::table('password_reset_tokens')->where('email', 'reset@example.com')
            ->update(['created_at' => now()->subMinutes(61)]);

        $this->post('/reset-password', [
            'token' => $validToken,
            'email' => 'reset@example.com',
            'password' => 'changed-pass-1',
            'password_confirmation' => 'changed-pass-1',
        ])->assertSessionHasErrors('email');
        $this->assertTrue(Hash::check('old-password-1', $user->fresh()->password));

        $freshToken = Password::createToken($user);
        $this->post('/reset-password', [
            'token' => $freshToken,
            'email' => 'reset@example.com',
            'password' => 'changed-pass-1',
            'password_confirmation' => 'changed-pass-1',
        ])->assertRedirect(route('login'));
        $this->assertTrue(Hash::check('changed-pass-1', $user->fresh()->password));

        // The token is consumed by the first successful reset.
        $this->post('/reset-password', [
            'token' => $freshToken,
            'email' => 'reset@example.com',
            'password' => 'another-pass-1',
            'password_confirmation' => 'another-pass-1',
        ])->assertSessionHasErrors('email');
        $this->assertTrue(Hash::check('changed-pass-1', $user->fresh()->password));
    }

    public function test_password_change_keeps_current_session_and_revokes_old_sessions(): void
    {
        $tenant = $this->makeTenant();
        $user = $this->makeUser($tenant, ['phone' => '919860001234', 'email' => 'session@example.com']);

        $this->actingAs($user)->get('/dashboard')->assertOk();

        $this->actingAs($user)->post(route('account.password'), [
            'current_password' => 'not-the-current-password',
            'password' => 'new-password-2',
            'password_confirmation' => 'new-password-2',
        ])->assertSessionHasErrors('current_password');
        $this->assertTrue(Hash::check('old-password-1', $user->fresh()->password));

        $guard = Auth::guard('web');
        $oldFingerprint = $guard->hashPasswordForCookie($user->getAuthPassword());
        $oldRemember = $user->remember_token;

        $this->actingAs($user)->post(route('account.password'), [
            'current_password' => 'old-password-1',
            'password' => 'new-password-2',
            'password_confirmation' => 'new-password-2',
        ])->assertSessionHasNoErrors();

        $fresh = $user->fresh();
        $this->assertTrue(Hash::check('new-password-2', $fresh->password));
        $this->assertNotSame($oldRemember, $fresh->remember_token);

        // The browser that changed the password stays signed in.
        $this->get('/dashboard')->assertOk();
        $this->assertAuthenticatedAs($fresh);

        // Another browser still carrying the pre-change fingerprint is logged out.
        $oldSessionKey = 'auth_password_hash_'.$guard->getName().'_'.$user->id;
        $this->actingAs($fresh)->withSession([$oldSessionKey => $oldFingerprint])
            ->get('/dashboard')
            ->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_password_reset_removes_session_rows_and_invalidates_old_browser_sessions(): void
    {
        $tenant = $this->makeTenant();
        $user = $this->makeUser($tenant, ['email' => 'sessions@example.com']);
        $guard = Auth::guard('web');
        $oldFingerprint = $guard->hashPasswordForCookie($user->getAuthPassword());
        $oldRemember = $user->remember_token;

        DB::table('sessions')->insert([
            'id' => 'old-session-id',
            'user_id' => $user->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'test',
            'payload' => '',
            'last_activity' => now()->getTimestamp(),
        ]);

        $token = Password::createToken($user);
        $this->post('/reset-password', [
            'token' => $token,
            'email' => $user->email,
            'password' => 'reset-pass-123',
            'password_confirmation' => 'reset-pass-123',
        ])->assertRedirect(route('login'));

        $fresh = $user->fresh();
        $this->assertNotSame($oldRemember, $fresh->remember_token);
        $this->assertSame(0, DB::table('sessions')->where('user_id', $user->id)->count());

        $key = 'auth_password_hash_'.$guard->getName().'_'.$user->id;
        $this->actingAs($fresh)->withSession([$key => $oldFingerprint])
            ->get('/dashboard')
            ->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_forgot_password_throttles_broker_and_route(): void
    {
        Notification::fake();
        $tenant = $this->makeTenant();
        $user = $this->makeUser($tenant, ['email' => 'throttle@example.com']);

        $this->from('/forgot-password')->post('/forgot-password', ['email' => 'throttle@example.com'])
            ->assertRedirect('/forgot-password')
            ->assertSessionHas('status', __('messages.reset_link_sent'));
        $this->from('/forgot-password')->post('/forgot-password', ['email' => 'throttle@example.com'])
            ->assertRedirect('/forgot-password')
            ->assertSessionHas('status', __('messages.reset_link_sent'));

        Notification::assertSentToTimes($user, ResetPasswordNotification::class, 1);

        // Six requests per minute are allowed on the route; the seventh is blocked.
        for ($i = 0; $i < 4; $i++) {
            $this->post('/forgot-password', ['email' => 'nobody'.$i.'@example.com']);
        }

        $this->post('/forgot-password', ['email' => 'nobody-final@example.com'])->assertStatus(429);
    }

    public function test_account_email_update_requires_current_password_normalizes_and_stays_unique(): void
    {
        $tenant = $this->makeTenant();
        $user = $this->makeUser($tenant, ['email' => 'old@example.com']);
        $this->makeUser($tenant, ['email' => 'taken@example.com']);

        $this->actingAs($user)->get(route('account.password.edit'))
            ->assertOk()
            ->assertSee(route('account.email'), false);

        $this->actingAs($user)->post(route('account.email'), [
            'email' => 'new@example.com',
            'current_password' => 'wrong-password',
        ])->assertSessionHasErrors('current_password');
        $this->assertSame('old@example.com', $user->fresh()->email);

        $this->actingAs($user)->post(route('account.email'), [
            'email' => 'new@example.com',
        ])->assertSessionHasErrors('current_password');
        $this->assertSame('old@example.com', $user->fresh()->email);

        $this->actingAs($user)->post(route('account.email'), [
            'email' => 'taken@example.com',
            'current_password' => 'old-password-1',
        ])->assertSessionHasErrors('email');
        $this->assertSame('old@example.com', $user->fresh()->email);

        $token = Password::createToken($user);
        $this->assertNotSame('', $token);
        $this->assertDatabaseHas('password_reset_tokens', ['email' => 'old@example.com']);

        $this->actingAs($user)->post(route('account.email'), [
            'email' => '  New.Owner@Example.com ',
            'current_password' => 'old-password-1',
        ])->assertSessionHasNoErrors();

        $this->assertSame('new.owner@example.com', $user->fresh()->email);
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => 'old@example.com']);

        $updated = AuditLog::where('event', 'updated')
            ->where('auditable_type', User::class)
            ->where('auditable_id', $user->id)
            ->orderBy('id')
            ->firstOrFail();
        $this->assertSame('old@example.com', $updated->old_values['email']);
        $this->assertSame('new.owner@example.com', $updated->new_values['email']);
        $this->assertStringNotContainsString('old-password-1', (string) json_encode($updated->new_values));

        // Clearing the email is allowed; phone remains the login identifier.
        $this->actingAs($user)->post(route('account.email'), [
            'email' => '',
            'current_password' => 'old-password-1',
        ])->assertSessionHasNoErrors();
        $this->assertNull($user->fresh()->email);
    }

    public function test_reset_form_escapes_token_and_email_and_normalizes_query_email(): void
    {
        $token = '"><img src=x onerror=alert(1)>';
        $email = '" onfocus="alert(2)@Example.com';

        $response = $this->withSession(['locale' => 'en'])->get(
            '/reset-password/'.rawurlencode($token).'?email='.rawurlencode($email)
        );
        $response->assertOk();
        $response->assertDontSee($token, false);
        $response->assertDontSee('" onfocus="alert(2)@example.com', false);
        $this->assertStringContainsString('&lt;img src=x onerror=alert(1)&gt;', $response->getContent());

        $normal = $this->withSession(['locale' => 'en'])->get(
            '/reset-password/abc123?email='.rawurlencode(' USER@Example.COM ')
        );
        $normal->assertOk()->assertSee('value="user@example.com"', false);
    }
}
