@extends('layouts.admin')
@section('title', __('admin.dashboard_title'))
@section('content')
<div class="adm-page-head">
    <div>
        <h1>{{ __('admin.dashboard_title') }}</h1>
        <p class="muted">{{ __('admin.dashboard_intro') }}</p>
    </div>
</div>

@if ($trials_ending_soon->isNotEmpty())
    <section class="adm-attention" aria-labelledby="adm-attention-title">
        <h2 id="adm-attention-title">{{ __('admin.trials_ending_soon') }} · {{ $trials_ending_soon->count() }}</h2>
        <div class="ledger-list">
            @foreach ($trials_ending_soon as $tenant)
                <div class="ledger-row">
                    <span>
                        <a href="{{ route('admin.tenants.show', $tenant) }}">{{ $tenant->name }}</a>
                        <span class="sub"> · {{ __('messages.type_' . $tenant->business_type) }} · {{ $tenant->trial_ends_at?->toDateString() }}</span>
                    </span>
                    <span class="amt">{{ __('admin.trial_ends_on', ['date' => $tenant->trial_ends_at?->toDateString(), 'days' => (int) now()->startOfDay()->diffInDays($tenant->trial_ends_at->copy()->startOfDay())]) }}</span>
                </div>
            @endforeach
        </div>
    </section>
@endif

<div class="adm-stats">
    <div class="card adm-stat">
        <div class="adm-stat-label">{{ __('admin.active_tenants') }}</div>
        <div class="adm-stat-value">{{ $active_tenants }}</div>
        <div class="adm-stat-sub">{{ __('admin.total_tenants') }}: <strong>{{ $total_tenants }}</strong></div>
    </div>
    <div class="card adm-stat">
        <div class="adm-stat-label">{{ __('admin.active_users') }}</div>
        <div class="adm-stat-value">{{ $active_users }}</div>
        <div class="adm-stat-sub">{{ __('admin.total_users') }}: <strong>{{ $total_users }}</strong></div>
    </div>
    <div class="card adm-stat">
        <div class="adm-stat-label">{{ __('admin.trials_ending_soon') }}</div>
        <div class="adm-stat-value">{{ $trials_ending_soon->count() }}</div>
        <div class="adm-stat-sub">{{ __('admin.no_trials_ending_soon') }}</div>
    </div>
    <div class="card adm-stat">
        <div class="adm-stat-label">{{ __('admin.inactive_users') }}</div>
        <div class="adm-stat-value">{{ $inactive_users }}</div>
        <div class="adm-stat-sub">{{ __('admin.super_admins') }}: <strong>{{ $super_admins }}</strong></div>
    </div>
    <div class="card adm-stat">
        <div class="adm-stat-label">{{ __('support.open_tickets') }}</div>
        <div class="adm-stat-value">{{ $open_tickets ?? 0 }}</div>
        <div class="adm-stat-sub"><a href="{{ route('admin.support.index') }}">{{ __('admin.nav_support') }} →</a></div>
    </div>
    <div class="card adm-stat">
        <div class="adm-stat-label">{{ __('support.errors_unresolved') }}</div>
        <div class="adm-stat-value">{{ $unresolved_errors ?? 0 }}</div>
        <div class="adm-stat-sub"><a href="{{ route('admin.errors.index') }}">{{ __('admin.nav_errors') }} →</a></div>
    </div>
</div>

<div class="adm-grid-2">
    <div class="card">
        <h2>{{ __('admin.tenants_by_type') }}</h2>
        <ul class="adm-bars">
        @php $maxTenants = max($tenants_by_type ?: [0]); @endphp
        @foreach ($tenants_by_type as $type => $count)
            <li class="adm-bar-row">
                <span class="adm-bar-label">{{ __('messages.type_' . $type) }}</span>
                <span class="adm-bar-track" aria-hidden="true"><span class="adm-bar-fill" style="width: {{ $maxTenants > 0 ? round($count / $maxTenants * 100) : 0 }}%"></span></span>
                <span class="adm-bar-count">{{ $count }}</span>
            </li>
        @endforeach
        </ul>
    </div>

    <div class="card">
        <h2>{{ __('admin.users_by_role') }}</h2>
        <ul class="adm-bars">
        @php $maxUsers = max($users_by_role ?: [0]); @endphp
        @foreach ($users_by_role as $role => $count)
            <li class="adm-bar-row">
                <span class="adm-bar-label"><span class="adm-badge adm-badge--role-{{ $role }}">{{ __('admin.role_' . $role) }}</span></span>
                <span class="adm-bar-track" aria-hidden="true"><span class="adm-bar-fill" style="width: {{ $maxUsers > 0 ? round($count / $maxUsers * 100) : 0 }}%"></span></span>
                <span class="adm-bar-count">{{ $count }}</span>
            </li>
        @endforeach
        </ul>
        <p><a class="adm-card-link" href="{{ route('admin.users.index') }}">{{ __('admin.view_all_users') }} →</a></p>
    </div>
</div>

@if ($trials_ending_soon->isEmpty())
    <div class="card">
        <h2>{{ __('admin.trials_ending_soon') }}</h2>
        <p class="muted">{{ __('admin.no_trials_ending_soon') }}</p>
    </div>
@endif

<div class="adm-grid-2">
    <div class="card adm-table-wrap">
        <h2>{{ __('admin.recent_tenants') }}</h2>
        <table>
            <caption class="visually-hidden">{{ __('admin.recent_tenants') }}</caption>
            <thead>
                <tr>
                    <th scope="col">{{ __('messages.business_name') }}</th>
                    <th scope="col">{{ __('admin.plan') }}</th>
                    <th scope="col">{{ __('admin.status') }}</th>
                </tr>
            </thead>
            <tbody>
            @forelse ($recent_tenants as $tenant)
                <tr>
                    <td>
                        <span class="adm-idcell">
                            <span class="adm-avatar" aria-hidden="true">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr(trim((string) $tenant->name), 0, 1)) }}</span>
                            <span>
                                <a class="adm-id-name" href="{{ route('admin.tenants.show', $tenant) }}">{{ $tenant->name }}</a>
                                <span class="adm-id-sub">{{ __('messages.type_' . $tenant->business_type) }}</span>
                            </span>
                        </span>
                    </td>
                    <td><span class="adm-badge adm-badge--plan-{{ $tenant->plan }}">{{ __('admin.plan_' . $tenant->plan) }}</span></td>
                    <td><span class="adm-badge adm-badge--{{ $tenant->is_active ? 'active' : 'inactive' }}">{{ $tenant->is_active ? __('admin.status_active') : __('admin.status_inactive') }}</span></td>
                </tr>
            @empty
                <tr><td colspan="3" class="muted">{{ __('admin.no_recent_tenants') }}</td></tr>
            @endforelse
            </tbody>
        </table>
        <p><a class="adm-card-link" href="{{ route('admin.tenants.index') }}">{{ __('admin.view_all_tenants') }} →</a></p>
    </div>

    <div class="card adm-table-wrap">
        <h2>{{ __('admin.recent_users') }}</h2>
        <table>
            <caption class="visually-hidden">{{ __('admin.recent_users') }}</caption>
            <thead>
                <tr>
                    <th scope="col">{{ __('messages.name') }}</th>
                    <th scope="col">{{ __('admin.role') }}</th>
                    <th scope="col">{{ __('admin.tenant') }}</th>
                </tr>
            </thead>
            <tbody>
            @forelse ($recent_users as $user)
                <tr>
                    <td>
                        <span class="adm-idcell">
                            <span class="adm-avatar" aria-hidden="true">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr(trim((string) $user->name), 0, 1)) }}</span>
                            <a class="adm-id-name" href="{{ route('admin.users.show', $user) }}">{{ $user->name }}</a>
                        </span>
                    </td>
                    <td><span class="adm-badge adm-badge--role-{{ $user->role }}">{{ __('admin.role_' . $user->role) }}</span></td>
                    <td>
                        @if ($user->tenant)
                            <a href="{{ route('admin.tenants.show', $user->tenant) }}">{{ $user->tenant->name }}</a>
                        @else
                            <span class="muted">{{ __('admin.super_admin_no_tenant') }}</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="3" class="muted">{{ __('admin.no_recent_users') }}</td></tr>
            @endforelse
            </tbody>
        </table>
        <p><a class="adm-card-link" href="{{ route('admin.users.index') }}">{{ __('admin.view_all_users') }} →</a></p>
    </div>
</div>
@endsection
