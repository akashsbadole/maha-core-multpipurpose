@extends('layouts.app')
@section('title', __('driving_school.lessons'))
@section('content')
@php($canOperate = $canOperate ?? auth()->user()?->hasAnyPermission('driving_school.operate', 'driving_school.manage'))
<h1>{{ __('driving_school.lessons') }}</h1>
@if ($canOperate)
<form class="card" method="post" action="{{ route('driving-school.lessons.store') }}">
    @csrf
    <h2>{{ __('driving_school.schedule_lesson') }}</h2>
    <div class="row">
        <div><label for="enrollment_id">{{ __('driving_school.select_enrollment') }}</label><select id="enrollment_id" name="enrollment_id" required><option value="">—</option>@foreach ($enrollments as $enrollment)<option value="{{ $enrollment->id }}" @selected((int) old('enrollment_id') === $enrollment->id)>{{ $enrollment->student->party->name }} — {{ $enrollment->course->name }} ({{ $enrollment->remainingLessons() }} {{ __('driving_school.remaining_lessons') }})</option>@endforeach</select>@error('enrollment_id')<p class="bad" role="alert">{{ $message }}</p>@enderror</div>
        <div><label for="instructor_id">{{ __('driving_school.select_instructor') }}</label><select id="instructor_id" name="instructor_id" required><option value="">—</option>@foreach ($instructors as $instructor)<option value="{{ $instructor->id }}" @selected((int) old('instructor_id') === $instructor->id)>{{ $instructor->name }}</option>@endforeach</select>@error('instructor_id')<p class="bad" role="alert">{{ $message }}</p>@enderror</div>
        <div><label for="vehicle_id">{{ __('driving_school.select_vehicle') }}</label><select id="vehicle_id" name="vehicle_id" required><option value="">—</option>@foreach ($vehicles as $vehicle)<option value="{{ $vehicle->id }}" @selected((int) old('vehicle_id') === $vehicle->id)>{{ $vehicle->registration_number }} {{ $vehicle->description }}</option>@endforeach</select>@error('vehicle_id')<p class="bad" role="alert">{{ $message }}</p>@enderror</div>
    </div>
    <div class="row">
        <div><label for="starts_at">{{ __('driving_school.starts_at') }}</label><input id="starts_at" name="starts_at" type="datetime-local" required value="{{ old('starts_at') }}">@error('starts_at')<p class="bad" role="alert">{{ $message }}</p>@enderror</div>
        <div><label for="duration_minutes">{{ __('driving_school.duration_minutes') }}</label><input id="duration_minutes" name="duration_minutes" type="number" min="15" max="240" step="15" required value="{{ old('duration_minutes', 60) }}">@error('duration_minutes')<p class="bad" role="alert">{{ $message }}</p>@enderror</div>
        <div><label for="notes">{{ __('driving_school.lesson_notes') }}</label><input id="notes" name="notes" maxlength="500" value="{{ old('notes') }}"></div>
    </div>
    <button class="btn">{{ __('driving_school.schedule_lesson') }}</button>
</form>
@endif
@error('error')<p class="bad" role="alert">{{ $message }}</p>@enderror
<div class="table-scroll"><table><thead><tr><th>{{ __('driving_school.starts_at') }}</th><th>{{ __('driving_school.student_name') }}</th><th>{{ __('driving_school.select_instructor') }}</th><th>{{ __('driving_school.select_vehicle') }}</th><th>{{ __('driving_school.lesson_status') }}</th><th>{{ __('driving_school.attendance') }}</th>@if ($canOperate)<th>{{ __('messages.actions') }}</th>@endif</tr></thead><tbody>
@forelse ($lessons as $lesson)
    @php($lessonCanMark = ($canMarkAttendance[$lesson->id] ?? false))
    <tr>
        <td>{{ $lesson->starts_at->format('d/m/Y H:i') }}</td>
        <td>@if ($canOperate)<a href="{{ route('driving-school.students.show', $lesson->enrollment->student) }}">{{ $lesson->enrollment->student->party->name }}</a>@else{{ $lesson->enrollment->student->party->name }}@endif</td>
        <td>{{ $lesson->instructor->name }}</td><td>{{ $lesson->vehicle->registration_number }}</td>
        <td>{{ __('driving_school.' . $lesson->status) }}</td>
        <td>
            @if ($lesson->attendance)
                {{ __('driving_school.' . $lesson->attendance->status) }} · {{ $lesson->attendance->markedBy?->name ?? '—' }}
            @endif
            @if ($lessonCanMark)
                <form method="post" action="{{ route('driving-school.lessons.attendance', $lesson) }}">
                    @csrf
                    <select aria-label="{{ __('driving_school.attendance') }}" name="status">@foreach ($attendanceStatuses as $status)<option value="{{ $status }}" @selected($lesson->attendance?->status === $status)>{{ __('driving_school.' . $status) }}</option>@endforeach</select>
                    <button class="btn secondary">{{ __('driving_school.mark_attendance') }}</button>
                </form>
            @elseif (! $lesson->attendance)
                —
            @endif
        </td>
        @if ($canOperate)
            <td>
                @if ($canCancelLesson[$lesson->id] ?? false)
                    <form method="post" action="{{ route('driving-school.lessons.cancel', $lesson) }}">@csrf<button class="btn secondary">{{ __('driving_school.cancel_lesson') }}</button></form>
                @else
                    —
                @endif
            </td>
        @endif
    </tr>
@empty
    <tr><td colspan="{{ $canOperate ? 7 : 6 }}">{{ __('driving_school.no_lessons') }}</td></tr>
@endforelse
</tbody></table></div>
@endsection
