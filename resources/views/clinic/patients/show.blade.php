@extends('layouts.app')
@section('title', $patient->party->name)
@section('content')
<div class="card">
    <div class="inv-head">
        <div>
            <h1 style="margin:0">{{ $patient->party->name }}</h1>
            <div class="muted">{{ $patient->age !== null ? $patient->age . ' ' . __('clinic.yrs') : '' }}{{ $patient->sex ? ' · ' . __('clinic.sex_' . $patient->sex) : '' }}{{ $patient->blood_group ? ' · ' . __('clinic.blood_group') . ': ' . $patient->blood_group : '' }}{{ $patient->party->phone ? ' · +' . $patient->party->phone : '' }}</div>
            @if ($patient->party->address)<div class="muted">{{ $patient->party->address }}</div>@endif
            @if ($patient->emergency_contact_name || $patient->emergency_contact_phone)
                <div class="muted">{{ __('clinic.emergency_contact') }}: {{ $patient->emergency_contact_name }}{{ $patient->emergency_contact_name && $patient->emergency_contact_phone ? ' · ' : '' }}{{ $patient->emergency_contact_phone }}</div>
            @endif
            @if ($patient->allergies)<div class="bad">⚠ {{ __('clinic.allergies') }}: {{ $patient->allergies }}</div>@endif
        </div>
        <div style="text-align:right">
            @if ($due > 0)<div class="muted">{{ __('clinic.fee_due') }}</div><div class="bad" style="font-size:1.4rem;font-weight:700">@inr($due)</div>
                <a href="{{ route('payments.create', $patient->party) }}">{{ __('messages.receive_payment') }}</a>@endif
        </div>
    </div>
    <div class="actions no-print">
        <a class="btn secondary" href="{{ route('clinic.patients.edit', $patient) }}">{{ __('messages.edit_customer') }}</a>
        <form method="post" action="{{ route('clinic.patients.destroy', $patient) }}" style="display:inline" onsubmit="return confirm(@js(__('clinic.patient_delete_confirm')))">
            @csrf @method('DELETE')
            <button class="btn link">{{ __('clinic.delete_patient') }}</button>
        </form>
    </div>
    <p class="muted no-print">{{ __('clinic.patient_delete_hint') }}</p>
</div>

<form class="card no-print" method="post" action="{{ route('clinic.appointments.store') }}">
    @csrf
    <input type="hidden" name="patient_id" value="{{ $patient->id }}">
    <h2>{{ __('clinic.book') }}</h2>
    <div class="row">
        <div>
            <label for="doctor_id">{{ __('clinic.doctor') }}</label>
            <select id="doctor_id" name="doctor_id">
                <option value="">{{ __('clinic.any_doctor') }}</option>
                @foreach ($doctors as $d)
                    <option value="{{ $d->id }}">{{ $d->name }}@if ($d->department) — {{ $d->department->name }}@endif</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="department_id">{{ __('clinic.department') }}</label>
            <select id="department_id" name="department_id">
                <option value="">{{ __('clinic.any_department') }}</option>
                @foreach ($departments as $dept)
                    <option value="{{ $dept->id }}">{{ $dept->name }}</option>
                @endforeach
            </select>
        </div>
    </div>
    <div class="row">
        <div><label for="appointment_date">{{ __('messages.date') }}</label><input id="appointment_date" name="appointment_date" type="date" min="{{ now()->toDateString() }}" required value="{{ now()->toDateString() }}"></div>
        <div><label for="time">{{ __('clinic.time_optional') }}</label><input id="time" name="time" type="time"></div>
        <div><label for="reason">{{ __('clinic.reason') }}</label><input id="reason" name="reason" maxlength="200"></div>
    </div>
    <div class="actions"><button class="btn">{{ __('clinic.book') }}</button></div>
</form>

@if (isset($appointments) && $appointments->isNotEmpty())
<div class="card">
    <h2>{{ __('clinic.appointments') }}</h2>
    @foreach ($appointments as $a)
        <div style="padding:.5rem 0;border-bottom:1px solid var(--line)">
            <strong>{{ $a->appointment_date->format('d/m/Y') }}</strong>
            {{ __('clinic.token') }} {{ $a->token }}{{ $a->time ? ' · ' . $a->time : '' }}
            — {{ __('clinic.status_' . $a->status) }}{{ $a->reason ? ' · ' . $a->reason : '' }}
            @if ($a->doctor || $a->department)
                <span class="muted"> · {{ $a->doctor?->name }}{{ $a->doctor && $a->department ? ' · ' : '' }}{{ $a->department?->name }}</span>
            @endif
            @if (in_array($a->status, ['booked', 'arrived'], true) && $a->visits->isEmpty())
                <a class="btn secondary no-print" href="{{ route('clinic.appointments.edit', $a) }}">{{ __('clinic.reschedule') }}</a>
            @endif
        </div>
    @endforeach
</div>
@endif

<div class="card">
    <h2>{{ __('clinic.previous_visits') }}</h2>
    @forelse ($visits as $v)
        <div style="padding:.5rem 0;border-bottom:1px solid var(--line)">
            <a href="{{ route('clinic.visits.show', $v) }}"><strong>{{ $v->visited_on->format('d/m/Y') }}</strong></a> — {{ $v->diagnosis ?: '—' }}
            @if ($v->prescription)<div class="muted" style="white-space:pre-line">{{ \Illuminate\Support\Str::limit($v->prescription, 240) }}</div>@endif
            @if ($v->follow_up_on)<div class="muted">{{ __('clinic.follow_up_on') }}: {{ $v->follow_up_on->format('d/m/Y') }}</div>@endif
        </div>
    @empty
        <p class="muted">{{ __('messages.nothing_yet') }}</p>
    @endforelse
</div>
@endsection
