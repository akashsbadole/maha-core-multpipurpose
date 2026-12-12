@extends('layouts.app')
@section('title', __('clinic.patients_title'))
@section('content')
<h1>{{ __('clinic.patients_title') }}</h1>
<form method="get" class="actions no-print" style="align-items:center">
    <input name="q" value="{{ $q }}" placeholder="{{ __('messages.name') }} / {{ __('messages.phone') }}" style="max-width:320px">
    <button class="btn secondary">{{ __('messages.search') }}</button>
</form>
<div class="card table-scroll">
    <table>
        <thead><tr><th>{{ __('messages.name') }}</th><th>{{ __('messages.phone') }}</th><th>{{ __('clinic.age') }}</th><th class="no-print"></th></tr></thead>
        <tbody>
        @forelse ($patients as $p)
            <tr>
                <td><a href="{{ route('clinic.patients.show', $p) }}">{{ $p->party->name }}</a>@if ($p->allergies) <span class="bad" title="{{ $p->allergies }}">⚠</span>@endif</td>
                <td>{{ $p->party->phone ? '+' . $p->party->phone : '—' }}</td>
                <td>{{ $p->age ?? '—' }}</td>
                <td class="right no-print">
                    <form method="post" action="{{ route('clinic.appointments.store') }}" style="display:inline">
                        @csrf
                        <input type="hidden" name="patient_id" value="{{ $p->id }}">
                        <input type="hidden" name="appointment_date" value="{{ now()->toDateString() }}">
                        <button class="btn">{{ __('clinic.book_today') }}</button>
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
