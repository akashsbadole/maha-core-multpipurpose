<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Tenant;
use App\Models\User;
use App\Services\AuditLogger;
use App\Support\Email;
use App\Support\Phone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(Request $request, AuditLogger $audit): RedirectResponse
    {
        $request->validate(['phone' => ['required', 'string'], 'password' => ['required', 'string']]);

        $phone = Phone::normalize($request->input('phone'));

        if ($phone === null || ! Auth::attempt(['phone' => $phone, 'password' => $request->input('password')], $request->boolean('remember'))) {
            throw ValidationException::withMessages(['phone' => __('messages.auth_failed')]);
        }

        if (! Auth::user()->is_active) {
            Auth::logout();

            throw ValidationException::withMessages(['phone' => __('messages.auth_inactive')]);
        }

        $user = Auth::user();
        $user->update(['last_login_at' => now()]);

        $request->session()->regenerate();

        $audit->record(AuditLog::EVENT_LOGIN, $user);

        if ($user->isSuperAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        return redirect()->intended(route('dashboard'));
    }

    public function showRegister(): View
    {
        return view('auth.register');
    }

    public function register(Request $request, AuditLogger $audit): RedirectResponse
    {
        $phone = Phone::normalize($request->input('phone'));
        if ($phone === null) {
            throw ValidationException::withMessages(['phone' => __('messages.phone_invalid')]);
        }
        $request->merge(['phone' => $phone]);

        $rawEmail = $request->input('email');
        $request->merge(['email' => is_string($rawEmail) ? Email::normalize($rawEmail) : $rawEmail]);

        $data = $request->validate([
            'business_name' => ['required', 'string', 'max:120'],
            'business_type' => ['required', Rule::in(Tenant::TYPES)],
            'name' => ['required', 'string', 'max:80'],
            'phone' => ['required', 'string', 'unique:users,phone'],
            'email' => ['nullable', 'email', 'max:120', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = DB::transaction(function () use ($data) {
            $tenant = Tenant::create([
                'name' => $data['business_name'],
                'slug' => (Str::slug($data['business_name']) ?: 'biz') . '-' . Str::lower(Str::random(5)),
                'business_type' => $data['business_type'],
                'phone' => $data['phone'],
                'trial_ends_at' => now()->addDays(30),
            ]);

            return User::create([
                'tenant_id' => $tenant->id,
                'name' => $data['name'],
                'phone' => $data['phone'],
                'email' => $data['email'] ?? null,
                'role' => 'owner',
                'password' => $data['password'],
            ]);
        });

        Auth::login($user);
        $request->session()->regenerate();

        $audit->record(AuditLog::EVENT_LOGIN, $user);

        return redirect()->route('dashboard');
    }

    public function logout(Request $request, AuditLogger $audit): RedirectResponse
    {
        if (Auth::user() !== null) {
            $audit->record(AuditLog::EVENT_LOGOUT, Auth::user());
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
