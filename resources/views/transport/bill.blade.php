@extends('layouts.app')
@section('title', __('transport.bill_title'))
@section('content')
<h1>{{ __('transport.bill_title') }}</h1>
<p class="muted">{{ __('transport.bill_help') }}</p>
<form method="get" class="card" style="margin-bottom:1rem">
<div class="row"><div><label for="party_id">{{ __('transport.bill_party') }}</label>
<select id="party_id" name="party_id" required>@foreach ($parties as $p)<option value="{{ $p->id }}" @selected($partyId === $p->id)>{{ $p->name }}</option>@endforeach</select></div></div>
<div class="actions"><button class="btn secondary">{{ __('clinic.go') ?? __('messages.search') }}</button></div>
</form>
@if ($partyId)
@forelse ($lrs as $lr)
<form method="post" action="{{ route('transport.bill.store') }}" class="card">
@csrf
<input type="hidden" name="party_id" value="{{ $partyId }}">
<label><input type="checkbox" name="lr_ids[]" value="{{ $lr->id }}" checked> {{ $lr->number }} — {{ $lr->from_place }} → {{ $lr->to_place }} · @inr($lr->totalPaise())</label>
@endforelse
@if ($lrs->isNotEmpty())
<div class="row" style="margin-top:.6rem">
<div><label for="issue_date">{{ __('messages.issue_date') ?? __('messages.date') }}</label><input id="issue_date" type="date" name="issue_date" required value="{{ today()->toDateString() }}"></div>
</div>
<div class="actions"><button class="btn">{{ __('transport.bill_btn') }}</button></div>
</form>
@else
<p class="muted">{{ __('transport.bill_none') }}</p>
@endif
@endif
@endsection
