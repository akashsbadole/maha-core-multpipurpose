@extends('layouts.admin')
@section('title', __('admin.audit_title'))
@section('content')
<div class="adm-page-head"><div><h1>{{ __('admin.audit_title') }}</h1><p class="muted">{{ __('messages.audit_log_help') }}</p></div></div>

<form method="get" action="{{ route('admin.audit.index') }}" class="card">
    <div class="row">
        <div>
            <label for="audit-tenant">{{ __('admin.tenant') }}</label>
            <select id="audit-tenant" name="tenant_id">
                <option value="">{{ __('admin.all_tenants') }}</option>
                @foreach ($tenants as $tenant)
                    <option value="{{ $tenant->id }}" @selected((int) ($filters['tenant_id'] ?? 0) === $tenant->id)>{{ $tenant->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="audit-event">{{ __('messages.audit_event') }}</label>
            <select id="audit-event" name="event">
                <option value="">{{ __('messages.audit_all_events') }}</option>
                @foreach (\App\Models\AuditLog::EVENTS as $event)
                    <option value="{{ $event }}" @selected(($filters['event'] ?? '') === $event)>{{ __('messages.audit_event_' . $event) }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="audit-type">{{ __('messages.audit_entity_type') }}</label>
            <select id="audit-type" name="type">
                <option value="">{{ __('messages.audit_all_types') }}</option>
                @foreach ($types as $type)
                    <option value="{{ $type }}" @selected(($filters['type'] ?? '') === $type)>{{ class_basename($type) }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="audit-q">{{ __('messages.search') }}</label>
            <input id="audit-q" name="q" value="{{ $filters['q'] ?? '' }}" maxlength="120">
        </div>
        <div>
            <label for="audit-from">{{ __('messages.audit_from') }}</label>
            <input id="audit-from" type="date" name="from" value="{{ $filters['from'] ?? '' }}">
        </div>
        <div>
            <label for="audit-to">{{ __('messages.audit_to') }}</label>
            <input id="audit-to" type="date" name="to" value="{{ $filters['to'] ?? '' }}">
        </div>
    </div>
    <div class="actions">
        <button class="btn">{{ __('messages.audit_filter') }}</button>
        <a class="btn secondary" href="{{ route('admin.audit.index') }}">{{ __('messages.audit_clear_filters') }}</a>
    </div>
</form>

<div class="card adm-table-wrap">
    <table>
        <caption class="visually-hidden">{{ __('admin.audit_title') }}</caption>
        <thead>
        <tr>
            <th scope="col">{{ __('messages.audit_time') }}</th>
            <th scope="col">{{ __('admin.tenant') }}</th>
            <th scope="col">{{ __('messages.audit_actor') }}</th>
            <th scope="col">{{ __('messages.audit_event') }}</th>
            <th scope="col">{{ __('messages.audit_entity') }}</th>
            <th scope="col">{{ __('messages.audit_changes') }}</th>
            <th scope="col">{{ __('messages.audit_ip') }}</th>
        </tr>
        </thead>
        <tbody>
        @forelse ($logs as $log)
            <tr>
                <td style="white-space:nowrap">{{ $log->created_at?->format('d/m/Y H:i:s') }}</td>
                <td>{{ $log->tenant?->name ?? '—' }}</td>
                <td>
                    {{ $log->actor_name ?? '—' }}
                    @if ($log->actor_role)
                        <br><span class="muted">{{ __('admin.role_' . $log->actor_role) }}</span>
                    @endif
                </td>
                <td>{{ $log->eventLabel() }}</td>
                <td>
                    {{ $log->auditable_label ?? '—' }}
                    @if ($log->auditable_type)
                        <br><span class="muted">{{ class_basename($log->auditable_type) }} #{{ $log->auditable_id }}</span>
                    @endif
                </td>
                <td>@include('audit._changes', ['log' => $log])</td>
                <td style="white-space:nowrap">{{ $log->ip_address ?? '—' }}</td>
            </tr>
        @empty
            <tr><td colspan="7" class="muted">{{ __('messages.audit_no_entries') }}</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
{{ $logs->links() }}
@endsection
