@extends('layouts.admin')
@section('title', __('support.title'))
@section('content')
<div class="adm-page-head"><div><h1>{{ __('support.title') }}</h1></div></div>
<form method="get" class="card" style="display:flex;gap:.5rem;flex-wrap:wrap;align-items:end">
    <div><label for="q">{{ __('messages.search') }}</label><input id="q" name="q" value="{{ $filters['q'] ?? '' }}"></div>
    <div><label for="status">{{ __('support.status') }}</label><select id="status" name="status"><option value="">—</option>@foreach ($statuses as $s)<option value="{{ $s }}" @selected(($filters['status'] ?? '') === $s)>{{ __('support.status_'.$s) }}</option>@endforeach</select></div>
    <div><label for="category">{{ __('support.category') }}</label><select id="category" name="category"><option value="">—</option>@foreach ($categories as $c)<option value="{{ $c }}" @selected(($filters['category'] ?? '') === $c)>{{ __('support.category_'.$c) }}</option>@endforeach</select></div>
    <button class="btn">{{ __('messages.search') }}</button>
</form>
<div class="card adm-table-wrap"><table>
<thead><tr><th scope="col">{{ __('support.subject') }}</th><th scope="col">{{ __('support.tenant') }}</th><th scope="col">{{ __('support.category') }}</th><th scope="col">{{ __('support.priority') }}</th><th scope="col">{{ __('support.status') }}</th><th scope="col">{{ __('support.last_reply') }}</th></tr></thead>
<tbody>
@forelse ($tickets as $t)
<tr><td><a href="{{ route('admin.support.show', $t) }}"><strong>{{ $t->subject }}</strong></a></td><td>{{ $t->tenant?->name }}</td><td>{{ __('support.category_'.$t->category) }}</td><td>{{ __('support.priority_'.$t->priority) }}</td><td>{{ __('support.status_'.$t->status) }}</td><td>{{ $t->last_reply_at?->format('d/m/Y H:i') ?? '—' }}</td></tr>
@empty<tr><td colspan="6" class="muted">{{ __('support.no_tickets') }}</td></tr>@endforelse
</tbody></table></div>
{{ $tickets->links() }}
@endsection
