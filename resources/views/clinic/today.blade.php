@extends('layouts.app')
@section('title', __('clinic.today_title'))
@section('content')
<div class="inv-head">
    <h1>{{ __('clinic.today_title') }} — {{ \Illuminate\Support\Carbon::parse($date)->format('d/m/Y') }}</h1>
    <form method="get" class="no-print" style="display:flex;gap:.4rem;align-items:center">
        <input type="date" name="date" aria-label="{{ __('messages.date') }}" value="{{ $date }}" style="width:auto">
        <button class="btn secondary">{{ __('clinic.go') }}</button>
        <a class="btn secondary" href="{{ route('clinic.today') }}">{{ __('clinic.today') }}</a>
    </form>
</div>

<div class="card table-scroll">
    <table><caption class="visually-hidden">{{ __('clinic.today_title') }}</caption>
        <thead><tr><th scope="col">{{ __('clinic.token') }}</th><th scope="col">{{ __('clinic.patient') }}</th><th scope="col">{{ __('clinic.doctor') }} / {{ __('clinic.department') }}</th><th scope="col">{{ __('clinic.reason') }}</th><th scope="col">{{ __('messages.status') }}</th><th scope="col" class="no-print"><span class="visually-hidden">{{ __('messages.actions') }}</span></th></tr></thead>
        <tbody>
        @forelse ($appointments as $a)
            <tr>
                <td><strong style="font-size:1.2rem">{{ $a->token }}</strong>{{ $a->time ? ' · ' . $a->time : '' }}</td>
                <td>
                    <a href="{{ route('clinic.patients.show', $a->patient) }}">{{ $a->patient->party->name }}</a>
                    <div class="muted">{{ $a->patient->age !== null ? $a->patient->age . ' ' . __('clinic.yrs') : '' }}{{ $a->patient->sex ? ' · ' . __('clinic.sex_' . $a->patient->sex) : '' }}</div>
                    @if ($a->patient->allergies)<div class="bad">⚠ {{ $a->patient->allergies }}</div>@endif
                </td>
                <td>
                    @if ($a->doctor)<div><strong>{{ $a->doctor->name }}</strong></div>@endif
                    @if ($a->department)<div class="muted">{{ $a->department->name }}</div>@endif
                    @if (! $a->doctor && ! $a->department)—@endif
                </td>
                <td>{{ $a->reason ?? '—' }}</td>
                <td><span class="badge {{ $a->status === 'done' ? 'paid' : ($a->status === 'arrived' ? 'partial' : ($a->status === 'booked' ? '' : 'void')) }}">{{ __('clinic.status_' . $a->status) }}</span></td>
                <td class="right no-print" style="white-space:nowrap">
                    @if (in_array($a->status, ['booked', 'arrived'], true))
                        @if ($a->status === 'booked')
                            <form method="post" action="{{ route('clinic.appointments.status', $a) }}" style="display:inline">@csrf<input type="hidden" name="status" value="arrived"><button class="btn secondary" aria-label="{{ __('messages.mark_arrived_for', ['name' => $a->patient->party->name]) }}">{{ __('clinic.mark_arrived') }}</button></form>
                        @endif
                        <a class="btn" href="{{ route('clinic.consult.create', $a) }}" aria-label="{{ __('messages.consult_named', ['name' => $a->patient->party->name]) }}">{{ __('clinic.consult') }}</a>
                        @if ($a->visits->isEmpty())
                            <a class="btn secondary" href="{{ route('clinic.appointments.edit', $a) }}" aria-label="{{ __('messages.reschedule_for', ['name' => $a->patient->party->name]) }}">{{ __('clinic.reschedule') }}</a>
                        @endif
                        <form method="post" action="{{ route('clinic.appointments.status', $a) }}" style="display:inline">@csrf<input type="hidden" name="status" value="{{ $a->status === 'booked' ? 'no_show' : 'cancelled' }}"><button class="btn link" aria-label="{{ $a->status === 'booked' ? __('messages.mark_no_show_for', ['name' => $a->patient->party->name]) : __('messages.cancel_appointment_for', ['name' => $a->patient->party->name]) }}">{{ $a->status === 'booked' ? __('clinic.status_no_show') : __('clinic.status_cancelled') }}</button></form>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="6" class="muted">{{ __('clinic.no_appointments') }}</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

<form class="card no-print" method="post" action="{{ route('clinic.appointments.store') }}">
    @csrf
    <h2>{{ __('clinic.new_patient_book') }}</h2>
    <div class="row">
        <div><label for="new_name">{{ __('messages.name') }}</label><input id="new_name" name="new_name" required maxlength="120" value="{{ old('new_name') }}"></div>
        <div><label for="new_phone">{{ __('messages.phone') }}</label><input id="new_phone" name="new_phone" type="tel" inputmode="numeric" value="{{ old('new_phone') }}"></div>
        <div><label for="new_age">{{ __('clinic.age') }}</label><input id="new_age" name="new_age" type="number" min="0" max="120" value="{{ old('new_age') }}"></div>
        <div>
            <label for="new_sex">{{ __('clinic.sex') }}</label>
            <select id="new_sex" name="new_sex">
                <option value="">—</option>
                @foreach (\App\Clinic\Models\Patient::SEX as $s)<option value="{{ $s }}" @selected(old('new_sex') === $s)>{{ __('clinic.sex_' . $s) }}</option>@endforeach
            </select>
        </div>
    </div>
    <label for="new_allergies">{{ __('clinic.allergies') }}</label>
    <input id="new_allergies" name="new_allergies" maxlength="500" value="{{ old('new_allergies') }}">
    <div class="row">
        <div>
            <label for="doctor_id">{{ __('clinic.doctor') }}</label>
            <select id="doctor_id" name="doctor_id">
                <option value="">{{ __('clinic.any_doctor') }}</option>
                @foreach ($doctors as $d)
                    <option value="{{ $d->id }}" @selected((string) old('doctor_id') === (string) $d->id)>{{ $d->name }}@if ($d->department) — {{ $d->department->name }}@endif</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="department_id">{{ __('clinic.department') }}</label>
            <select id="department_id" name="department_id">
                <option value="">{{ __('clinic.any_department') }}</option>
                @foreach ($departments as $dept)
                    <option value="{{ $dept->id }}" @selected((string) old('department_id') === (string) $dept->id)>{{ $dept->name }}</option>
                @endforeach
            </select>
        </div>
    </div>
    <div class="row">
        <div><label for="appointment_date">{{ __('messages.date') }}</label><input id="appointment_date" name="appointment_date" type="date" min="{{ now()->toDateString() }}" required value="{{ old('appointment_date', max($date, now()->toDateString())) }}"></div>
        <div><label for="time">{{ __('clinic.time_optional') }}</label><input id="time" name="time" type="time" value="{{ old('time') }}"></div>
        <div><label for="reason">{{ __('clinic.reason') }}</label><input id="reason" name="reason" maxlength="200" value="{{ old('reason') }}"></div>
    </div>
    <p class="muted">{{ __('clinic.existing_patient_hint') }} <a href="{{ route('clinic.patients.index') }}">{{ __('clinic.patients_title') }}</a></p>
    <div class="actions"><button class="btn">{{ __('clinic.book') }}</button></div>
</form>
@endsection
