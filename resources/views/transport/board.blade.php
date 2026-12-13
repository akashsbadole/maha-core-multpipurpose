@extends('layouts.app')
@section('title', __('transport.board_title'))
@section('content')
<h1>{{ __('transport.board_title') }}</h1>
<p class="muted">{{ __('transport.board_subtitle') }}</p>
<div class="card table-scroll"><table>
<thead><tr><th scope="col">{{ __('transport.registration') }}</th><th scope="col">{{ __('transport.trip_status') }}</th><th scope="col">{{ __('transport.trip_driver') }}</th><th scope="col">{{ __('transport.route_note') }}</th></tr></thead>
<tbody>
@forelse ($vehicles as $v)
@php($t = $tripsToday[$v->id] ?? null)
<tr><td><strong>{{ $v->registration }}</strong></td><td>{{ $t ? __('transport.status_'.$t->status) : __('transport.no_trip_today') }}</td><td>{{ $t?->driver?->name ?? '—' }}</td><td>{{ $t?->route_note ?? '—' }}</td></tr>
@empty<tr><td colspan="4" class="muted">{{ __('messages.nothing_yet') }}</td></tr>@endforelse
</tbody></table></div>
@endsection
