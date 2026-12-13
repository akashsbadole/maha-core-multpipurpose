@extends('layouts.app')
@section('title', __('photographer.balances_title'))
@section('content')
<h1>{{ __('photographer.balances_title') }}</h1>
<div class="card table-scroll">
<table><caption class="visually-hidden">{{ __('photographer.balances_title') }}</caption>
<thead><tr><th scope="col">{{ __('photographer.event_on') }}</th><th scope="col">{{ __('photographer.customer') }}</th><th scope="col" class="right">{{ __('photographer.total') }}</th><th scope="col" class="right">{{ __('photographer.paid') }}</th><th scope="col" class="right">{{ __('photographer.due') }}</th></tr></thead>
<tbody>
@forelse ($bookings as $b)
<tr><td><a href="{{ route('photographer.bookings.show', $b) }}">{{ $b->event_on?->format('d/m/Y') }}</a></td><td>{{ $b->party?->name }}</td><td class="right">@inr($b->invoice->total_paise)</td><td class="right">@inr($b->invoice->paid_paise)</td><td class="right bad">@inr($b->invoice->duePaise())</td></tr>
@empty
<tr><td colspan="5" class="muted">{{ __('photographer.no_due_bookings') }}</td></tr>
@endforelse
</tbody></table></div>
@endsection
