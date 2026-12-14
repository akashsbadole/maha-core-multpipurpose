@extends('layouts.admin')
@section('title', __('support.errors_title'))
@section('content')
<div class="adm-page-head"><div><h1>{{ __('support.errors_title') }}</h1></div></div>
<form method="get" class="card" style="display:flex;gap:.5rem;align-items:end">
    <div><label for="status">{{ __('support.status') }}</label><select id="status" name="status"><option value="">—</option>@foreach ($statuses as $s)<option value="{{ $s }}" @selected($filterStatus === $s)>{{ $s }}</option>@endforeach</select></div>
    <button class="btn">{{ __('messages.search') }}</button>
</form>
<div class="card adm-table-wrap"><table>
<thead><tr><th scope="col">{{ __('support.errors_title') }}</th><th scope="col">{{ __('support.status') }}</th><th scope="col">{{ __('support.errors_occurrences') }}</th><th scope="col">{{ __('support.tenant') }}</th><th scope="col">{{ __('support.errors_last_seen') }}</th></tr></thead>
<tbody>
@forelse ($issues as $i)
<tr><td><a href="{{ route('admin.errors.show', $i) }}"><strong>{{ $i->exception_class }}</strong></a><br><span class="muted">{{ $i->message }}</span></td><td>{{ $i->status }}</td><td>{{ $i->occurrences }}</td><td>{{ $i->tenant?->name ?? '—' }}</td><td>{{ $i->last_seen_at?->format('d/m/Y H:i') }}</td></tr>
@empty<tr><td colspan="5" class="muted">{{ __('support.errors_none') }}</td></tr>@endforelse
</tbody></table></div>
{{ $issues->links() }}
@endsection
