@extends('layouts.admin')
@section('title', __('admin.dashboard_title'))
@section('content')
<div class="adm-page-head">
    <div>
        <h1>{{ __('admin.dashboard_title') }}</h1>
        <p class="muted">{{ __('admin.dashboard_intro') }}</p>
    </div>
</div>

<div class="adm-stats">
    <div class="card adm-stat">
        <div class="adm-stat-label">{{ __('admin.total_tenants') }}</div>
        <div class="adm-stat-value">{{ $total_tenants }}</div>
    </div>
    <div class="card adm-stat">
        <div class="adm-stat-label">{{ __('admin.active_tenants') }}</div>
        <div class="adm-stat-value">{{ $active_tenants }}</div>
    </div>
    <div class="card adm-stat">
        <div class="adm-stat-label">{{ __('admin.total_users') }}</div>
        <div class="adm-stat-value">{{ $total_users }}</div>
    </div>
    <div class="card adm-stat">
        <div class="adm-stat-label">{{ __('admin.active_users') }}</div>
        <div class="adm-stat-value">{{ $active_users }}</div>
    </div>
    <div class="card adm-stat">
        <div class="adm-stat-label">{{ __('admin.inactive_users') }}</div>
        <div class="adm-stat-value">{{ $inactive_users }}</div>
    </div>
    <div class="card adm-stat">
        <div class="adm-stat-label">{{ __('admin.super_admins') }}</div>
        <div class="adm-stat-value">{{ $super_admins }}</div>
    </div>
</div>

<div class="adm-grid-2">
    <div class="card adm-table-wrap">
        <h2>{{ __('admin.tenants_by_type') }}</h2>
        <table>
            <caption class="visually-hidden">{{ __('admin.tenants_by_type') }}</caption>
            <thead>
                <tr>
                    <th scope="col">{{ __('messages.business_type') }}</th>
                    <th scope="col"><span class="visually-hidden">{{ __('admin.count') }}</span></th>
                    <th scope="col" class="right">{{ __('admin.count') }}</th>
                </tr>
            </thead>
            <tbody>
            @php $maxTenants = max($tenants_by_type ?: [0]); @endphp
            @foreach ($tenants_by_type as $type => $count)
                <tr>
                    <th scope="row">{{ __('messages.type_' . $type) }}</th>
                    <td>
                        <span class="adm-bar-track" aria-hidden="true">
                            <span class="adm-bar-fill" style="width: {{ $maxTenants > 0 ? round($count / $maxTenants * 100) : 0 }}%"></span>
                        </span>
                    </td>
                    <td class="right">{{ $count }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>

    <div class="card adm-table-wrap">
        <h2>{{ __('admin.users_by_role') }}</h2>
        <table>
            <caption class="visually-hidden">{{ __('admin.users_by_role') }}</caption>
            <thead>
                <tr>
                    <th scope="col">{{ __('admin.role') }}</th>
                    <th scope="col" class="right">{{ __('admin.count') }}</th>
                </tr>
            </thead>
            <tbody>
            @foreach ($users_by_role as $role => $count)
                <tr>
                    <th scope="row"><span class="adm-badge adm-badge--role-{{ $role }}">{{ __('admin.role_' . $role) }}</span></th>
                    <td class="right">{{ $count }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
        <p><a href="{{ route('admin.users.index') }}">{{ __('admin.view_all_users') }} →</a></p>
    </div>
</div>

<div class="card adm-table-wrap">
    <h2>{{ __('admin.trials_ending_soon') }}</h2>
    <table>
        <caption class="visually-hidden">{{ __('admin.trials_ending_soon') }}</caption>
        <thead>
            <tr>
                <th scope="col">{{ __('messages.business_name') }}</th>
                <th scope="col">{{ __('messages.business_type') }}</th>
                <th scope="col">{{ __('admin.trial_ends_at') }}</th>
            </tr>
        </thead>
        <tbody>
        @forelse ($trials_ending_soon as $tenant)
            <tr>
                <td><a href="{{ route('admin.tenants.show', $tenant) }}">{{ $tenant->name }}</a></td>
                <td>{{ __('messages.type_' . $tenant->business_type) }}</td>
                <td>{{ $tenant->trial_ends_at?->toDateString() }}</td>
            </tr>
        @empty
            <tr><td colspan="3" class="muted">{{ __('admin.no_trials_ending_soon') }}</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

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
                    <td><a href="{{ route('admin.tenants.show', $tenant) }}">{{ $tenant->name }}</a></td>
                    <td><span class="adm-badge adm-badge--plan-{{ $tenant->plan }}">{{ __('admin.plan_' . $tenant->plan) }}</span></td>
                    <td><span class="adm-badge adm-badge--{{ $tenant->is_active ? 'active' : 'inactive' }}">{{ $tenant->is_active ? __('admin.status_active') : __('admin.status_inactive') }}</span></td>
                </tr>
            @empty
                <tr><td colspan="3" class="muted">{{ __('admin.no_recent_tenants') }}</td></tr>
            @endforelse
            </tbody>
        </table>
        <p><a href="{{ route('admin.tenants.index') }}">{{ __('admin.view_all_tenants') }} →</a></p>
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
                    <td><a href="{{ route('admin.users.show', $user) }}">{{ $user->name }}</a></td>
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
        <p><a href="{{ route('admin.users.index') }}">{{ __('admin.view_all_users') }} →</a></p>
    </div>
</div>
@endsection
