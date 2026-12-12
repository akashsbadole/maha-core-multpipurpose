@extends('layouts.admin')
@section('title', $tenant->name)
@section('content')
<div class="adm-page-head">
    <div>
        <div class="adm-idcell">
            <span class="adm-avatar" aria-hidden="true">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr(trim((string) $tenant->name), 0, 1)) }}</span>
            <h1>{{ $tenant->name }}</h1>
        </div>
        <p class="muted">
            <span class="adm-badge adm-badge--plan-{{ $tenant->plan }}">{{ __('admin.plan_' . $tenant->plan) }}</span>
            <span class="adm-badge adm-badge--{{ $tenant->is_active ? 'active' : 'inactive' }}">{{ $tenant->is_active ? __('admin.status_active') : __('admin.status_inactive') }}</span>
            {{ __('messages.type_' . $tenant->business_type) }}
        </p>
    </div>
    <a class="adm-back" href="{{ route('admin.tenants.index') }}">← {{ __('admin.back_to_tenants') }}</a>
</div>

<div class="adm-grid-2">
    <div class="card">
        <h2>{{ __('admin.tenant_details') }}</h2>
        <dl class="adm-dl">
            <dt>{{ __('messages.business_name') }}</dt>
            <dd>{{ $tenant->name }}</dd>
            <dt>{{ __('admin.slug') }}</dt>
            <dd>{{ $tenant->slug }}</dd>
            <dt>{{ __('messages.business_type') }}</dt>
            <dd>{{ __('messages.type_' . $tenant->business_type) }}</dd>
            <dt>{{ __('messages.phone') }}</dt>
            <dd>{{ $tenant->phone ? '+' . $tenant->phone : '—' }}</dd>
            <dt>{{ __('messages.gstin') }}</dt>
            <dd>{{ $tenant->gstin ?: '—' }}</dd>
            <dt>{{ __('messages.address') }}</dt>
            <dd>{{ $tenant->address ?: '—' }}</dd>
            <dt>{{ __('settings.invoice_prefix') }}</dt>
            <dd>{{ $tenant->invoice_prefix }}</dd>
            <dt>{{ __('admin.plan') }}</dt>
            <dd><span class="adm-badge adm-badge--plan-{{ $tenant->plan }}">{{ __('admin.plan_' . $tenant->plan) }}</span></dd>
            <dt>{{ __('admin.trial_ends_at') }}</dt>
            <dd>{{ $trialStatusText }}</dd>
            <dt>{{ __('admin.owner') }}</dt>
            <dd>
                @if ($owner)
                    <a href="{{ route('admin.users.show', $owner) }}">{{ $owner->name }}</a>
                @else
                    <span class="muted">{{ __('admin.owner_missing') }}</span>
                @endif
            </dd>
            <dt>{{ __('admin.status') }}</dt>
            <dd><span class="adm-badge adm-badge--{{ $tenant->is_active ? 'active' : 'inactive' }}">{{ $tenant->is_active ? __('admin.status_active') : __('admin.status_inactive') }}</span></dd>
            <dt>{{ __('admin.created_at') }}</dt>
            <dd>{{ $tenant->created_at?->format('Y-m-d') }}</dd>
        </dl>
        <div class="actions">
            <a class="btn" href="{{ route('admin.tenants.edit', $tenant) }}" aria-label="{{ __('admin.edit_named', ['name' => $tenant->name]) }}">{{ __('messages.edit') }}</a>
            <form class="adm-inline-form" method="post" action="{{ route('admin.tenants.toggle-active', $tenant) }}" @if ($tenant->is_active) onsubmit="return confirm(@js(__('admin.tenant_deactivate_confirm_named', ['name' => $tenant->name])))" @endif>
                @csrf
                <button class="btn secondary" type="submit" aria-label="{{ __($tenant->is_active ? 'admin.deactivate_named' : 'admin.activate_named', ['name' => $tenant->name]) }}">{{ $tenant->is_active ? __('admin.deactivate') : __('admin.activate') }}</button>
            </form>
        </div>
    </div>

    <div class="card">
        <h2>{{ __('admin.counts_title') }}</h2>
        <div class="adm-counts">
            <div class="adm-count card">
                <div class="adm-stat-label">{{ __('admin.parties_count') }}</div>
                <div class="adm-stat-value">{{ $counts['parties'] }}</div>
            </div>
            <div class="adm-count card">
                <div class="adm-stat-label">{{ __('admin.invoices_count') }}</div>
                <div class="adm-stat-value">{{ $counts['invoices'] }}</div>
            </div>
            <div class="adm-count card">
                <div class="adm-stat-label">{{ __('admin.payments_count') }}</div>
                <div class="adm-stat-value">{{ $counts['payments'] }}</div>
            </div>
            <div class="adm-count card">
                <div class="adm-stat-label">{{ __('admin.users_count') }}</div>
                <div class="adm-stat-value">{{ $users->count() }}</div>
            </div>
        </div>
    </div>
</div>

<div class="card adm-table-wrap">
    <h2>{{ __('admin.tenant_users') }}</h2>
    <table>
        <caption class="visually-hidden">{{ __('admin.tenant_users') }}</caption>
        <thead>
            <tr>
                <th scope="col">{{ __('messages.name') }}</th>
                <th scope="col">{{ __('messages.phone') }}</th>
                <th scope="col">{{ __('admin.role') }}</th>
                <th scope="col">{{ __('admin.status') }}</th>
                <th scope="col">{{ __('admin.last_login') }}</th>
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
                <td><span class="adm-badge adm-badge--role-{{ $user->role }}">{{ __('admin.role_' . $user->role) }}</span></td>
                <td><span class="adm-badge adm-badge--{{ $user->is_active ? 'active' : 'inactive' }}">{{ $user->is_active ? __('admin.status_active') : __('admin.status_inactive') }}</span></td>
                <td>{{ $user->last_login_at?->format('Y-m-d H:i') ?: __('admin.never') }}</td>
                <td class="right adm-actions-cell">
                    <a class="btn secondary" href="{{ route('admin.users.show', $user) }}" aria-label="{{ __('admin.view_named', ['name' => $user->name]) }}">{{ __('messages.view') }}</a>
                    <a class="btn secondary" href="{{ route('admin.users.edit', $user) }}" aria-label="{{ __('admin.edit_named', ['name' => $user->name]) }}">{{ __('messages.edit') }}</a>
                </td>
            </tr>
        @empty
            <tr><td colspan="6" class="muted">{{ __('admin.no_users_in_tenant') }}</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
