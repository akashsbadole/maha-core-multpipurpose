@extends('layouts.app')
@section('title', __('clinic.patients_title'))
@section('content')
<div class="inv-head">
    <h1 style="margin:0">{{ __('clinic.patients_title') }}</h1>
    <a class="btn no-print" href="{{ route('clinic.patients.create') }}">{{ __('clinic.new_patient') }}</a>
</div>
<form method="get" class="actions no-print" style="align-items:center">
    <label class="visually-hidden" for="q">{{ __('messages.search') }}</label>
    <input id="q" name="q" value="{{ $q }}" placeholder="{{ __('messages.name') }} / {{ __('messages.phone') }}" style="max-width:320px">
    <button class="btn secondary">{{ __('messages.search') }}</button>
</form>
<div class="card table-scroll">
    <table><caption class="visually-hidden">{{ __('clinic.patients_title') }}</caption>
        <thead><tr><th scope="col">{{ __('messages.name') }}</th><th scope="col">{{ __('messages.phone') }}</th><th scope="col">{{ __('clinic.age') }}</th><th scope="col" class="no-print"><span class="visually-hidden">{{ __('messages.actions') }}</span></th></tr></thead>
        <tbody>
        @forelse ($patients as $p)
            <tr>
                <td><a href="{{ route('clinic.patients.show', $p) }}">{{ $p->party->name }}</a>@if ($p->allergies) <span><span class="bad">{{ __('messages.allergy') }}:</span> {{ $p->allergies }}</span>@endif</td>
                <td>{{ $p->party->phone ? '+' . $p->party->phone : '—' }}</td>
                <td>{{ $p->age ?? '—' }}</td>
                <td class="right no-print">
                    <form method="post" action="{{ route('clinic.appointments.store') }}" style="display:inline">
                        @csrf
                        <input type="hidden" name="patient_id" value="{{ $p->id }}">
                        <input type="hidden" name="appointment_date" value="{{ now()->toDateString() }}">
                        <button class="btn" aria-label="{{ __('messages.book_today_for', ['name' => $p->party->name]) }}">{{ __('clinic.book_today') }}</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="4" class="muted">{{ __('messages.nothing_yet') }}</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
{{ $patients->links() }}
@endsection
