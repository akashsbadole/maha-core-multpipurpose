<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use App\Services\AuditLogger;
use App\Support\Email;
use App\Support\Phone;
use App\Support\UserSessions;
use App\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Users are not tenant-scoped by the global scope, so every lookup here filters by tenant explicitly. */
class StaffController extends Controller
{
    public function index(TenantContext $tenants): View
    {
        $users = User::where('tenant_id', $tenants->id())->orderBy('id')->get();
        $recentActivity = AuditLog::with('user')
            ->where('tenant_id', $tenants->id())
            ->latest('id')
            ->limit(20)
            ->get();

        return view('staff.index', [
            'users' => $users,
            'roles' => \App\Support\Permissions::roles(),
            'permissionCatalogue' => \App\Support\Permissions::catalogue(),
            'recentActivity' => $recentActivity,
        ]);
    }

    public function store(Request $request, TenantContext $tenants): RedirectResponse
    {
        $phone = Phone::normalize($request->input('phone'));
        if ($phone === null) {
            throw ValidationException::withMessages(['phone' => __('messages.phone_invalid')]);
        }
        $request->merge(['phone' => $phone]);

        $rawEmail = $request->input('email');
        $request->merge(['email' => is_string($rawEmail) ? Email::normalize($rawEmail) : $rawEmail]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'phone' => ['required', 'string', 'unique:users,phone'],
            'email' => ['nullable', 'email', 'max:120', 'unique:users,email'],
            'role' => ['nullable', Rule::in(['staff', 'accountant', 'viewer'])],
            'password' => ['required', 'string', 'min:8'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', Rule::in(\App\Support\Permissions::all())],
        ]);
        $data['role'] = $data['role'] ?? 'staff';

        User::create([
            'tenant_id' => $tenants->id(),
            'name' => $data['name'],
            'phone' => $data['phone'],
            'email' => $data['email'] ?? null,
            'role' => $data['role'],
            'password' => $data['password'],
            'permissions' => !empty($data['permissions']) ? array_values($data['permissions']) : null,
        ]);

        return back()->with('status', __('messages.saved'));
    }

    public function update(Request $request, int $user, TenantContext $tenants): RedirectResponse
    {
        $staff = User::where('tenant_id', $tenants->id())->whereIn('role', ['staff', 'accountant', 'viewer'])->findOrFail($user);

        $phone = Phone::normalize($request->input('phone'));
        if ($phone === null) {
            throw ValidationException::withMessages(['phone' => __('messages.phone_invalid')]);
        }
        $request->merge(['phone' => $phone]);

        $rawEmail = $request->input('email');
        $request->merge(['email' => is_string($rawEmail) ? Email::normalize($rawEmail) : $rawEmail]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'phone' => ['required', 'string', Rule::unique('users', 'phone')
                ->ignore($staff->id)],
            'email' => ['nullable', 'email', 'max:120', Rule::unique('users', 'email')->ignore($staff->id)],
            'role' => ['nullable', Rule::in(['staff', 'accountant', 'viewer'])],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', Rule::in(\App\Support\Permissions::all())],
            'clear_permissions' => ['nullable', 'boolean'],
        ]);

        $staff->update([
            'name' => $data['name'],
            'phone' => $data['phone'],
            'email' => $data['email'] ?? null,
            'role' => $data['role'] ?? $staff->role,
            'permissions' => $request->boolean('clear_permissions') ? null : (!empty($data['permissions']) ? array_values($data['permissions']) : $staff->permissions),
        ]);

        return back()->with('status', __('messages.saved'));
    }

    public function resetPassword(Request $request, int $user, TenantContext $tenants, AuditLogger $audit): RedirectResponse
    {
        $staff = User::where('tenant_id', $tenants->id())->whereIn('role', ['staff', 'accountant', 'viewer'])->findOrFail($user);

        $data = $request->validate(['password' => ['required', 'string', 'min:8']]);
        $staff->forceFill([
            'password' => $data['password'],
            'remember_token' => Str::random(60),
        ])->save();
        UserSessions::forgetUser($staff->id);
        $audit->record(AuditLog::EVENT_ADMIN_PASSWORD_RESET, $staff);

        return back()->with('status', __('settings.password_changed'));
    }

    public function destroy(Request $request, int $user, TenantContext $tenants): RedirectResponse
    {
        $staff = User::where('tenant_id', $tenants->id())->whereIn('role', ['staff', 'accountant', 'viewer'])->findOrFail($user);
        UserSessions::forgetUser($staff->id);
        $staff->delete();

        return back()->with('status', __('messages.saved'));
    }
}
