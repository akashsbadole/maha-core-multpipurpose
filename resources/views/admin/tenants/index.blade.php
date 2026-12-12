@extends('layouts.admin')
@section('title', __('admin.tenants_title'))
@section('content')
<div class="adm-page-head">
    <h1>{{ __('admin.tenants_title') }}</h1>
    <a class="btn" href="{{ route('admin.tenants.create') }}">{{ __('admin.add_tenant') }}</a>
</div>

<form class="card adm-toolbar" method="get" action="{{ route('admin.tenants.index') }}" aria-label="{{ __('admin.filters') }}" x-data="{ filters: false }">
    <button type="button" class="btn secondary adm-filter-toggle" @click="filters = !filters" :aria-expanded="filters.toString()">{{ __('admin.filters') }}</button>
    <div class="adm-filter-form adm-filter-grid" :class="filters && 'is-open'">
        <div class="adm-search-field">
            <label for="q">{{ __('admin.search_tenants') }}</label>
            <div class="adm-search-wrap">
                <input id="q" name="q" type="search" value="{{ request('q') }}">
            </div>
        </div>
        <div>
            <label for="business_type">{{ __('messages.business_type') }}</label>
            <select id="business_type" name="business_type">
                <option value="">{{ __('admin.all_business_types') }}</option>
                @foreach ($types as $type)
                    <option value="{{ $type }}" @selected(request('business_type') === $type)>{{ __('messages.type_' . $type) }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="plan">{{ __('admin.plan') }}</label>
            <select id="plan" name="plan">
                <option value="">{{ __('admin.all_plans') }}</option>
                @foreach ($plans as $plan)
                    <option value="{{ $plan }}" @selected(request('plan') === $plan)>{{ __('admin.plan_' . $plan) }}</option>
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
        <div class="adm-filter-actions">
            <button class="btn" type="submit">{{ __('admin.filter') }}</button>
            <a class="btn secondary" href="{{ route('admin.tenants.index') }}">{{ __('admin.clear_filters') }}</a>
        </div>
    </div>
</form>

<p class="adm-count-line"><span><strong>{{ $tenants->total() }}</strong> {{ __('admin.tenants_title') }}</span></p>

<div class="card adm-table-wrap">
    <table>
        <caption>{{ __('admin.tenants_title') }}</caption>
        <thead>
            <tr>
                <th scope="col">{{ __('messages.business_name') }}</th>
                <th scope="col">{{ __('admin.slug') }}</th>
                <th scope="col">{{ __('messages.business_type') }}</th>
                <th scope="col">{{ __('admin.plan') }}</th>
                <th scope="col">{{ __('admin.owner') }}</th>
                <th scope="col" class="right">{{ __('admin.users_count') }}</th>
                <th scope="col">{{ __('admin.status') }}</th>
                <th scope="col"><span class="visually-hidden">{{ __('admin.actions') }}</span></th>
            </tr>
        </thead>
        <tbody>
        @forelse ($tenants as $tenant)
            <tr>
                <td>
                    <span class="adm-idcell">
                        <span class="adm-avatar" aria-hidden="true">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr(trim((string) $tenant->name), 0, 1)) }}</span>
                        <span>
                            <a class="adm-id-name" href="{{ route('admin.tenants.show', $tenant) }}">{{ $tenant->name }}</a>
                            <span class="adm-id-sub adm-mono">{{ $tenant->phone ? '+' . $tenant->phone : '' }}</span>
                        </span>
                    </span>
                </td>
                <td><span class="adm-mono">{{ $tenant->slug }}</span></td>
                <td>{{ __('messages.type_' . $tenant->business_type) }}</td>
                <td><span class="adm-badge adm-badge--plan-{{ $tenant->plan }}">{{ __('admin.plan_' . $tenant->plan) }}</span></td>
                <td>
                    @if ($tenant->owner_name)
                        <a href="{{ route('admin.users.show', $tenant->owner_id) }}">{{ $tenant->owner_name }}</a>
                    @else
                        <span class="muted">{{ __('admin.owner_missing') }}</span>
                    @endif
                </td>
                <td class="right">{{ $tenant->users_count ?? 0 }}</td>
                <td><span class="adm-badge adm-badge--{{ $tenant->is_active ? 'active' : 'inactive' }}">{{ $tenant->is_active ? __('admin.status_active') : __('admin.status_inactive') }}</span></td>
                <td class="right adm-actions-cell">
                    <a class="btn secondary" href="{{ route('admin.tenants.show', $tenant) }}" aria-label="{{ __('admin.view_named', ['name' => $tenant->name]) }}">{{ __('messages.view') }}</a>
                    <a class="btn secondary" href="{{ route('admin.tenants.edit', $tenant) }}" aria-label="{{ __('admin.edit_named', ['name' => $tenant->name]) }}">{{ __('messages.edit') }}</a>
                    <form method="post" action="{{ route('admin.tenants.toggle-active', $tenant) }}" @if ($tenant->is_active) onsubmit="return confirm(@js(__('admin.tenant_deactivate_confirm_named', ['name' => $tenant->name])))" @endif>
                        @csrf
                        <button class="btn secondary" type="submit" aria-label="{{ __($tenant->is_active ? 'admin.deactivate_named' : 'admin.activate_named', ['name' => $tenant->name]) }}">{{ $tenant->is_active ? __('admin.deactivate') : __('admin.activate') }}</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="8" class="muted">{{ __('admin.no_tenants') }}</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
{{ $tenants->links() }}
@endsection
