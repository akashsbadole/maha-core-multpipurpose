@extends('layouts.app')
@section('title', __('photographer.bookings_title'))
@section('content')
<h1>{{ __('photographer.bookings_title') }}</h1>
<div class="actions no-print">
    <a class="btn" href="{{ route('photographer.bookings.create') }}">+ {{ __('photographer.add_booking') }}</a>
    <a class="btn secondary" href="{{ route('photographer.balances.index') }}">{{ __('photographer.balances_title') }}</a>
    <a class="btn secondary" href="{{ route('photographer.packages.index') }}">{{ __('photographer.packages_title') }}</a>
    <a class="btn secondary" href="{{ route('photographer.crew.index') }}">{{ __('photographer.crew_title') }}</a>
</div>
<div class="card table-scroll">
<table><caption class="visually-hidden">{{ __('photographer.bookings_title') }}</caption>
<thead><tr><th scope="col">{{ __('photographer.event_on') }}</th><th scope="col">{{ __('photographer.event_kind') }}</th><th scope="col">{{ __('photographer.customer') }}</th><th scope="col">{{ __('photographer.package') }}</th><th scope="col">{{ __('photographer.venue') }}</th><th scope="col">{{ __('messages.status') }}</th><th scope="col" class="no-print"><span class="visually-hidden">{{ __('messages.actions') }}</span></th></tr></thead>
<tbody>
@forelse ($bookings as $b)
<tr>
<td>{{ $b->event_on?->format('d/m/Y') }}</td>
<td>{{ __('photographer.kind_'.$b->event_kind) }}</td>
<td><a href="{{ route('photographer.bookings.show', $b) }}"><strong>{{ $b->party?->name }}</strong></a></td>
<td>{{ $b->package?->name ?? '—' }}</td>
<td>{{ $b->venue ?? '—' }}</td>
<td>{{ __('photographer.stage_'.$b->stage) }}</td>
<td class="no-print right" style="white-space:nowrap">
<a href="{{ route('photographer.bookings.edit', $b) }}">{{ __('messages.edit') }}</a>
<form method="post" action="{{ route('photographer.bookings.destroy', $b) }}" style="display:inline" onsubmit="return confirm(@js(__('photographer.delete_confirm')))">@csrf @method('DELETE')<button class="btn link">{{ __('messages.remove') }}</button></form>
</td>
</tr>
@empty
<tr><td colspan="7" class="muted">{{ __('messages.nothing_yet') }}</td></tr>
@endforelse
</tbody></table></div>
{{ $bookings->links() }}
@endsection
