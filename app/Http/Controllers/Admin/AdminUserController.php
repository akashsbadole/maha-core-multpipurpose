<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Tenant;
use App\Models\User;
use App\Services\AuditLogger;
use App\Support\Email;
use App\Support\Permissions;
use App\Support\Phone;
use App\Support\UserSessions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AdminUserController extends Controller
{
    public function index(Request $request): View
    {
        $users = User::with('tenant')
            ->when(filled($request->input('q')), function ($query) use ($request) {
                $q = '%' . trim((string) $request->input('q')) . '%';
                $query->where(function ($query) use ($q) {
                    $query->where('name', 'like', $q)
                        ->orWhere('phone', 'like', $q)
                        ->orWhere('email', 'like', $q)
                        ->orWhereHas('tenant', fn ($tenant) => $tenant->where('name', 'like', $q));
                });
            })
            ->when(filled($request->input('role')) && in_array($request->input('role'), User::ROLES, true), fn ($query) => $query->where('role', $request->input('role')))
            ->when($request->input('status') === 'active', fn ($query) => $query->where('is_active', true))
            ->when($request->input('status') === 'inactive', fn ($query) => $query->where('is_active', false))
            ->when(filled($request->input('business_type')) && in_array($request->input('business_type'), Tenant::TYPES, true), fn ($query) => $query->whereHas('tenant', fn ($tenant) => $tenant->where('business_type', $request->input('business_type'))))
            ->when(filled($request->input('tenant_id')) && is_numeric($request->input('tenant_id')), fn ($query) => $query->where('tenant_id', (int) $request->input('tenant_id')))
            ->orderBy('name')
            ->orderBy('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.users.index', array_merge([
            'users' => $users,
            'tenants' => Tenant::orderBy('name')->get(['id', 'name', 'business_type']),
        ], $this->roleData()));
    }

    public function create(): View
    {
        return view('admin.users.create', array_merge(['user' => null], $this->formData()));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateUser($request, null, true);

        if ($data['role'] !== User::ROLE_SUPER_ADMIN && blank($data['tenant_id'])) {
            throw ValidationException::withMessages(['tenant_id' => __('admin.tenant_required')]);
        }

        $user = DB::transaction(function () use ($request, $data) {
            if ($data['role'] === User::ROLE_OWNER && $data['tenant_id'] !== null) {
                $this->transferOwnership($data['tenant_id'], null);
            }

            $attributes = [
                'name' => trim($data['name']),
                'phone' => $data['phone'],
                'email' => $data['email'],
                'role' => $data['role'],
                'tenant_id' => $data['tenant_id'],
                'is_active' => $request->boolean('is_active'),
                'password' => $data['password'],
                'permissions' => $this->resolvePermissions($request, $data, null),
            ];

            return User::create($attributes);
        });

        return redirect()->route('admin.users.show', $user)->with('status', __('messages.saved'));
    }

    public function show(User $user): View
    {
        $user->loadMissing('tenant');

        $effective = $user->effectivePermissions();
        $effectiveByGroup = [];
        foreach (Permissions::catalogue() as $group => $permissions) {
            $groupPermissions = array_filter($permissions, fn ($key) => in_array($key, $effective, true), ARRAY_FILTER_USE_KEY);
            if ($groupPermissions !== []) {
                $effectiveByGroup[$group] = $groupPermissions;
            }
        }

        return view('admin.users.show', [
            'user' => $user,
            'effectiveByGroup' => $effectiveByGroup,
            'isSelf' => $user->id === auth()->id(),
        ]);
    }

    public function edit(User $user): View
    {
        return view('admin.users.edit', array_merge(['user' => $user], $this->formData()));
    }

    public function update(Request $request, User $user, AuditLogger $audit): RedirectResponse
    {
        $data = $this->validateUser($request, $user, false);
        $newIsActive = $request->boolean('is_active');
        $passwordChanged = filled($data['password'] ?? null);
        $isDeactivating = $user->is_active && ! $newIsActive;
        $isSelf = $user->id === auth()->id();

        if ($isSelf && $data['role'] !== $user->role) {
            throw ValidationException::withMessages(['role' => __('admin.guard_self_demote')]);
        }

        if ($isSelf && $isDeactivating) {
            throw ValidationException::withMessages(['is_active' => __('admin.guard_self_deactivate')]);
        }

        if ($this->isLastActiveSuperAdmin($user) && $data['role'] !== User::ROLE_SUPER_ADMIN) {
            throw ValidationException::withMessages(['role' => __('admin.guard_last_super_demote')]);
        }

        if ($this->isLastActiveSuperAdmin($user) && $isDeactivating) {
            throw ValidationException::withMessages(['is_active' => __('admin.guard_last_super_deactivate')]);
        }

        if ($user->role === User::ROLE_OWNER && $user->tenant_id !== null && $this->isSoleOwner($user)) {
            $leavesTenant = $data['tenant_id'] === null || (int) $data['tenant_id'] !== (int) $user->tenant_id;
            if ($data['role'] !== User::ROLE_OWNER || $leavesTenant) {
                throw ValidationException::withMessages(['role' => __('admin.guard_sole_owner_demote')]);
            }
        }

        if ($isDeactivating && $this->isSoleOwner($user)) {
            throw ValidationException::withMessages(['is_active' => __('admin.guard_sole_owner_deactivate')]);
        }

        if ($data['role'] !== User::ROLE_SUPER_ADMIN && blank($data['tenant_id'])) {
            throw ValidationException::withMessages(['tenant_id' => __('admin.tenant_required')]);
        }

        DB::transaction(function () use ($request, $user, $data, $newIsActive, $isDeactivating, $passwordChanged, $audit) {
            if ($data['role'] === User::ROLE_OWNER && $data['tenant_id'] !== null) {
                $this->transferOwnership((int) $data['tenant_id'], $user->id);
            }

            $attributes = [
                'name' => trim($data['name']),
                'phone' => $data['phone'],
                'email' => $data['email'],
                'role' => $data['role'],
                'tenant_id' => $data['tenant_id'],
                'is_active' => $newIsActive,
                'permissions' => $this->resolvePermissions($request, $data, $user),
            ];

            if ($passwordChanged) {
                $attributes['password'] = $data['password'];
            }

            $user->fill($attributes);
            if ($isDeactivating || $passwordChanged) {
                $user->forceFill(['remember_token' => Str::random(60)]);
            }
            $user->save();

            if ($isDeactivating || $passwordChanged) {
                UserSessions::forgetUser($user->id);
            }

            if ($passwordChanged) {
                $audit->record(AuditLog::EVENT_ADMIN_PASSWORD_RESET, $user);
            }
        });

        return redirect()->route('admin.users.show', $user)->with('status', __('messages.saved'));
    }

    public function destroy(User $user): RedirectResponse
    {
        if ($message = $this->deleteGuard($user)) {
            return back()->with('error', $message);
        }

        DB::transaction(function () use ($user) {
            UserSessions::forgetUser($user->id);
            $user->delete();
        });

        return redirect()->route('admin.users.index')->with('status', __('messages.saved'));
    }

    public function toggleActive(User $user): RedirectResponse
    {
        $deactivating = (bool) $user->is_active;

        if ($deactivating && $message = $this->deactivateGuard($user)) {
            return back()->with('error', $message);
        }

        DB::transaction(function () use ($user, $deactivating) {
            if ($deactivating) {
                $user->forceFill([
                    'is_active' => false,
                    'remember_token' => Str::random(60),
                ])->save();
                UserSessions::forgetUser($user->id);
            } else {
                $user->update(['is_active' => true]);
            }
        });

        return back()->with('status', __('messages.saved'));
    }

    public function resetPassword(Request $request, User $user, AuditLogger $audit): RedirectResponse
    {
        $data = $request->validate([
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        DB::transaction(function () use ($user, $data, $audit) {
            $user->forceFill([
                'password' => $data['password'],
                'remember_token' => Str::random(60),
            ])->save();
            UserSessions::forgetUser($user->id);
            $audit->record(AuditLog::EVENT_ADMIN_PASSWORD_RESET, $user);
        });

        return back()->with('status', __('settings.password_changed'));
    }

    /**
     * @return array<string, mixed>
     */
    private function validateUser(Request $request, ?User $user, bool $creating): array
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
            'phone' => ['required', 'string', Rule::unique('users', 'phone')->ignore($user?->id)],
            'email' => ['nullable', 'email', 'max:120', Rule::unique('users', 'email')->ignore($user?->id)],
            'role' => ['required', Rule::in(User::ROLES)],
            'tenant_id' => ['nullable', Rule::exists('tenants', 'id')],
            'is_active' => ['nullable', 'boolean'],
            'password' => $creating
                ? ['required', 'string', 'min:8', 'confirmed']
                : ['nullable', 'string', 'min:8', 'confirmed'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => [Rule::in(Permissions::all())],
            'permissions_submitted' => ['nullable'],
        ]);

        $data['email'] = $data['email'] ?? null;
        $data['tenant_id'] = $data['role'] === User::ROLE_SUPER_ADMIN
            ? null
            : (isset($data['tenant_id']) ? (int) $data['tenant_id'] : null);

        return $data;
    }

    /**
     * Super admins always store null. Otherwise a submitted marker means the
     * ticked array (possibly empty) is authoritative; without it, keep the
     * existing value on update and store null (role defaults) on create.
     *
     * @return array<int, string>|null
     */
    private function resolvePermissions(Request $request, array $data, ?User $user): ?array
    {
        if ($data['role'] === User::ROLE_SUPER_ADMIN) {
            return null;
        }

        if ($request->exists('permissions_submitted')) {
            return array_values(array_unique($data['permissions'] ?? []));
        }

        return $user?->permissions;
    }

    private function transferOwnership(int $tenantId, ?int $exceptUserId): void
    {
        User::where('tenant_id', $tenantId)
            ->where('role', User::ROLE_OWNER)
            ->when($exceptUserId !== null, fn ($query) => $query->where('id', '!=', $exceptUserId))
            ->update(['role' => User::ROLE_STAFF]);
    }

    private function isSoleOwner(User $user): bool
    {
        return $user->role === User::ROLE_OWNER
            && $user->tenant_id !== null
            && User::where('tenant_id', $user->tenant_id)->where('role', User::ROLE_OWNER)->count() <= 1;
    }

    private function isLastActiveSuperAdmin(User $user): bool
    {
        return $user->isSuperAdmin()
            && $user->is_active
            && User::where('role', User::ROLE_SUPER_ADMIN)->where('is_active', true)->count() <= 1;
    }

    private function deactivateGuard(User $user): ?string
    {
        if ($user->id === auth()->id()) {
            return __('admin.guard_self_deactivate');
        }

        if ($this->isLastActiveSuperAdmin($user)) {
            return __('admin.guard_last_super_deactivate');
        }

        if ($this->isSoleOwner($user)) {
            return __('admin.guard_sole_owner_deactivate');
        }

        return null;
    }

    private function deleteGuard(User $user): ?string
    {
        if ($user->id === auth()->id()) {
            return __('admin.guard_self_delete');
        }

        if ($this->isLastActiveSuperAdmin($user)) {
            return __('admin.guard_last_super_delete');
        }

        if ($user->role === User::ROLE_OWNER) {
            return $this->isSoleOwner($user)
                ? __('admin.guard_sole_owner_delete')
                : __('admin.guard_owner_delete');
        }

        return null;
    }

    /**
     * @return array<string, mixed>
     */
    private function formData(): array
    {
        return array_merge($this->roleData(), [
            'tenants' => Tenant::orderBy('name')->get(['id', 'name', 'business_type']),
            'permissionGroups' => Permissions::catalogue(),
            'roleDefaults' => collect(User::ROLES)->mapWithKeys(fn (string $role) => [$role => Permissions::forRole($role)]),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function roleData(): array
    {
        return [
            'roles' => Permissions::roles(),
            'roleKeys' => User::ROLES,
        ];
    }
}
