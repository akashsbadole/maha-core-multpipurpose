@extends('layouts.app')
@section('title', __('clinic.edit_visit'))
@section('content')
<div class="card">
    <div class="inv-head">
        <div>
            <h1 style="margin:0">{{ $visit->patient->party->name }}</h1>
            <div class="muted">{{ $visit->visited_on->format('d/m/Y') }} · {{ __('clinic.fee') }}: @inr($visit->fee_paise)</div>
        </div>
    </div>
</div>

<form class="card" method="post" action="{{ route('clinic.visits.update', $visit) }}">
    @csrf @method('PUT')
    <label for="complaints">{{ __('clinic.complaints') }}</label>
    <textarea id="complaints" name="complaints" rows="2" maxlength="5000">{{ old('complaints', $visit->complaints) }}</textarea>
    <label for="diagnosis">{{ __('clinic.diagnosis') }}</label>
    <textarea id="diagnosis" name="diagnosis" rows="2" maxlength="5000">{{ old('diagnosis', $visit->diagnosis) }}</textarea>
    <label for="prescription">{{ __('clinic.prescription') }}</label>
    <textarea id="prescription" name="prescription" rows="6" maxlength="5000" placeholder="{{ __('clinic.prescription_hint') }}">{{ old('prescription', $visit->prescription) }}</textarea>
    <label for="advice">{{ __('clinic.advice') }}</label>
    <textarea id="advice" name="advice" rows="2" maxlength="5000">{{ old('advice', $visit->advice) }}</textarea>
    <label for="follow_up_on">{{ __('clinic.follow_up_on') }}</label>
    <input id="follow_up_on" name="follow_up_on" type="date" min="{{ now()->addDay()->toDateString() }}" value="{{ old('follow_up_on', $visit->follow_up_on?->toDateString()) }}">
    <p class="muted">{{ __('clinic.fee_not_editable_hint') }}</p>
    <div class="actions">
        <button class="btn">{{ __('messages.save') }}</button>
        <a class="btn secondary" href="{{ route('clinic.visits.show', $visit) }}">{{ __('messages.cancel') }}</a>
    </div>
</form>
@endsection
