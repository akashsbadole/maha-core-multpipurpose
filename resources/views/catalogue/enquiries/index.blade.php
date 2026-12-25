@extends('layouts.app')
@section('title', __('catalogue.enquiries_title'))
@section('content')
<h1>{{ __('catalogue.enquiries_title') }}</h1>
<div class="actions no-print">
    @if (auth()->user()?->hasPermission('catalogue.manage'))
    <a class="btn" href="{{ route('catalogue.enquiries.create') }}">+ {{ __('catalogue.log_communication') }}</a>
    @endif
    <a class="btn secondary" href="{{ route('catalogue.enquiries.index', ['due' => 1]) }}">{{ __('catalogue.due_today') }} ({{ $dueCount }})</a>
    <a class="btn secondary" href="{{ route('catalogue.entries.index') }}">{{ __('catalogue.entries_title') }}</a>
</div>
<form method="get" class="card no-print" style="display:flex;gap:.5rem;flex-wrap:wrap;align-items:end">
    <div><label for="status">{{ __('catalogue.status') }}</label><select id="status" name="status"><option value="">—</option>@foreach ($statuses as $s)<option value="{{ $s }}" @selected(($filter['status'] ?? '') === $s)>{{ __('catalogue.status_'.$s) }}</option>@endforeach</select></div>
    <div><label for="entry">{{ __('catalogue.entry') }}</label><select id="entry" name="entry"><option value="">—</option>@foreach ($entries as $id => $name)<option value="{{ $id }}" @selected((string) ($filter['entry'] ?? '') === (string) $id)>{{ $name }}</option>@endforeach</select></div>
    <button class="btn secondary">{{ __('messages.search') }}</button>
</form>
<div class="card table-scroll"><table>
<thead><tr><th scope="col">{{ __('catalogue.name') }}</th><th scope="col">{{ __('catalogue.phone') }}</th><th scope="col">{{ __('catalogue.entry') }}</th><th scope="col">{{ __('catalogue.kind') }}</th><th scope="col">{{ __('catalogue.source') }}</th><th scope="col">{{ __('catalogue.status') }}</th><th scope="col">{{ __('catalogue.follow_up_on') }}</th></tr></thead>
<tbody>
@forelse ($enquiries as $q)
<tr><td><a href="{{ route('catalogue.enquiries.show', $q) }}"><strong>{{ $q->name }}</strong></a></td><td>{{ $q->phone }}</td><td>{{ $q->entry_title ?? $q->entry?->profile_name ?? '—' }}</td><td>{{ __('catalogue.kind_'.$q->kind) }}</td><td>{{ __('catalogue.source_'.$q->source) }}</td><td>{{ __('catalogue.status_'.$q->status) }}</td><td>{{ $q->follow_up_on?->format('d/m/Y') ?? '—' }}</td></tr>
@empty<tr><td colspan="7" class="muted">{{ __('catalogue.nothing_enquiries') }}</td></tr>@endforelse
</tbody></table></div>
{{ $enquiries->links() }}
@endsection
