@extends('layouts.app')
@section('title', $student->party->name)
@section('content')
@php
    $canOperate = auth()->user()?->hasAnyPermission('driving_school.operate', 'driving_school.manage');
    $canViewInvoices = auth()->user()?->hasPermission('invoices.view');
    $canRecordPayment = auth()->user()?->hasPermission('payments.create');
    $canSendReminder = auth()->user()?->hasPermission('reminders.manage');
@endphp
<div class="actions" style="justify-content:space-between"><h1>{{ $student->party->name }}</h1><a class="btn secondary" href="{{ route('driving-school.students.index') }}">{{ __('driving_school.students') }}</a></div>
<div class="card">
    <p>{{ __('messages.phone') }}: {{ $student->party->phone ? '+' . $student->party->phone : '—' }}</p>
    @if ($student->party->birth_date)<p>{{ __('driving_school.birth_date') }}: {{ $student->party->birth_date->format('d/m/Y') }}</p>@endif
    @if ($student->party->address)<p>{{ $student->party->address }}</p>@endif
</div>

<h2>{{ __('driving_school.courses') }}</h2>
@forelse ($student->enrollments as $enrollment)
    <section class="card">
        <h3>{{ $enrollment->course->name }}</h3>
        <p>{{ __('driving_school.enrolled_on') }}: {{ $enrollment->enrolled_on->format('d/m/Y') }}
            @if ($enrollment->ends_on) · {{ __('driving_school.validity_days') }}: {{ $enrollment->ends_on->format('d/m/Y') }}@endif
        </p>
        <p>{{ __('driving_school.attended_lessons') }}: {{ $enrollment->attendedLessonCount() }} · {{ __('driving_school.remaining_lessons') }}: {{ $enrollment->remainingLessons() }}</p>
        <h4>{{ __('driving_school.invoice_summary') }}</h4>
        <p>{{ __('driving_school.invoice_total') }}: @inr($enrollment->invoice->total_paise) · {{ __('driving_school.paid_amount') }}: @inr($enrollment->invoice->paid_paise) · <strong>{{ __('driving_school.remaining_due') }}: @inr($enrollment->invoice->duePaise())</strong></p>
        <div class="actions">
            @if ($canViewInvoices)
                <a class="btn secondary" href="{{ route('invoices.show', $enrollment->invoice) }}">{{ __('messages.invoice_no') }} {{ $enrollment->invoice->number }}</a>
            @endif
            @if ($enrollment->invoice->duePaise() > 0)
                @if ($canRecordPayment)
                    <a class="btn" href="{{ route('payments.create', ['party' => $student->party_id, 'invoice_id' => $enrollment->invoice_id]) }}">{{ __('driving_school.pay_now') }}</a>
                @endif
                @if ($canSendReminder && $student->party->phone)
                    <form method="post" action="{{ route('reminders.store', $student->party) }}" target="_blank" style="display:inline">
                        @csrf
                        <button class="btn wa">{{ __('messages.send_reminder') }} <span class="visually-hidden">{{ __('messages.opens_in_new_window') }}</span></button>
                    </form>
                @endif
            @endif
        </div>
    </section>
@empty
    <p class="muted">{{ __('messages.nothing_yet') }}</p>
@endforelse

<h2>{{ __('driving_school.license_progress') }}</h2>
<p class="muted">{{ __('driving_school.manual_only_note') }}</p>
<div class="row">
    @foreach (['learner' => __('driving_school.learner_license'), 'permanent' => __('driving_school.permanent_license')] as $kind => $label)
        @php($milestone = $student->licenseMilestones->firstWhere('kind', $kind))
        @if ($canOperate)
            <form class="card" method="post" action="{{ route('driving-school.students.license', ['student' => $student, 'kind' => $kind]) }}">
                @csrf
                <h3>{{ $label }}</h3>
                <label for="{{ $kind }}-status">{{ __('driving_school.license_status') }}</label>
                <select id="{{ $kind }}-status" name="status" required>
                    @foreach (['not_started', 'in_progress', 'completed'] as $status)
                        <option value="{{ $status }}" @selected(old($kind . '.status', $milestone?->status ?? 'not_started') === $status)>{{ __('driving_school.' . $status) }}</option>
                    @endforeach
                </select>
                <div class="row">
                    <div><label for="{{ $kind }}-target">{{ __('driving_school.target_date') }}</label><input id="{{ $kind }}-target" type="date" name="target_on" value="{{ old($kind . '.target_on', $milestone?->target_on?->toDateString()) }}"></div>
                    <div><label for="{{ $kind }}-completed">{{ __('driving_school.completed_on') }}</label><input id="{{ $kind }}-completed" type="date" name="completed_on" value="{{ old($kind . '.completed_on', $milestone?->completed_on?->toDateString()) }}"></div>
                </div>
                <label for="{{ $kind }}-reference">{{ __('driving_school.application_reference') }}</label><input id="{{ $kind }}-reference" name="reference" maxlength="100" value="{{ old($kind . '.reference', $milestone?->reference) }}">
                <label for="{{ $kind }}-notes">{{ __('driving_school.license_notes') }}</label><textarea id="{{ $kind }}-notes" name="notes" rows="2" maxlength="1000">{{ old($kind . '.notes', $milestone?->notes) }}</textarea>
                <button class="btn">{{ __('messages.save') }}</button>
            </form>
        @else
            <section class="card">
                <h3>{{ $label }}</h3>
                <p>{{ __('driving_school.license_status') }}: {{ __('driving_school.' . ($milestone?->status ?? 'not_started')) }}</p>
                @if ($milestone?->target_on)<p>{{ __('driving_school.target_date') }}: {{ $milestone->target_on->format('d/m/Y') }}</p>@endif
                @if ($milestone?->completed_on)<p>{{ __('driving_school.completed_on') }}: {{ $milestone->completed_on->format('d/m/Y') }}</p>@endif
                @if ($milestone?->reference)<p>{{ __('driving_school.application_reference') }}: {{ $milestone->reference }}</p>@endif
                @if ($milestone?->notes)<p>{{ __('driving_school.license_notes') }}: {{ $milestone->notes }}</p>@endif
            </section>
        @endif
    @endforeach
</div>

<h2>{{ __('driving_school.lessons') }}</h2>
<div class="table-scroll"><table>
    <thead><tr><th>{{ __('driving_school.starts_at') }}</th><th>{{ __('driving_school.select_instructor') }}</th><th>{{ __('driving_school.select_vehicle') }}</th><th>{{ __('driving_school.lesson_status') }}</th><th>{{ __('driving_school.attendance') }}</th></tr></thead>
    <tbody>
    @foreach ($student->enrollments as $enrollment)
        @foreach ($enrollment->lessons->sortByDesc('starts_at') as $lesson)
            <tr><td>{{ $lesson->starts_at->format('d/m/Y H:i') }}</td><td>{{ $lesson->instructor->name }}</td><td>{{ $lesson->vehicle->registration_number }}</td><td>{{ __('driving_school.' . $lesson->status) }}</td><td>{{ $lesson->attendance ? __('driving_school.' . $lesson->attendance->status) . ' · ' . ($lesson->attendance->markedBy?->name ?? '—') : '—' }}</td></tr>
        @endforeach
    @endforeach
    </tbody>
</table></div>
@endsection
