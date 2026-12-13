@extends('layouts.app')
@section('title', __('transport.trips_title'))
@section('content')
<h1>{{ __('transport.trips_title') }}</h1>
<div class="actions no-print"><a class="btn" href="{{ route('transport.trips.create') }}">+ {{ __('transport.add_trip') }}</a></div>
<div class="card table-scroll"><table>
<thead><tr><th scope="col">{{ __('transport.started_on') }}</th><th scope="col">{{ __('transport.trip_vehicle') }}</th><th scope="col">{{ __('transport.trip_driver') }}</th><th scope="col">{{ __('transport.trip_status') }}</th><th scope="col" class="no-print"></th></tr></thead>
<tbody>
@forelse ($trips as $t)
<tr><td>{{ $t->started_on?->format('d/m/Y') }}</td><td><a href="{{ route('transport.trips.show', $t) }}"><strong>{{ $t->vehicle?->registration }}</strong></a></td><td>{{ $t->driver?->name ?? '—' }}</td><td>{{ __('transport.status_'.$t->status) }}</td>
<td class="no-print right" style="white-space:nowrap"><a href="{{ route('transport.trips.edit', $t) }}">{{ __('messages.edit') }}</a>
<form method="post" action="{{ route('transport.trips.destroy', $t) }}" style="display:inline" onsubmit="return confirm(@js(__('photographer.delete_confirm')))">@csrf @method('DELETE')<button class="btn link">{{ __('messages.remove') }}</button></form></td></tr>
@empty<tr><td colspan="5" class="muted">{{ __('messages.nothing_yet') }}</td></tr>@endforelse
</tbody></table></div>
{{ $trips->links() }}
@endsection
