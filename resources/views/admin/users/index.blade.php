@extends('layouts.admin')
@section('title', __('admin.users_title'))
@section('content')
<div class="adm-page-head">
    <h1>{{ __('admin.users_title') }}</h1>
    <a class="btn" href="{{ route('admin.users.create') }}">{{ __('admin.add_user') }}</a>
</div>

<form class="card adm-toolbar" method="get" action="{{ route('admin.users.index') }}" aria-label="{{ __('admin.filters') }}" x-data="{ filters: false }">
    <button type="button" class="btn secondary adm-filter-toggle" @click="filters = !filters" :aria-expanded="filters.toString()">{{ __('admin.filters') }}</button>
    <div class="adm-filter-form adm-filter-grid" :class="filters && 'is-open'">
        <div class="adm-search-field">
            <label for="q">{{ __('admin.search_users') }}</label>
            <div class="adm-search-wrap">
                <input id="q" name="q" type="search" value="{{ request('q') }}">
            </div>
        </div>
        <div>
            <label for="role">{{ __('admin.role') }}</label>
            <select id="role" name="role">
                <option value="">{{ __('admin.all_roles') }}</option>
                @foreach ($roleKeys as $role)
                    <option value="{{ $role }}" @selected(request('role') === $role)>{{ __('admin.role_' . $role) }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="status">{{ __('admin.status') }}</label>
            <select id="status" name="status">
                <option value="">{{ __('admin.all_statuses') }}</option>
                <option value="active" @selected(request('status') === 'active')>{{ __('admin.status_active') }}</option>
                <option value="inactive" @selected(request('status') === 'inactive')>{{ __('admin.status_inactive') }}</option>
            </select>
        </div>
        <div>
            <label for="business_type">{{ __('messages.business_type') }}</label>
            <select id="business_type" name="business_type">
                <option value="">{{ __('admin.all_business_types') }}</option>
                @foreach (\App\Models\Tenant::TYPES as $type)
                    <option value="{{ $type }}" @selected(request('business_type') === $type)>{{ __('messages.type_' . $type) }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="tenant_id">{{ __('admin.tenant') }}</label>
            <select id="tenant_id" name="tenant_id">
                <option value="">{{ __('admin.all_tenants') }}</option>
                @foreach ($tenants as $tenant)
                    <option value="{{ $tenant->id }}" @selected((string) request('tenant_id') === (string) $tenant->id)>{{ $tenant->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="adm-filter-actions">
            <button class="btn" type="submit">{{ __('admin.filter') }}</button>
            <a class="btn secondary" href="{{ route('admin.users.index') }}">{{ __('admin.clear_filters') }}</a>
        </div>
    </div>
</form>

<p class="adm-count-line"><span><strong>{{ $users->total() }}</strong> {{ __('admin.users_title') }}</span></p>

<div class="card adm-table-wrap">
    <table>
        <caption>{{ __('admin.users_title') }}</caption>
        <thead>
            <tr>
                <th scope="col">{{ __('messages.name') }}</th>
                <th scope="col">{{ __('messages.phone') }}</th>
                <th scope="col">{{ __('admin.email') }}</th>
                <th scope="col">{{ __('admin.role') }}</th>
                <th scope="col">{{ __('admin.tenant') }}</th>
                <th scope="col">{{ __('admin.status') }}</th>
                <th scope="col"><span class="visually-hidden">{{ __('admin.actions') }}</span></th>
            </tr>
        </thead>
        <tbody>
        @forelse ($users as $user)
            <tr>
                <td>
                    <span class="adm-idcell">
                        <span class="adm-avatar" aria-hidden="true">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr(trim((string) $user->name), 0, 1)) }}</span>
                        <a class="adm-id-name" href="{{ route('admin.users.show', $user) }}">{{ $user->name }}</a>
                    </span>
                </td>
                <td><span class="adm-mono">{{ $user->phone ? '+' . $user->phone : '—' }}</span></td>
                <td>{{ $user->email ?: '—' }}</td>
                <td><span class="adm-badge adm-badge--role-{{ $user->role }}">{{ __('admin.role_' . $user->role) }}</span></td>
                <td>
                    @if ($user->tenant)
                        <a href="{{ route('admin.tenants.show', $user->tenant) }}">{{ $user->tenant->name }}</a>
                    @else
                        <span class="muted">{{ __('admin.super_admin_no_tenant') }}</span>
                    @endif
                </td>
                <td><span class="adm-badge adm-badge--{{ $user->is_active ? 'active' : 'inactive' }}">{{ $user->is_active ? __('admin.status_active') : __('admin.status_inactive') }}</span></td>
                <td class="right adm-actions-cell">
                    <a class="btn secondary" href="{{ route('admin.users.show', $user) }}" aria-label="{{ __('admin.view_named', ['name' => $user->name]) }}">{{ __('messages.view') }}</a>
                    <a class="btn secondary" href="{{ route('admin.users.edit', $user) }}" aria-label="{{ __('admin.edit_named', ['name' => $user->name]) }}">{{ __('messages.edit') }}</a>
                    <form method="post" action="{{ route('admin.users.toggle-active', $user) }}" @if ($user->is_active) onsubmit="return confirm(@js(__('admin.deactivate_confirm_named', ['name' => $user->name])))" @endif>
                        @csrf
                        <button class="btn secondary" type="submit" aria-label="{{ __($user->is_active ? 'admin.deactivate_named' : 'admin.activate_named', ['name' => $user->name]) }}">{{ $user->is_active ? __('admin.deactivate') : __('admin.activate') }}</button>
                    </form>
                    <form method="post" action="{{ route('admin.users.destroy', $user) }}" onsubmit="return confirm(@js(__('admin.delete_confirm_named', ['name' => $user->name])))">
                        @csrf
                        @method('DELETE')
                        <button class="btn link" type="submit" aria-label="{{ __('admin.delete_named', ['name' => $user->name]) }}">{{ __('messages.delete') }}</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="7" class="muted">{{ __('admin.no_users') }}</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
{{ $users->links() }}
@endsection
