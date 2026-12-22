@extends('layouts.app')
@section('title', __('clinic.edit_appointment'))
@section('content')
<div class="card">
    <div class="inv-head">
        <div>
            <h1 style="margin:0">{{ $appointment->patient->party->name }}</h1>
            <div class="muted">{{ __('clinic.current_token') }}: {{ $appointment->token }} · {{ __('clinic.status_' . $appointment->status) }}</div>
        </div>
    </div>
</div>

<form class="card" method="post" action="{{ route('clinic.appointments.update', $appointment) }}">
    @csrf @method('PUT')
    <div class="row">
        <div>
            <label for="doctor_id">{{ __('clinic.doctor') }}</label>
            <select id="doctor_id" name="doctor_id">
                <option value="">{{ __('clinic.any_doctor') }}</option>
                @foreach ($doctors as $d)
                    <option value="{{ $d->id }}" @selected((string) old('doctor_id', $appointment->doctor_id) === (string) $d->id)>{{ $d->name }}@if ($d->department) — {{ $d->department->name }}@endif</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="department_id">{{ __('clinic.department') }}</label>
            <select id="department_id" name="department_id">
                <option value="">{{ __('clinic.any_department') }}</option>
                @foreach ($departments as $dept)
                    <option value="{{ $dept->id }}" @selected((string) old('department_id', $appointment->department_id) === (string) $dept->id)>{{ $dept->name }}</option>
                @endforeach
            </select>
        </div>
    </div>
    <div class="row">
        <div><label for="appointment_date">{{ __('messages.date') }}</label><input id="appointment_date" name="appointment_date" type="date" min="{{ now()->toDateString() }}" required value="{{ old('appointment_date', $appointment->appointment_date->toDateString()) }}"></div>
        <div><label for="time">{{ __('clinic.time_optional') }}</label><input id="time" name="time" type="time" value="{{ old('time', $appointment->time) }}"></div>
        <div><label for="reason">{{ __('clinic.reason') }}</label><input id="reason" name="reason" maxlength="200" value="{{ old('reason', $appointment->reason) }}"></div>
    </div>
    <div class="actions">
        <button class="btn">{{ __('messages.save') }}</button>
        <a class="btn secondary" href="{{ route('clinic.today', ['date' => $appointment->appointment_date->toDateString()]) }}">{{ __('messages.cancel') }}</a>
    </div>
</form>
@endsection
