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
        <span class="muted">{{ $visit->patient->age !== null ? ' · ' . $visit->patient->age . ' ' . __('clinic.yrs') : '' }}{{ $visit->patient->sex ? ' · ' . __('clinic.sex_' . $visit->patient->sex) : '' }}{{ $visit->patient->blood_group ? ' · ' . __('clinic.blood_group') . ': ' . $visit->patient->blood_group : '' }}</span></p>
    @if ($visit->doctor || $visit->department)
        <p class="muted">{{ __('clinic.doctor') }}: {{ $visit->doctor?->name ?? '—' }}{{ $visit->doctor?->specialization ? ' (' . $visit->doctor->specialization . ')' : '' }} · {{ __('clinic.department') }}: {{ $visit->department?->name ?? '—' }}</p>
    @endif
    @if ($visit->patient->allergies)<p class="bad">⚠ {{ __('clinic.allergies') }}: {{ $visit->patient->allergies }}</p>@endif
    @if ($visit->complaints)<p><span class="muted">{{ __('clinic.complaints') }}:</span><br>{{ $visit->complaints }}</p>@endif
    @if ($visit->diagnosis)<p><span class="muted">{{ __('clinic.diagnosis') }}:</span><br>{{ $visit->diagnosis }}</p>@endif
    @if ($visit->prescription)
        <p><strong>℞</strong></p>
        <div style="white-space:pre-line;font-size:1.05rem">{{ $visit->prescription }}</div>
    @endif
    @if ($visit->advice)<p><span class="muted">{{ __('clinic.advice') }}:</span><br>{{ $visit->advice }}</p>@endif
    @if ($visit->follow_up_on)<p><strong>{{ __('clinic.follow_up_on') }}: {{ $visit->follow_up_on->format('d/m/Y') }}</strong></p>@endif

    @if ($visit->services->isNotEmpty() || $visit->consultation_fee_paise > 0)
        <hr style="border:0;border-top:1px solid var(--line)">
        <p><strong>{{ __('clinic.visit_charges') }}</strong></p>
        <table>
            <thead><tr><th scope="col">{{ __('messages.particulars') }}</th><th scope="col" class="right">{{ __('clinic.qty') }}</th><th scope="col" class="right">{{ __('messages.total') }}</th></tr></thead>
            <tbody>
            @if ($visit->consultation_fee_paise > 0 || $visit->services->isEmpty())
                <tr>
                    <td>{{ __('clinic.consultation_fee') }}</td>
                    <td class="right">1</td>
                    <td class="right">{{ \App\Support\Money::inr($visit->consultation_fee_paise > 0 ? $visit->consultation_fee_paise : $visit->fee_paise) }}</td>
                </tr>
            @endif
            @foreach ($visit->services as $line)
                <tr>
                    <td>{{ $line->name }}</td>
                    <td class="right">{{ $line->qty }}</td>
                    <td class="right">{{ \App\Support\Money::inr($line->price_paise * $line->qty) }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    @endif
    <p><strong>{{ __('clinic.visit_total') }}: {{ \App\Support\Money::inr((int) $visit->fee_paise) }}</strong></p>
</div>
@endsection
