@extends('layouts.app')
@section('title', __('clinic.consult'))
@section('content')
<div class="card">
    <div class="inv-head">
        <div>
            <h1 style="margin:0">{{ $patient->party->name }}</h1>
            <div class="muted">{{ __('clinic.token') }} {{ $appointment->token }} · {{ $patient->age !== null ? $patient->age . ' ' . __('clinic.yrs') : '' }}{{ $patient->sex ? ' · ' . __('clinic.sex_' . $patient->sex) : '' }}{{ $patient->party->phone ? ' · +' . $patient->party->phone : '' }}</div>
            @if ($appointment->reason)<div>{{ __('clinic.reason') }}: {{ $appointment->reason }}</div>@endif
        </div>
        @if ($patient->allergies)<div class="flash err" role="alert" style="margin:0"><strong>⚠ {{ __('clinic.allergies') }}:</strong> {{ $patient->allergies }}</div>@endif
    </div>
</div>

@if ($previous->isNotEmpty())
    <div class="card">
        <h2>{{ __('clinic.previous_visits') }}</h2>
        @foreach ($previous as $v)
            <div style="padding:.4rem 0;border-bottom:1px solid var(--line)">
                <strong>{{ $v->visited_on->format('d/m/Y') }}</strong> — {{ $v->diagnosis ?: '—' }}
                @if ($v->prescription)<div class="muted" style="white-space:pre-line">{{ \Illuminate\Support\Str::limit($v->prescription, 200) }}</div>@endif
            </div>
        @endforeach
    </div>
@endif

<form class="card" method="post" action="{{ route('clinic.consult.store', $appointment) }}">
    @csrf
    <label for="complaints">{{ __('clinic.complaints') }}</label>
    <textarea id="complaints" name="complaints" rows="2" maxlength="5000">{{ old('complaints') }}</textarea>
    <label for="diagnosis">{{ __('clinic.diagnosis') }}</label>
    <textarea id="diagnosis" name="diagnosis" rows="2" maxlength="5000">{{ old('diagnosis') }}</textarea>
    <label for="prescription">{{ __('clinic.prescription') }}</label>
    <textarea id="prescription" name="prescription" rows="6" maxlength="5000" placeholder="{{ __('clinic.prescription_hint') }}">{{ old('prescription') }}</textarea>
    <label for="advice">{{ __('clinic.advice') }}</label>
    <textarea id="advice" name="advice" rows="2" maxlength="5000">{{ old('advice') }}</textarea>
    <div class="row">
        <div><label for="follow_up_on">{{ __('clinic.follow_up_on') }}</label><input id="follow_up_on" name="follow_up_on" type="date" min="{{ now()->addDay()->toDateString() }}" value="{{ old('follow_up_on') }}"></div>
        <div><label for="fee">{{ __('clinic.fee') }}</label><input id="fee" name="fee" type="number" step="0.01" min="0" required value="{{ old('fee', $lastFee) }}"></div>
        <div><label for="gst_rate">{{ __('messages.gst_percent') }}</label><select id="gst_rate" name="gst_rate">@foreach (\App\Support\InvoiceCalculator::ALLOWED_GST as $g)<option value="{{ $g }}">{{ $g }}%</option>@endforeach</select></div>
        <div>
            <label for="pay_mode">{{ __('clinic.pay_mode') }}</label>
            <select id="pay_mode" name="pay_mode">
                @foreach (['cash', 'upi', 'unpaid'] as $m)<option value="{{ $m }}" @selected(old('pay_mode', 'cash') === $m)>{{ __('clinic.pay_' . $m) }}</option>@endforeach
            </select>
        </div>
    </div>
    <div class="actions">
        <button class="btn">{{ __('clinic.save_visit') }}</button>
        <a class="btn secondary" href="{{ route('clinic.today') }}">{{ __('messages.cancel') }}</a>
    </div>
</form>
@endsection
