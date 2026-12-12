@extends('layouts.admin')
@section('title', $user->name)
@section('content')
<div class="adm-page-head">
    <div>
        <div class="adm-idcell">
            <span class="adm-avatar" aria-hidden="true">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr(trim((string) $user->name), 0, 1)) }}</span>
            <h1>{{ $user->name }}</h1>
        </div>
        <p class="muted">
            <span class="adm-badge adm-badge--role-{{ $user->role }}">{{ __('admin.role_' . $user->role) }}</span>
            <span class="adm-badge adm-badge--{{ $user->is_active ? 'active' : 'inactive' }}">{{ $user->is_active ? __('admin.status_active') : __('admin.status_inactive') }}</span>
        </p>
    </div>
    <a class="adm-back" href="{{ route('admin.users.index') }}">← {{ __('admin.back_to_users') }}</a>
</div>

<div class="adm-grid-2">
    <div class="card">
        <h2>{{ __('admin.user_details') }}</h2>
        <dl class="adm-dl">
            <dt>{{ __('messages.name') }}</dt>
            <dd>{{ $user->name }}</dd>
            <dt>{{ __('messages.phone') }}</dt>
            <dd><span class="adm-mono">{{ $user->phone ? '+' . $user->phone : '—' }}</span></dd>
            <dt>{{ __('admin.email') }}</dt>
            <dd>{{ $user->email ?: '—' }}</dd>
            <dt>{{ __('admin.role') }}</dt>
            <dd><span class="adm-badge adm-badge--role-{{ $user->role }}">{{ __('admin.role_' . $user->role) }}</span></dd>
            <dt>{{ __('admin.status') }}</dt>
            <dd><span class="adm-badge adm-badge--{{ $user->is_active ? 'active' : 'inactive' }}">{{ $user->is_active ? __('admin.status_active') : __('admin.status_inactive') }}</span></dd>
            <dt>{{ __('admin.tenant') }}</dt>
            <dd>
                @if ($user->tenant)
                    <a href="{{ route('admin.tenants.show', $user->tenant) }}">{{ $user->tenant->name }}</a>
                @else
                    <span class="muted">{{ __('admin.super_admin_no_tenant') }}</span>
                @endif
            </dd>
            <dt>{{ __('admin.last_login') }}</dt>
            <dd>{{ $user->last_login_at?->format('Y-m-d H:i') ?: __('admin.never') }}</dd>
            <dt>{{ __('admin.created_at') }}</dt>
            <dd>{{ $user->created_at?->format('Y-m-d') }}</dd>
        </dl>
    </div>

    @if ($user->tenant)
        <div class="card">
            <h2>{{ __('admin.tenant') }}</h2>
            <dl class="adm-dl">
                <dt>{{ __('messages.business_name') }}</dt>
                <dd><a href="{{ route('admin.tenants.show', $user->tenant) }}">{{ $user->tenant->name }}</a></dd>
                <dt>{{ __('messages.business_type') }}</dt>
                <dd>{{ __('messages.type_' . $user->tenant->business_type) }}</dd>
                <dt>{{ __('admin.plan') }}</dt>
                <dd><span class="adm-badge adm-badge--plan-{{ $user->tenant->plan }}">{{ __('admin.plan_' . $user->tenant->plan) }}</span></dd>
                <dt>{{ __('admin.status') }}</dt>
                <dd><span class="adm-badge adm-badge--{{ $user->tenant->is_active ? 'active' : 'inactive' }}">{{ $user->tenant->is_active ? __('admin.status_active') : __('admin.status_inactive') }}</span></dd>
            </dl>
        </div>
    @endif
</div>

<div class="card">
    <h2>{{ __('admin.effective_permissions') }}</h2>
    @forelse ($effectiveByGroup as $group => $permissions)
        <h3>{{ __('admin.perm_group_' . strtolower($group)) }}</h3>
        <ul class="adm-perm-list">
            @foreach ($permissions as $key => $label)
                <li>{{ __('admin.perm_' . str_replace('.', '_', $key)) }} <code>{{ $key }}</code></li>
            @endforeach
        </ul>
    @empty
        <p class="muted">{{ __('admin.no_permissions') }}</p>
    @endforelse
</div>

<div class="card">
    <h2>{{ __('admin.actions') }}</h2>
    <p class="muted">{{ __('admin.guards_note') }}</p>
    <div class="actions">
        <a class="btn" href="{{ route('admin.users.edit', $user) }}" aria-label="{{ __('admin.edit_named', ['name' => $user->name]) }}">{{ __('messages.edit') }}</a>
        <form class="adm-inline-form" method="post" action="{{ route('admin.users.toggle-active', $user) }}" @if ($user->is_active) onsubmit="return confirm(@js(__('admin.deactivate_confirm_named', ['name' => $user->name])))" @endif>
            @csrf
            <button class="btn secondary" type="submit" aria-label="{{ __($user->is_active ? 'admin.deactivate_named' : 'admin.activate_named', ['name' => $user->name]) }}">{{ $user->is_active ? __('admin.deactivate') : __('admin.activate') }}</button>
        </form>
        <form class="adm-inline-form" method="post" action="{{ route('admin.users.destroy', $user) }}" onsubmit="return confirm(@js(__('admin.delete_confirm_named', ['name' => $user->name])))">
            @csrf
            @method('DELETE')
            <button class="btn link" type="submit" aria-label="{{ __('admin.delete_named', ['name' => $user->name]) }}">{{ __('messages.delete') }}</button>
        </form>
    </div>
</div>

<form class="card" method="post" action="{{ route('admin.users.password', $user) }}">
    @csrf
    <h2>{{ __('admin.reset_password') }}</h2>
    <p class="muted">{{ __('admin.reset_password_help') }}</p>
    <div class="adm-form-grid">
        <div>
            <label for="password">{{ __('settings.new_password') }}</label>
            <input id="password" name="password" type="password" autocomplete="new-password" required minlength="8" aria-describedby="password-hint @error('password') password-error @enderror" @error('password') aria-invalid="true" @enderror>
            <p id="password-hint" class="adm-hint">{{ __('admin.password_new_hint') }}</p>
            @error('password')<p id="password-error" class="bad" role="alert">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="password_confirmation">{{ __('messages.password_confirm') }}</label>
            <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required minlength="8" @error('password_confirmation') aria-invalid="true" aria-describedby="password_confirmation-error" @enderror>
            @error('password_confirmation')<p id="password_confirmation-error" class="bad" role="alert">{{ $message }}</p>@enderror
        </div>
    </div>
    <div class="actions">
        <button class="btn secondary" type="submit" aria-label="{{ __('admin.reset_password_named', ['name' => $user->name]) }}">{{ __('admin.reset_password') }}</button>
    </div>
</form>
@endsection
