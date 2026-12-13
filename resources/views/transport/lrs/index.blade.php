@extends('layouts.app')
@section('title', __('transport.lrs_title'))
@section('content')
<h1>{{ __('transport.lrs_title') }}</h1>
<div class="actions no-print"><a class="btn" href="{{ route('transport.lrs.create') }}">+ {{ __('transport.add_lr') }}</a></div>
<form method="get" class="no-print" style="display:flex;gap:.4rem;margin-bottom:1rem">
<input type="search" name="q" value="{{ $q }}" aria-label="{{ __('messages.search') }}" placeholder="{{ __('messages.search') }}">
<button class="btn secondary">{{ __('clinic.go') ?? __('messages.search') }}</button>
</form>
<div class="card table-scroll"><table>
<thead><tr><th scope="col">{{ __('transport.lr_number') }}</th><th scope="col">{{ __('transport.lr_date') }}</th><th scope="col">{{ __('transport.consignor') }}</th><th scope="col">{{ __('transport.consignee') }}</th><th scope="col">{{ __('transport.from_place') }} → {{ __('transport.to_place') }}</th><th scope="col" class="right">{{ __('transport.total') }}</th><th scope="col">{{ __('transport.freight_type') }}</th><th scope="col">{{ __('transport.delivered_on') }}</th></tr></thead>
<tbody>
@forelse ($lrs as $lr)
<tr><td><a href="{{ route('transport.lrs.show', $lr) }}"><strong>{{ $lr->number }}</strong></a></td><td>{{ $lr->lr_date?->format('d/m/Y') }}</td><td>{{ $lr->consignorParty?->name }}</td><td>{{ $lr->consignee_name }}</td><td>{{ $lr->from_place }} → {{ $lr->to_place }}</td><td class="right">@inr($lr->totalPaise())</td><td>{{ __('transport.freight_'.$lr->freight_type) }}</td><td>{{ $lr->delivered_on?->format('d/m/Y') ?? '—' }}</td></tr>
@empty<tr><td colspan="8" class="muted">{{ __('messages.nothing_yet') }}</td></tr>@endforelse
</tbody></table></div>
{{ $lrs->links() }}
@endsection
