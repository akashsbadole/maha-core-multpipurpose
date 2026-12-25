@extends('layouts.app')
@section('title', __('driving_school.courses'))
@section('content')
@php($canManage = auth()->user()?->hasPermission('driving_school.manage'))
<div class="actions" style="justify-content:space-between"><h1>{{ __('driving_school.courses') }}</h1>@if ($canManage)<a class="btn" href="{{ route('driving-school.courses.create') }}">{{ __('driving_school.new_course') }}</a>@endif</div>
<div class="table-scroll"><table>
    <thead><tr><th>{{ __('driving_school.course_name') }}</th><th>{{ __('driving_school.included_lessons') }}</th><th>{{ __('driving_school.validity_days') }}</th><th>{{ __('driving_school.price') }}</th><th>{{ __('messages.gst_percent') }}</th><th>{{ __('driving_school.sac_code') }}</th><th>{{ __('messages.status') }}</th>@if ($canManage)<th>{{ __('messages.actions') }}</th>@endif</tr></thead>
    <tbody>
    @forelse ($courses as $course)
        <tr>
            <td>{{ $course->name }}</td><td>{{ $course->included_lessons }}</td>
            <td>{{ $course->validity_days ?: '—' }}</td><td>@inr($course->price_paise)</td>
            <td>{{ rtrim(rtrim((string) $course->gst_rate, '0'), '.') }}%</td><td>{{ $course->sac_code }}</td>
            <td>{{ $course->active ? __('driving_school.active') : __('driving_school.inactive') }}</td>
            @if ($canManage)
                <td class="actions">
                    <a class="btn secondary" href="{{ route('driving-school.courses.edit', $course) }}">{{ __('messages.edit') }}</a>
                    <form method="post" action="{{ route('driving-school.courses.toggle', $course) }}">@csrf<button class="btn secondary">{{ $course->active ? __('driving_school.deactivate') : __('driving_school.activate') }}</button></form>
                </td>
            @endif
        </tr>
    @empty
        <tr><td colspan="{{ $canManage ? 8 : 7 }}">{{ __('messages.nothing_yet') }}</td></tr>
    @endforelse
    </tbody>
</table></div>
{{ $courses->links() }}
@endsection
