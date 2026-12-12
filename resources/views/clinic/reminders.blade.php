@extends('layouts.app')
@section('title', __('clinic.reminders_title'))
@section('content')
<h1>{{ __('clinic.reminders_title') }}</h1>

<div class="card table-scroll">
    <h2>{{ __('clinic.tomorrow_appointments') }} ({{ \Illuminate\Support\Carbon::parse($tomorrow)->format('d/m/Y') }})</h2>
    <table><caption class="visually-hidden">{{ __('clinic.tomorrow_appointments') }}</caption>
        <thead><tr><th scope="col">{{ __('clinic.token') }}</th><th scope="col">{{ __('clinic.patient') }}</th><th scope="col">{{ __('messages.status') }}</th><th scope="col" class="no-print"><span class="visually-hidden">Actions</span></th></tr></thead>
        <tbody>
        @forelse ($appointments as $a)
            <tr>
                <td>{{ $a->token }}</td>
                <td>{{ $a->patient->party->name }}<div class="muted">{{ $a->patient->party->phone ? '+' . $a->patient->party->phone : '' }}</div></td>
                <td>{{ $a->reminded_at ? __('clinic.reminded') : '—' }}</td>
                <td class="right no-print">
                    @if ($a->patient->party->phone)
                        <form method="post" action="{{ route('clinic.reminders.appointment', $a) }}" target="_blank">@csrf<button class="btn wa" aria-label="Send reminder to {{ $a->patient->party->name }} (opens in new window)">{{ __('messages.send_reminder') }} <span class="visually-hidden">(opens in new window)</span></button></form>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="4" class="muted">{{ __('messages.nothing_yet') }}</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="card table-scroll">
    <h2>{{ __('clinic.followups_due') }}</h2>
    <table><caption class="visually-hidden">{{ __('clinic.followups_due') }}</caption>
        <thead><tr><th scope="col">{{ __('clinic.follow_up_on') }}</th><th scope="col">{{ __('clinic.patient') }}</th><th scope="col">{{ __('messages.status') }}</th><th scope="col" class="no-print"><span class="visually-hidden">Actions</span></th></tr></thead>
        <tbody>
        @forelse ($followUps as $v)
            <tr>
                <td class="{{ $v->follow_up_on->isPast() && ! $v->follow_up_on->isToday() ? 'bad' : '' }}">{{ $v->follow_up_on->format('d/m/Y') }}</td>
                <td>{{ $v->patient->party->name }}<div class="muted">{{ $v->patient->party->phone ? '+' . $v->patient->party->phone : '' }}</div></td>
                <td>{{ $v->follow_up_status === 'reminded' ? __('clinic.reminded') : __('clinic.pending') }}</td>
                <td class="right no-print" style="white-space:nowrap">
                    @if ($v->patient->party->phone)
                        <form method="post" action="{{ route('clinic.reminders.followup', $v) }}" target="_blank" style="display:inline">@csrf<button class="btn wa" aria-label="Send reminder to {{ $v->patient->party->name }} (opens in new window)">{{ __('messages.send_reminder') }} <span class="visually-hidden">(opens in new window)</span></button></form>
                    @endif
                    <form method="post" action="{{ route('clinic.reminders.followup.done', $v) }}" style="display:inline">@csrf<button class="btn secondary" aria-label="Mark done for {{ $v->patient->party->name }}">{{ __('clinic.mark_done') }}</button></form>
                </td>
            </tr>
        @empty
            <tr><td colspan="4" class="muted">{{ __('messages.nothing_yet') }}</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
