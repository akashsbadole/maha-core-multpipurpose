@extends('layouts.app')
@section('title', __('clinic.prescription'))
@section('content')
<div class="actions no-print">
    <button class="btn" onclick="window.print()">{{ __('messages.print') }}</button>
    <a class="btn secondary" href="{{ route('clinic.patients.show', $visit->patient) }}">{{ $visit->patient->party->name }}</a>
    <a class="btn secondary" href="{{ route('clinic.visits.edit', $visit) }}">{{ __('clinic.edit_visit') }}</a>
    @if ($visit->invoice_id)<a class="btn secondary" href="{{ route('invoices.show', $visit->invoice_id) }}">{{ __('clinic.fee_receipt') }}</a>@endif
    <a class="btn secondary" href="{{ route('clinic.today') }}">{{ __('clinic.today_title') }}</a>
</div>

<div class="card">
    <div class="inv-head">
        <div>
            <h1 style="margin:0">{{ $tenant->name }}</h1>
            @if ($tenant->address)<div class="muted">{{ $tenant->address }}</div>@endif
            @if ($tenant->phone)<div class="muted">+{{ $tenant->phone }}</div>@endif
        </div>
        <div style="text-align:right"><strong>{{ $visit->visited_on->format('d/m/Y') }}</strong></div>
    </div>
    <hr style="border:0;border-top:1px solid var(--line)">
    <p><strong>{{ $visit->patient->party->name }}</strong>
        <span class="muted">{{ $visit->patient->age !== null ? ' · ' . $visit->patient->age . ' ' . __('clinic.yrs') : '' }}{{ $visit->patient->sex ? ' · ' . __('clinic.sex_' . $visit->patient->sex) : '' }}</span></p>
    @if ($visit->patient->allergies)<p class="bad">⚠ {{ __('clinic.allergies') }}: {{ $visit->patient->allergies }}</p>@endif
    @if ($visit->complaints)<p><span class="muted">{{ __('clinic.complaints') }}:</span><br>{{ $visit->complaints }}</p>@endif
    @if ($visit->diagnosis)<p><span class="muted">{{ __('clinic.diagnosis') }}:</span><br>{{ $visit->diagnosis }}</p>@endif
    @if ($visit->prescription)
        <p><strong>℞</strong></p>
        <div style="white-space:pre-line;font-size:1.05rem">{{ $visit->prescription }}</div>
    @endif
    @if ($visit->advice)<p><span class="muted">{{ __('clinic.advice') }}:</span><br>{{ $visit->advice }}</p>@endif
    @if ($visit->follow_up_on)<p><strong>{{ __('clinic.follow_up_on') }}: {{ $visit->follow_up_on->format('d/m/Y') }}</strong></p>@endif
</div>
@endsection
