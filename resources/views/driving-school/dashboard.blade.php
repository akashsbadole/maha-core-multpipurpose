@extends('layouts.app')
@section('title', __('driving_school.dashboard'))
@section('content')
@php
    $u = auth()->user();
    $canOperate = $u?->hasAnyPermission('driving_school.operate', 'driving_school.manage');
    $canManage = $u?->hasPermission('driving_school.manage');
@endphp
<h1>{{ __('driving_school.dashboard') }}</h1>
@if ($canOperate)
<div class="row">
    <div class="card"><strong>{{ __('driving_school.students_count') }}</strong><p>{{ $studentCount }}</p><a href="{{ route('driving-school.students.index') }}">{{ __('driving_school.students') }} -></a></div>
    @if ($canManage)
    <div class="card"><strong>{{ __('driving_school.courses_count') }}</strong><p>{{ $activeCourseCount }}</p><a href="{{ route('driving-school.courses.index') }}">{{ __('driving_school.courses') }} -></a></div>
    <div class="card"><strong>{{ __('driving_school.instructors_count') }}</strong><p>{{ $activeInstructorCount }}</p><a href="{{ route('driving-school.instructors.index') }}">{{ __('driving_school.instructors') }} -></a></div>
    <div class="card"><strong>{{ __('driving_school.vehicles_count') }}</strong><p>{{ $activeVehicleCount }}</p><a href="{{ route('driving-school.vehicles.index') }}">{{ __('driving_school.vehicles') }} -></a></div>
    @endif
</div>
<div class="actions">
    <a class="btn" href="{{ route('driving-school.students.create') }}">{{ __('driving_school.new_student') }}</a>
    <a class="btn secondary" href="{{ route('driving-school.lessons.index') }}">{{ __('driving_school.schedule_lesson') }}</a>
    <a class="btn secondary" href="{{ route('support.index') }}">{{ __('support.title') }}</a>
</div>
@else
<div class="actions">
    <a class="btn secondary" href="{{ route('support.index') }}">{{ __('support.title') }}</a>
</div>
@endif
<section class="card">
    <h2>{{ __('driving_school.upcoming_lessons') }}</h2>
    @if ($upcomingLessons->isEmpty())
        <p class="muted">{{ __('driving_school.no_lessons') }}</p>
    @else
        <div class="table-scroll"><table>
            <thead><tr><th>{{ __('driving_school.starts_at') }}</th><th>{{ __('driving_school.student_name') }}</th><th>{{ __('driving_school.select_instructor') }}</th><th>{{ __('driving_school.select_vehicle') }}</th><th>{{ __('driving_school.lesson_status') }}</th><th>{{ __('driving_school.attendance') }}</th></tr></thead>
            <tbody>
            @foreach ($upcomingLessons as $lesson)
                <tr>
                    <td>{{ $lesson->starts_at->format('d/m/Y H:i') }}</td>
                    <td>@if ($canOperate)<a href="{{ route('driving-school.students.show', $lesson->enrollment->student) }}">{{ $lesson->enrollment->student->party->name }}</a>@else{{ $lesson->enrollment->student->party->name }}@endif</td>
                    <td>{{ $lesson->instructor->name }}</td>
                    <td>{{ $lesson->vehicle->registration_number }}</td>
                    <td>{{ __('driving_school.' . $lesson->status) }}</td>
                    <td>{{ $lesson->attendance ? __('driving_school.' . $lesson->attendance->status) : '-' }}</td>
                </tr>
            @endforeach
            </tbody>
        </table></div>
    @endif
</section>
@if ($recentAttendance->isNotEmpty())
<section class="card">
    <h2>{{ __('driving_school.recent_attendance') }}</h2>
    <div class="table-scroll"><table>
        <thead><tr><th>{{ __('driving_school.starts_at') }}</th><th>{{ __('driving_school.student_name') }}</th><th>{{ __('driving_school.select_instructor') }}</th><th>{{ __('driving_school.attendance') }}</th><th>{{ __('driving_school.marked_by') }}</th></tr></thead>
        <tbody>
        @foreach ($recentAttendance as $lesson)
            <tr>
                <td>{{ $lesson->starts_at->format('d/m/Y H:i') }}</td>
                <td>@if ($canOperate)<a href="{{ route('driving-school.students.show', $lesson->enrollment->student) }}">{{ $lesson->enrollment->student->party->name }}</a>@else{{ $lesson->enrollment->student->party->name }}@endif</td>
                <td>{{ $lesson->instructor->name }}</td>
                <td>{{ __('driving_school.' . $lesson->attendance->status) }}</td>
                <td>{{ $lesson->attendance->markedBy?->name ?? '-' }}</td>
            </tr>
        @endforeach
        </tbody>
    </table></div>
</section>
@endif
@if ($canOperate)
<p class="muted">{{ __('driving_school.gst_compliance_note') }}</p>
@endif
@endsection
