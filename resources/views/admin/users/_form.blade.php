@php
    $isCreate = ! isset($user) || $user === null;
    $selectedRole = old('role', $user?->role ?? 'owner');
    $selectedTenant = old('tenant_id', $user?->tenant_id);
    if (session()->hasOldInput()) {
        $selectedPermissions = is_array(old('permissions')) ? old('permissions') : [];
        $isActiveChecked = (bool) old('is_active');
    } else {
        $selectedPermissions = $user ? $user->effectivePermissions() : \App\Support\Permissions::forRole($selectedRole);
        $isActiveChecked = $user ? (bool) $user->is_active : true;
    }
    $isSuperAdmin = $selectedRole === 'super_admin';
@endphp

<input type="hidden" name="permissions_submitted" value="1">

<div class="adm-form-grid">
    <div>
        <label for="name">{{ __('messages.name') }}</label>
        <input id="name" name="name" autocomplete="name" required maxlength="80" value="{{ old('name', $user?->name) }}" @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>
        @error('name')<p id="name-error" class="bad" role="alert">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="phone">{{ __('messages.phone') }}</label>
        <input id="phone" name="phone" type="tel" autocomplete="tel" inputmode="numeric" required value="{{ old('phone', $user?->phone ? substr($user->phone, 2) : '') }}" @error('phone') aria-invalid="true" aria-describedby="phone-error" @enderror>
        @error('phone')<p id="phone-error" class="bad" role="alert">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="email">{{ __('admin.email') }}</label>
        <input id="email" name="email" type="email" autocomplete="email" maxlength="120" value="{{ old('email', $user?->email) }}" @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
        @error('email')<p id="email-error" class="bad" role="alert">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="role">{{ __('admin.role') }}</label>
        <select id="role" name="role" required aria-describedby="role-hint @error('role') role-error @enderror" @error('role') aria-invalid="true" @enderror>
            @foreach ($roleKeys as $role)
                <option value="{{ $role }}" @selected($selectedRole === $role)>{{ __('admin.role_' . $role) }}</option>
            @endforeach
        </select>
        <p id="role-hint" class="adm-hint">{{ __('admin.owner_transfer_hint') }}</p>
        @error('role')<p id="role-error" class="bad" role="alert">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="tenant_id">{{ __('admin.tenant') }}</label>
        <select id="tenant_id" name="tenant_id" aria-describedby="tenant_id-hint @error('tenant_id') tenant_id-error @enderror" @error('tenant_id') aria-invalid="true" @enderror @disabled($isSuperAdmin)>
            <option value="">{{ __('admin.select_business') }}</option>
            @foreach ($tenants as $tenant)
                <option value="{{ $tenant->id }}" @selected((string) $selectedTenant === (string) $tenant->id)>{{ $tenant->name }} ({{ __('messages.type_' . $tenant->business_type) }})</option>
            @endforeach
        </select>
        <p id="tenant_id-hint" class="adm-hint">{{ __('admin.super_admin_no_tenant') }}</p>
        @error('tenant_id')<p id="tenant_id-error" class="bad" role="alert">{{ $message }}</p>@enderror
    </div>
</div>

<div class="adm-check">
    <input id="is_active" name="is_active" type="checkbox" value="1" @checked($isActiveChecked)>
    <label for="is_active">{{ __('admin.active_account') }}</label>
</div>
@error('is_active')<p id="is_active-error" class="bad" role="alert">{{ $message }}</p>@enderror

<h2>{{ __('admin.permissions') }}</h2>
<p class="adm-hint" id="permissions-hint">{{ __('admin.permissions_help') }}</p>
@error('permissions')<p id="permissions-error" class="bad" role="alert">{{ $message }}</p>@enderror
@foreach ($permissionGroups as $group => $permissions)
    <fieldset class="adm-fieldset" aria-describedby="permissions-hint @error('permissions') permissions-error @enderror" @error('permissions') aria-invalid="true" @enderror>
        <legend>{{ __('admin.perm_group_' . strtolower($group)) }}</legend>
        <div class="adm-perm-grid">
            @foreach ($permissions as $key => $label)
                <div class="adm-perm-item">
                    <input id="perm-{{ str_replace('.', '-', $key) }}" type="checkbox" name="permissions[]" value="{{ $key }}" @checked(in_array($key, $selectedPermissions, true)) @disabled($isSuperAdmin)>
                    <label for="perm-{{ str_replace('.', '-', $key) }}">{{ __('admin.perm_' . str_replace('.', '_', $key)) }} <code>{{ $key }}</code></label>
                </div>
            @endforeach
        </div>
    </fieldset>
@endforeach

<div class="adm-form-grid">
    <div>
        <label for="password">{{ __('settings.new_password') }}</label>
        <input id="password" name="password" type="password" autocomplete="new-password" minlength="8" {{ $isCreate ? 'required' : '' }} aria-describedby="password-hint @error('password') password-error @enderror" @error('password') aria-invalid="true" @enderror>
        <p id="password-hint" class="adm-hint">{{ $isCreate ? __('admin.password_new_hint') : __('admin.password_keep_hint') }}</p>
        @error('password')<p id="password-error" class="bad" role="alert">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="password_confirmation">{{ __('messages.password_confirm') }}</label>
        <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="8" {{ $isCreate ? 'required' : '' }} @error('password_confirmation') aria-invalid="true" aria-describedby="password_confirmation-error" @enderror>
        @error('password_confirmation')<p id="password_confirmation-error" class="bad" role="alert">{{ $message }}</p>@enderror
    </div>
</div>

<script>
(function () {
    var roleSelect = document.getElementById('role');
    var tenantSelect = document.getElementById('tenant_id');
    var roleDefaults = @js($roleDefaults);
    if (!roleSelect) { return; }
    function syncDisabledState() {
        var isSuperAdmin = roleSelect.value === 'super_admin';
        if (tenantSelect) { tenantSelect.disabled = isSuperAdmin; }
        document.querySelectorAll('input[name="permissions[]"]').forEach(function (checkbox) {
            checkbox.disabled = isSuperAdmin;
        });
    }
    function applyRoleDefaults() {
        var defaults = roleDefaults[roleSelect.value] || [];
        document.querySelectorAll('input[name="permissions[]"]').forEach(function (checkbox) {
            checkbox.checked = defaults.indexOf(checkbox.value) !== -1;
        });
        syncDisabledState();
    }
    roleSelect.addEventListener('change', applyRoleDefaults);
    syncDisabledState();
})();
</script>
